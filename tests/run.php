<?php

date_default_timezone_set("Europe/Warsaw");
require __DIR__ . '/../mailinsights/server/lib/mailinsights.inc.php';
require __DIR__ . '/../mailinsights/interface/lib/classes/mailinsights_dns.inc.php';

$failures = 0;
function check($name, $condition) {
	global $failures;
	if(!$condition) {
		$failures++;
		echo "FAIL $name\n";
	}
}

function hour_of($iso) {
	return mailinsights::hour(strtotime($iso));
}

check('iso time', mailinsights::time('2026-12-03T08:20:01.977195+01:00 mx postfix') === strtotime('2026-12-03T07:20:01Z'));
check('syslog time', mailinsights::time('Dec  3 09:30:00 mx postfix') === strtotime('Dec 3 09:30:00'));
check('no time', mailinsights::time('garbage') === null);

$c = new mailinsights();
foreach(file(__DIR__ . '/fixtures/rspamd.log') as $line) $c->feed_rspamd($line);
foreach(file(__DIR__ . '/fixtures/mail.log') as $line) $c->feed_mail($line);

$m = $c->messages;
$reject = $m['9A70CD40910 anna@example.com'];
check('milter reject', $reject['direction'] == 'reject' && $reject['status'] == 'rejected' && $reject['client_ip'] == '198.51.100.7');
check('reject carries rspamd verdict', $reject['spam_action'] == 'soft reject' && $reject['spam_score'] == 8.33);
check('top positive symbols', $reject['spam_symbols'] == 'BAYES_SPAM(4.85) FORGED_RECIPIENTS(2) R_MIXED_CHARSET(1.58)');

$in = $m['1271BD408E8 anna@example.com'];
check('inbound delivery', $in['direction'] == 'in' && $in['status'] == 'sent' && $in['sender'] == 'karol@partner.example' && $in['size'] == 447977);

check('deferred then sent keeps one row', $m['4AB12C0001 bob@remote.example']['status'] == 'sent');
check('bounce', $m['4AB12C0001 nobody@remote.example']['status'] == 'bounced' && $m['4AB12C0001 nobody@remote.example']['sasl_user'] == 'anna@example.com');
check('outbound direction', $m['4AB12C0001 bob@remote.example']['direction'] == 'out');

$noqueue = array_values(array_filter($m, function($row) { return $row['recipient'] == 'ghost@example.com'; }));
check('noqueue reject with synthetic id', count($noqueue) == 1 && strpos($noqueue[0]['qid'], 'NQ') === 0 && strpos($noqueue[0]['reason'], 'User unknown') !== false);

$h08 = hour_of('2026-12-03T08:00:00+01:00');
$h09 = hour_of('2026-12-03T09:00:00+01:00');
$h10 = hour_of('2026-12-03T10:00:00+01:00');
$s = $c->stats;
check('rejected counted for recipient', $s["anna@example.com $h08"]['rejected'] == 1);
check('received counted', $s["anna@example.com $h08"]['received'] == 1 && $s["anna@example.com $h08"]['received_bytes'] == 447977);
check('sent counted once despite retry', $s["anna@example.com $h09"]['sent'] == 1 && $s["anna@example.com $h09"]['sent_bytes'] == 2048);
check('bounced counted for sender', $s["anna@example.com $h09"]['bounced'] == 1);
check('spam delivered to junk counted', $s["anna@example.com $h09"]['spam'] == 1 && $s["anna@example.com $h09"]['received'] == 1);
check('ratelimited counted for lowercased user', $s["anna@example.com $h09"]['ratelimited'] == 1);
check('remote recipients not counted as received', !isset($s["bob@remote.example $h09"]['received']));

$l = $c->logins;
check('smtp auth failure', $l["anna@example.com $h09 92.0.2.224 smtp"]['failed'] == 1);
check('imap login ok', $l["anna@example.com $h09 192.0.2.44 imap"]['ok'] == 1);
check('dovecot 2.4 login ok', $l["anna@example.com $h09 192.0.2.45 pop3"]['ok'] == 1);
check('pop3 failure counts attempts', $l["anna@example.com $h09 203.0.113.99 pop3"]['failed'] == 3);
check('dovecot 2.4 failure format', $l["anna@example.com $h10 203.0.113.99 imap"]['failed'] == 1);

check('removed messages leave queue', !isset($c->queue['1271BD408E8']) && !isset($c->queue['4AB12C0001']));
$c->prune(time() + 10 * 86400);
check('prune drops old entries', count($c->queue) == 0);

$conf = mailinsights::ratelimit_config(150);
check('ratelimit marker first', strpos($conf, mailinsights::RATELIMIT_MARKER) === 0);
check('ratelimit rate', strpos($conf, 'rate = "150 / 1h";') !== false && strpos($conf, 'selector = "user.lower";') !== false);

$tmp = tempnam(sys_get_temp_dir(), 'mailinsights');
$state = array();
file_put_contents($tmp, "a\n");
check('first read records offset', mailinsights::read_new($state, 'k', $tmp) === '');
file_put_contents($tmp, "b\nc", FILE_APPEND);
check('only complete new lines', mailinsights::read_new($state, 'k', $tmp) === "b\n");
file_put_contents($tmp, "x\n");
check('truncated file read from start', mailinsights::read_new($state, 'k', $tmp) === "x\n");
unlink($tmp);

check('ipv4 in cidr', mailinsights_dns::ip_in_cidr('192.0.2.44', '192.0.2.0/24'));
check('ipv4 not in cidr', !mailinsights_dns::ip_in_cidr('192.0.3.1', '192.0.2.0/24'));
check('ipv4 exact', mailinsights_dns::ip_in_cidr('192.0.2.44', '192.0.2.44'));
check('ipv6 in cidr', mailinsights_dns::ip_in_cidr('2001:db8::1', '2001:db8::/32'));
check('family mismatch', !mailinsights_dns::ip_in_cidr('192.0.2.1', '2001:db8::/32'));
check('dkim key normalised', mailinsights_dns::dkim_key("-----BEGIN PUBLIC KEY-----\nMIIBIj\nANBg==\n-----END PUBLIC KEY-----\n") === 'MIIBIjANBg==');
check('dkim key from txt', mailinsights_dns::txt_tag('v=DKIM1; k=rsa; p=MIIB IjANBg==', 'p') === 'MIIBIjANBg==');
check('dmarc policy', mailinsights_dns::txt_tag('v=DMARC1; p=quarantine; rua=mailto:x@example.com', 'p') === 'quarantine');
check('reverse ipv4', mailinsights_dns::reverse('192.0.2.44') === '44.2.0.192');

$resolver = function($name, $type) {
	$txt = array(
		'example.com' => array('v=spf1 mx include:_spf.provider.example ~all'),
		'_spf.provider.example' => array('v=spf1 ip4:198.51.100.0/24 -all'),
		'loop.example' => array('v=spf1 include:loop.example -all'),
	);
	if($type == 'TXT') return isset($txt[$name]) ? $txt[$name] : array();
	if($type == 'MX') return $name == 'example.com' ? array('mx.example.com') : array();
	if($type == 'A') return $name == 'mx.example.com' ? array('192.0.2.44') : array();
	return array();
};
check('spf via mx', mailinsights_dns::spf_allows('example.com', '192.0.2.44', $resolver) === true);
check('spf via include', mailinsights_dns::spf_allows('example.com', '198.51.100.20', $resolver) === true);
check('spf not listed', mailinsights_dns::spf_allows('example.com', '203.0.113.1', $resolver) === false);
check('spf include loop stops', mailinsights_dns::spf_allows('loop.example', '203.0.113.1', $resolver) === false);
check('spf missing', mailinsights_dns::spf_allows('none.example', '203.0.113.1', $resolver) === null);

echo $failures === 0 ? "OK\n" : "$failures failed\n";
exit($failures === 0 ? 0 : 1);
