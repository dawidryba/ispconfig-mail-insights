<?php

class mailinsights_dns {

	public static $blacklists = array('zen.spamhaus.org', 'bl.spamcop.net', 'b.barracudacentral.org', 'psbl.surriel.com');

	/**
	 * @return array record values of $type ("A", "AAAA", "MX", "TXT", "PTR") for $name, empty when there are none
	 */
	public static function resolve($name, $type) {
		$types = array('A' => DNS_A, 'AAAA' => DNS_AAAA, 'MX' => DNS_MX, 'TXT' => DNS_TXT, 'PTR' => DNS_PTR);
		$fields = array('A' => 'ip', 'AAAA' => 'ipv6', 'MX' => 'target', 'TXT' => 'txt', 'PTR' => 'target');
		$records = @dns_get_record($name, $types[$type]);
		$values = array();
		if(is_array($records)) {
			foreach($records as $record) {
				if(isset($record[$fields[$type]])) $values[] = $record[$fields[$type]];
			}
		}

		return $values;
	}

	public static function ip_in_cidr($ip, $cidr) {
		list($network, $bits) = strpos($cidr, '/') === false ? array($cidr, null) : explode('/', $cidr, 2);
		$ip_bin = @inet_pton($ip);
		$network_bin = @inet_pton($network);
		if($ip_bin === false || $network_bin === false || strlen($ip_bin) != strlen($network_bin)) return false;
		$bits = $bits === null ? strlen($ip_bin) * 8 : (int)$bits;
		$bytes = intdiv($bits, 8);
		if(substr($ip_bin, 0, $bytes) !== substr($network_bin, 0, $bytes)) return false;
		if($bits % 8 == 0) return true;
		$mask = 0xff << (8 - $bits % 8) & 0xff;

		return (ord($ip_bin[$bytes]) & $mask) === (ord($network_bin[$bytes]) & $mask);
	}

	public static function dkim_key($pem) {
		return preg_replace('/-----[A-Z ]+-----|\s+/', '', $pem);
	}

	/**
	 * @return string|null value of tag $tag in a "k=v; k=v" record (whitespace removed), null when absent
	 */
	public static function txt_tag($txt, $tag) {
		foreach(explode(';', $txt) as $part) {
			$pair = explode('=', $part, 2);
			if(count($pair) == 2 && strtolower(trim($pair[0])) == $tag) return preg_replace('/\s+/', '', $pair[1]);
		}

		return null;
	}

	public static function reverse($ipv4) {
		return implode('.', array_reverse(explode('.', $ipv4)));
	}

	/**
	 * @return bool|null true when the SPF record of $domain lists $ip through ip4/ip6/a/mx/include (up to 5 includes deep), false when it does not, null when there is no SPF record
	 */
	public static function spf_allows($domain, $ip, $resolver = null, $depth = 0) {
		$resolver = $resolver ? $resolver : array(__CLASS__, 'resolve');
		$record = self::spf_record($domain, $resolver);
		if($record === null) return null;
		if($depth > 5) return false;

		foreach(preg_split('/\s+/', $record) as $term) {
			if(!preg_match('/^[+~?-]?(ip4|ip6|a|mx|include):?([^\/]*)(\/\d+)?$/i', $term, $m)) continue;
			$mechanism = strtolower($m[1]);
			$target = $m[2] !== '' ? $m[2] : $domain;
			$prefix = isset($m[3]) ? $m[3] : '';
			if(($mechanism == 'ip4' || $mechanism == 'ip6') && self::ip_in_cidr($ip, $target . $prefix)) return true;
			if($mechanism == 'a' && self::host_matches($target, $ip, $prefix, $resolver)) return true;
			if($mechanism == 'mx') {
				foreach(call_user_func($resolver, $target, 'MX') as $mx) {
					if(self::host_matches($mx, $ip, $prefix, $resolver)) return true;
				}
			}
			if($mechanism == 'include' && self::spf_allows($target, $ip, $resolver, $depth + 1) === true) return true;
		}

		return false;
	}

	public static function spf_record($domain, $resolver = null) {
		$resolver = $resolver ? $resolver : array(__CLASS__, 'resolve');
		foreach(call_user_func($resolver, $domain, 'TXT') as $txt) {
			if(stripos($txt, 'v=spf1') === 0) return $txt;
		}

		return null;
	}

	private static function host_matches($host, $ip, $prefix, $resolver) {
		$type = strpos($ip, ':') === false ? 'A' : 'AAAA';
		foreach(call_user_func($resolver, $host, $type) as $address) {
			if(self::ip_in_cidr($ip, $address . $prefix)) return true;
		}

		return false;
	}

	/**
	 * @return array list of array('check' => name, 'state' => 'ok'|'warning'|'error', 'detail' => text) for mail domain $domain served by $hostname at public IPv4 $ip
	 */
	public static function check($domain, $hostname, $ip, $dkim_enabled, $dkim_selector, $dkim_public) {
		$results = array();

		$mx = self::resolve($domain, 'MX');
		$mx_ok = false;
		foreach($mx as $host) {
			if(in_array($ip, self::resolve($host, 'A'), true)) $mx_ok = true;
		}
		$results[] = array('check' => 'mx', 'state' => $mx ? ($mx_ok ? 'ok' : 'warning') : 'error', 'detail' => implode(', ', $mx));

		$spf = self::spf_record($domain);
		$spf_ok = self::spf_allows($domain, $ip);
		$results[] = array('check' => 'spf', 'state' => $spf_ok ? 'ok' : 'error', 'detail' => (string)$spf);

		if($dkim_enabled) {
			$txt = implode('', self::resolve($dkim_selector . '._domainkey.' . $domain, 'TXT'));
			$published = self::txt_tag($txt, 'p');
			$state = $published !== null && $published === self::dkim_key($dkim_public) ? 'ok' : 'error';
			$results[] = array('check' => 'dkim', 'state' => $state, 'detail' => $dkim_selector . '._domainkey.' . $domain . ($published === null ? '' : ': p=' . substr($published, 0, 24) . '…'));
		} else {
			$results[] = array('check' => 'dkim', 'state' => 'warning', 'detail' => '');
		}

		$dmarc = '';
		foreach(self::resolve('_dmarc.' . $domain, 'TXT') as $txt) {
			if(stripos($txt, 'v=DMARC1') === 0) $dmarc = $txt;
		}
		$policy = $dmarc === '' ? null : self::txt_tag($dmarc, 'p');
		$results[] = array('check' => 'dmarc', 'state' => $policy === 'quarantine' || $policy === 'reject' ? 'ok' : ($policy === null ? 'error' : 'warning'), 'detail' => $dmarc);

		$ptr = self::resolve(self::reverse($ip) . '.in-addr.arpa', 'PTR');
		$ptr_ok = in_array(strtolower($hostname), array_map('strtolower', $ptr), true) && in_array($ip, self::resolve($hostname, 'A'), true);
		$results[] = array('check' => 'ptr', 'state' => $ptr_ok ? 'ok' : 'error', 'detail' => $ip . ' → ' . implode(', ', $ptr) . ' / HELO ' . $hostname);

		foreach(self::$blacklists as $zone) {
			$answer = self::resolve(self::reverse($ip) . '.' . $zone, 'A');
			if(empty($answer)) {
				$state = 'ok';
			} elseif(strpos($answer[0], '127.255.255.') === 0) {
				$state = 'warning';
			} else {
				$state = 'error';
			}
			$results[] = array('check' => 'blacklist', 'state' => $state, 'detail' => $zone . ($answer ? ': ' . implode(', ', $answer) : ''));
		}

		return $results;
	}
}
