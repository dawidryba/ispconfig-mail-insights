<?php
require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

$app->auth->check_module_permissions('mail');
$app->auth->csrf_token_check('GET');
$app->uses('tform');

$lng_file = 'lib/lang/' . $app->functions->check_language($_SESSION['s']['language']) . '_mailinsights_message_list.lng';
include file_exists($lng_file) ? $lng_file : 'lib/lang/en_mailinsights_message_list.lng';

if(!isset($_GET['wb']) || !in_array($_GET['wb'], array('W', 'B'), true)) $app->error($wb['invalid_request_txt']);
$wb_type = $_GET['wb'];
$id = $app->functions->intval(isset($_GET['id']) ? $_GET['id'] : 0);

$message = $app->db->queryOneRecord('SELECT * FROM mailinsights_message WHERE message_id = ? AND ' . $app->tform->getAuthSQL('r', 'mailinsights_message'), $id);
if(!$message || $message['mailuser_id'] == 0 || $message['sender'] === '' || $message['direction'] == 'out') $app->error($wb['invalid_request_txt']);

$mailbox = $app->db->queryOneRecord('SELECT * FROM mail_user WHERE mailuser_id = ? AND ' . $app->tform->getAuthSQL('u', 'mail_user'), $message['mailuser_id']);
if(!$mailbox) $app->error($wb['invalid_request_txt']);

$policy_user = $app->db->queryOneRecord('SELECT id FROM spamfilter_users WHERE email = ? AND server_id = ?', $mailbox['email'], $mailbox['server_id']);
if(!$policy_user) $app->error($wb['no_spamfilter_user_txt']);

$existing = $app->db->queryOneRecord('SELECT wblist_id, wb FROM spamfilter_wblist WHERE rid = ? AND email = ?', $policy_user['id'], $message['sender']);
if($existing) {
	if($existing['wb'] != $wb_type) $app->db->datalogUpdate('spamfilter_wblist', array('wb' => $wb_type, 'active' => 'y'), 'wblist_id', $existing['wblist_id']);
} else {
	$app->tform->loadFormDef('form/spamfilter_whitelist.tform.php');
	if(!$app->tform->checkClientLimit('limit_spamfilter_wblist')) $app->error($wb['limit_spamfilter_wblist_txt']);
	$app->db->datalogInsert('spamfilter_wblist', array(
		'sys_userid' => $mailbox['sys_userid'],
		'sys_groupid' => $mailbox['sys_groupid'],
		'sys_perm_user' => 'riud',
		'sys_perm_group' => 'riud',
		'sys_perm_other' => '',
		'server_id' => $mailbox['server_id'],
		'wb' => $wb_type,
		'rid' => $policy_user['id'],
		'email' => $message['sender'],
		'priority' => 5,
		'active' => 'y',
	), 'wblist_id');
}

echo 'HEADER_REDIRECT:mail/mailinsights_message_list.php?done=' . $wb_type;
