<?php
require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

$app->auth->check_module_permissions('mail');

$app->uses('tpl,tform');
$app->tpl->newTemplate('form.tpl.htm');
$app->tpl->setInclude('content_tpl', 'templates/mailinsights_mailbox.htm');

$lng_file = 'lib/lang/' . $app->functions->check_language($_SESSION['s']['language']) . '_mailinsights_mailbox.lng';
include file_exists($lng_file) ? $lng_file : 'lib/lang/en_mailinsights_mailbox.lng';

$id = $app->functions->intval(isset($_REQUEST['id']) ? $_REQUEST['id'] : 0);
$mailbox = $app->db->queryOneRecord('SELECT mailuser_id, email, quota, disablesmtp FROM mail_user WHERE mailuser_id = ? AND ' . $app->tform->getAuthSQL('r', 'mail_user'), $id);
if(!$mailbox) $app->error($wb['no_permission_txt']);

$ranges = array('24h' => array(86400, 'H:i'), '7d' => array(604800, 'd.m H:i'), '30d' => array(2592000, 'd.m'));
$range = isset($_GET['range']) && isset($ranges[$_GET['range']]) ? $_GET['range'] : '24h';
list($span, $format) = $ranges[$range];
$daily = $range == '30d';
$start = $daily ? strtotime('today') - 29 * 86400 : time() - $span - (time() - $span) % 3600;

$fields = array('sent', 'sent_bytes', 'received', 'received_bytes', 'rejected', 'spam', 'bounced', 'ratelimited', 'auth_ok', 'auth_failed');
$select = array();
foreach($fields as $field) $select[] = 'SUM(' . $field . ') AS ' . $field;
$bucket = $daily ? 'UNIX_TIMESTAMP(DATE(FROM_UNIXTIME(hour)))' : 'hour';
$rows = $app->db->queryAllRecords('SELECT ' . $bucket . ' AS bucket, ' . implode(', ', $select) . ' FROM mailinsights_stats WHERE mailuser_id = ? AND hour >= ? GROUP BY bucket', $id, $start);

$by_bucket = array();
foreach(is_array($rows) ? $rows : array() as $row) $by_bucket[$daily ? date('Y-m-d', $row['bucket']) : (int)$row['bucket']] = $row;

$series = array_fill_keys(array_merge(array('labels'), $fields), array());
$totals = array_fill_keys($fields, 0);
for($t = $start; $t <= time(); $t = $daily ? strtotime('+1 day', $t) : $t + 3600) {
	$key = $daily ? date('Y-m-d', $t) : $t;
	$series['labels'][] = date($format, $t);
	foreach($fields as $field) {
		$value = isset($by_bucket[$key]) ? (int)$by_bucket[$key][$field] : 0;
		$series[$field][] = $value;
		$totals[$field] += $value;
	}
}

$quota_rows = $app->db->queryAllRecords('SELECT day, used FROM mailinsights_quota WHERE mailuser_id = ? AND day >= CURDATE() - INTERVAL 90 DAY ORDER BY day', $id);
$quota_labels = array();
$quota_used = array();
foreach(is_array($quota_rows) ? $quota_rows : array() as $row) {
	$quota_labels[] = date('d.m', strtotime($row['day']));
	$quota_used[] = round($row['used'] / 1048576);
}

$logins = $app->db->queryAllRecords('SELECT ip, service, SUM(ok) AS ok, SUM(failed) AS failed, MAX(hour) AS last FROM mailinsights_login WHERE mailuser_id = ? AND hour >= ? GROUP BY ip, service ORDER BY failed DESC, ok DESC LIMIT 30', $id, time() - 604800);
foreach(is_array($logins) ? $logins : array() as $key => $login) {
	$logins[$key]['ip'] = $app->functions->htmlentities($login['ip']);
	$logins[$key]['last'] = date('Y-m-d H:00', $login['last']);
	$logins[$key]['row_class'] = $login['failed'] > 0 && $login['ok'] == 0 ? 'danger' : '';
}
$last_login = $app->db->queryOneRecord('SELECT MAX(hour) AS hour FROM mailinsights_login WHERE mailuser_id = ? AND ok > 0', $id);

$alerts = $app->db->queryAllRecords('SELECT hour, type, value, threshold, action FROM mailinsights_alert WHERE mailuser_id = ? ORDER BY hour DESC LIMIT 5', $id);
foreach(is_array($alerts) ? $alerts : array() as $key => $alert) {
	$alerts[$key]['hour'] = date('Y-m-d H:00', $alert['hour']);
	$alerts[$key]['type'] = $wb['alert_' . $alert['type'] . '_txt'];
	$alerts[$key]['action'] = $alert['action'] == 'smtp_disabled' ? $wb['smtp_disabled_txt'] : '';
}

$json = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$app->tpl->setVar(array(
	'id' => $id,
	'email' => $app->functions->htmlentities($mailbox['email']),
	'email_url' => urlencode($mailbox['email']),
	'range_' . $range => 1,
	'smtp_disabled' => $mailbox['disablesmtp'] == 'y' ? 1 : 0,
	'quota' => $mailbox['quota'] > 0 ? $app->functions->formatBytes($mailbox['quota']) : $wb['unlimited_txt'],
	'quota_limit_mb' => $mailbox['quota'] > 0 ? round($mailbox['quota'] / 1048576) : 'null',
	'used' => $quota_used ? end($quota_used) . ' MB' : '-',
	'last_login' => $last_login && $last_login['hour'] ? date('Y-m-d H:00', $last_login['hour']) : '-',
	'chart_labels' => json_encode($series['labels'], $json),
	'quota_labels' => json_encode($quota_labels, $json),
	'quota_used' => json_encode($quota_used, $json),
	'has_quota' => $quota_used ? 1 : 0,
));
foreach($fields as $field) {
	$app->tpl->setVar('chart_' . $field, json_encode($series[$field], $json));
	$app->tpl->setVar('total_' . $field, strpos($field, 'bytes') === false ? $totals[$field] : $app->functions->formatBytes($totals[$field]));
}
$app->tpl->setLoop('logins', is_array($logins) ? $logins : array());
$app->tpl->setLoop('alerts', is_array($alerts) ? $alerts : array());
$app->tpl->setVar($wb);
$app->tpl_defaults();
$app->tpl->pparse();
