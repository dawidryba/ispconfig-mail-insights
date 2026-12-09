<?php

class mailinsights {

	const STATE_FILE = '/var/lib/ispconfig-mailinsights/state.json';
	const MAIL_LOG = '/var/log/mail.log';
	const RSPAMD_LOG = '/var/log/rspamd/rspamd.log';
	const RATELIMIT_FILE = '/etc/rspamd/local.d/ratelimit.conf';
	const RATELIMIT_MARKER = '# Managed by ISPConfig Mail Insights';
	const QUEUE_TTL = 432000;

	public static $local_transports = array('lmtp', 'virtual', 'local', 'pipe');
	public static $spam_actions = array('add header', 'rewrite subject');

	public $queue;
	public $messages = array();
	public $stats = array();
	public $logins = array();

	public function __construct($queue = array()) {
		$this->queue = $queue;
	}

	/**
	 * @return int|null unix time of a syslog (ISO 8601 or "Mon DD HH:MM:SS") or rspamd ("YYYY-MM-DD HH:MM:SS") log line, null when the line has no known timestamp
	 */
	public static function time($line) {
		if(preg_match('/^(\d{4}-\d\d-\d\d[T ]\d\d:\d\d:\d\d)(\.\d+)?(Z|[+-]\d\d:?\d\d)?\s/', $line, $m)) {
			return strtotime($m[1] . (isset($m[3]) ? $m[3] : ''));
		}
		if(preg_match('/^([A-Z][a-z]{2}\s+\d+ \d\d:\d\d:\d\d)\s/', $line, $m)) {
			$time = strtotime($m[1]);
			return $time > time() + 86400 ? strtotime('-1 year', $time) : $time;
		}

		return null;
	}

	public static function hour($time) {
		return $time - $time % 3600;
	}

	public function feed_rspamd($line) {
		if(strpos($line, 'rspamd_task_write_log') === false || !preg_match('/ qid: <([^>]+)>/', $line, $qid)) return;
		if(!preg_match('/\(default: [FT] \(([^)]+)\): \[(-?[0-9.]+)\//', $line, $result)) return;

		$symbols = array();
		if(preg_match_all('/\b([A-Z][A-Z0-9_]+)\((-?[0-9]+\.[0-9]+)\)/', $line, $m, PREG_SET_ORDER)) {
			foreach($m as $symbol) {
				if($symbol[2] > 0) $symbols[$symbol[1]] = (float)$symbol[2];
			}
		}
		arsort($symbols);
		$top = array();
		foreach(array_slice($symbols, 0, 5, true) as $name => $score) $top[] = $name . '(' . $score . ')';

		$entry = $this->entry($qid[1], self::time($line));
		$entry['spam'] = array('action' => $result[1], 'score' => (float)$result[2], 'symbols' => implode(' ', $top));
		$this->queue[$qid[1]] = $entry;

		if(strpos($line, 'RATELIMITED(') !== false) {
			if(preg_match('/ user: ([^,\s]+),/', $line, $user)) $this->count($user[1], $entry['t'], 'ratelimited');
		}
	}

	public function feed_mail($line) {
		$time = self::time($line);
		if($time === null) return;
		if(preg_match('#\spostfix(?:/[\w.-]+)*/(\w+)\[\d+\]: (.*)$#', $line, $m)) {
			$this->postfix($time, $m[1], $m[2]);
		} elseif(preg_match('#\sdovecot(?:\[\d+\])?: (imap|pop3|submission|managesieve)-login: (.*)$#', $line, $m)) {
			$this->dovecot($time, $m[1], $m[2]);
		}
	}

	public function prune($now) {
		foreach($this->queue as $qid => $entry) {
			if($entry['t'] < $now - self::QUEUE_TTL) unset($this->queue[$qid]);
		}
	}

	private function postfix($time, $program, $text) {
		if(preg_match('/^NOQUEUE: reject: RCPT from [^\[]*\[([^\]]+)\]: (.*?); from=<([^>]*)> to=<([^>]*)>/', $text, $m)) {
			$this->reject($time, '', $m[1], $m[3], $m[4], $m[2]);
			return;
		}
		if(preg_match('/^warning: [^\[]*\[([^\]]+)\]: SASL \S+ authentication failed:.*?sasl_username=([^,\s]+)/', $text, $m)) {
			$this->login($time, $m[2], $m[1], 'smtp', 0, 1);
			return;
		}
		if(!preg_match('/^([0-9A-Za-z]{8,20}): (.*)$/', $text, $q)) return;
		$qid = $q[1];
		$text = $q[2];

		if($program == 'smtpd' && preg_match('/^client=[^\[]*\[([^\]]+)\](?:.*?sasl_username=([^,\s]+))?/', $text, $m)) {
			$entry = $this->entry($qid, $time);
			$entry['ip'] = $m[1];
			if(isset($m[2])) $entry['sasl'] = strtolower($m[2]);
			$this->queue[$qid] = $entry;
		} elseif($program == 'cleanup' && preg_match('/^milter-(?:reject|discard): \S+ from [^\[]*\[([^\]]+)\]: (.*?); from=<([^>]*)> to=<([^>]*)>/', $text, $m)) {
			$this->reject($time, $qid, $m[1], $m[3], $m[4], $m[2]);
		} elseif($program == 'qmgr' && preg_match('/^from=<([^>]*)>, size=(\d+), nrcpt=(\d+)/', $text, $m)) {
			$entry = $this->entry($qid, $time);
			$entry['from'] = strtolower($m[1]);
			$entry['size'] = (int)$m[2];
			if(isset($entry['sasl']) && empty($entry['counted'])) {
				$this->count($entry['sasl'], $time, 'sent');
				$this->count($entry['sasl'], $time, 'sent_bytes', $entry['size']);
				$entry['counted'] = true;
			}
			$this->queue[$qid] = $entry;
		} elseif($program == 'qmgr' && $text == 'removed') {
			unset($this->queue[$qid]);
		} elseif(preg_match('/^to=<([^>]*)>,(?: orig_to=<[^>]*>,)? relay=([^,]+), .*?status=(\w+) \((.*)\)$/', $text, $m)) {
			$this->deliver($time, $qid, $program, strtolower($m[1]), $m[2], $m[3], $m[4]);
		}
	}

	private function deliver($time, $qid, $program, $to, $relay, $status, $reason) {
		$entry = $this->entry($qid, $time);
		$local = in_array($program, self::$local_transports, true);
		$spam = isset($entry['spam']) ? $entry['spam'] : null;

		$this->message($entry, $time, $local ? 'in' : 'out', $to, $status, $relay, $reason);

		if($local && $status == 'sent') {
			$this->count($to, $time, 'received');
			$this->count($to, $time, 'received_bytes', isset($entry['size']) ? $entry['size'] : 0);
			if($spam && in_array($spam['action'], self::$spam_actions, true)) $this->count($to, $time, 'spam');
		}
		if(!$local && $status == 'bounced' && isset($entry['sasl'])) {
			$this->count($entry['sasl'], $time, 'bounced');
		}
	}

	private function reject($time, $qid, $ip, $from, $to, $reason) {
		$entry = $qid !== '' ? $this->entry($qid, $time) : array('qid' => '', 't' => $time);
		if($qid === '') $entry['qid'] = 'NQ' . substr(sha1($time . $ip . $from . $to), 0, 14);
		$entry['ip'] = $ip;
		$entry['from'] = strtolower($from);
		$this->message($entry, $time, 'reject', strtolower($to), 'rejected', '', $reason);
		$this->count(strtolower($to), $time, 'rejected');
		if($qid !== '') unset($this->queue[$qid]);
	}

	private function dovecot($time, $service, $text) {
		if(!preg_match('/user=<([^>]+)>/', $text, $user) || !preg_match('/rip=([0-9a-fA-F.:]+)/', $text, $ip)) return;
		if(preg_match('/^(Login|Logged in): /', $text)) {
			$this->login($time, $user[1], $ip[1], $service, 1, 0);
		} elseif(preg_match('/\(auth failed, (\d+) attempts?/', $text, $failed)) {
			$this->login($time, $user[1], $ip[1], $service, 0, (int)$failed[1]);
		}
	}

	private function entry($qid, $time) {
		if(isset($this->queue[$qid])) return $this->queue[$qid];

		return array('qid' => $qid, 't' => $time === null ? time() : $time);
	}

	private function message($entry, $time, $direction, $to, $status, $relay, $reason) {
		$spam = isset($entry['spam']) ? $entry['spam'] : null;
		$this->messages[$entry['qid'] . ' ' . $to] = array(
			'tstamp' => $time,
			'qid' => $entry['qid'],
			'direction' => $direction,
			'sender' => isset($entry['from']) ? $entry['from'] : '',
			'recipient' => $to,
			'size' => isset($entry['size']) ? $entry['size'] : 0,
			'status' => $status,
			'relay' => substr($relay, 0, 255),
			'reason' => substr($reason, 0, 255),
			'client_ip' => isset($entry['ip']) ? $entry['ip'] : '',
			'sasl_user' => isset($entry['sasl']) ? $entry['sasl'] : '',
			'spam_action' => $spam ? $spam['action'] : '',
			'spam_score' => $spam ? $spam['score'] : null,
			'spam_symbols' => $spam ? $spam['symbols'] : '',
		);
	}

	private function count($address, $time, $field, $value = 1) {
		$key = strtolower($address) . ' ' . self::hour($time);
		if(!isset($this->stats[$key])) $this->stats[$key] = array();
		$this->stats[$key][$field] = (isset($this->stats[$key][$field]) ? $this->stats[$key][$field] : 0) + $value;
	}

	private function login($time, $user, $ip, $service, $ok, $failed) {
		$key = strtolower($user) . ' ' . self::hour($time) . ' ' . $ip . ' ' . $service;
		if(!isset($this->logins[$key])) $this->logins[$key] = array('ok' => 0, 'failed' => 0);
		$this->logins[$key]['ok'] += $ok;
		$this->logins[$key]['failed'] += $failed;
	}

	public static function ratelimit_config($per_hour) {
		$per_hour = (int)$per_hour;

		return self::RATELIMIT_MARKER . "\n"
			. "rates {\n"
			. "  mailinsights_user {\n"
			. "    selector = \"user.lower\";\n"
			. "    bucket {\n"
			. "      burst = " . $per_hour . ";\n"
			. "      rate = \"" . $per_hour . " / 1h\";\n"
			. "    }\n"
			. "  }\n"
			. "}\n";
	}

	/**
	 * @return string complete lines appended to $file since $state[$key] (offset and inode), capped at $max_bytes; the first call only records the end of the file; $state is updated in place
	 */
	public static function read_new(&$state, $key, $file, $max_bytes = 67108864) {
		$real = @realpath($file);
		if($real === false) return '';
		clearstatcache(true, $real);
		$stat = @stat($real);
		if($stat === false) return '';

		if(!isset($state[$key])) {
			$state[$key] = array('inode' => $stat['ino'], 'offset' => $stat['size']);
			return '';
		}
		$previous = $state[$key];
		$offset = $previous['inode'] == $stat['ino'] && $previous['offset'] <= $stat['size'] ? $previous['offset'] : 0;
		$text = '';
		$length = min($stat['size'] - $offset, $max_bytes);
		if($length > 0 && ($fp = @fopen($real, 'rb'))) {
			fseek($fp, $offset);
			$text = fread($fp, $length);
			fclose($fp);
		}
		$cut = strrpos($text, "\n");
		$text = $cut === false ? '' : substr($text, 0, $cut + 1);
		$state[$key] = array('inode' => $stat['ino'], 'offset' => $offset + strlen($text));

		return $text;
	}
}
