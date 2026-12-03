<?php
require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

$list_def_file = 'list/mailinsights_message.list.php';

$app->auth->check_module_permissions('mail');

$app->load('listform_actions');

class list_action extends listform_actions {

	function onShow() {
		global $app;

		$done = isset($_GET['done']) && in_array($_GET['done'], array('W', 'B'), true) ? $_GET['done'] : '';
		if($done !== '') $app->tpl->setVar('msg', $app->listform->lng($done == 'W' ? 'allowed_msg_txt' : 'blocked_msg_txt'));

		parent::onShow();
	}

	function prepareDataRow($rec) {
		global $app;

		$raw = $rec;
		$rec = parent::prepareDataRow($rec);
		foreach(array('reason', 'relay', 'client_ip', 'sasl_user', 'spam_action', 'spam_symbols', 'qid') as $field) {
			$rec[$field] = $app->functions->htmlentities($raw[$field]);
		}
		$rec['size'] = $raw['size'] > 0 ? $app->functions->formatBytes($raw['size']) : '';
		$rec['spam_score'] = $raw['spam_score'] === null ? '' : $app->functions->htmlentities($raw['spam_score']);
		$rec['status_class'] = $raw['status'] == 'sent' ? 'success' : ($raw['status'] == 'deferred' ? 'warning' : 'danger');
		$rec['can_wblist'] = $raw['mailuser_id'] > 0 && $raw['sender'] !== '' && $raw['direction'] != 'out' ? 1 : 0;

		return $rec;
	}
}

$list = new list_action;
$list->SQLOrderBy = 'ORDER BY mailinsights_message.tstamp DESC, mailinsights_message.message_id DESC';
$list->onLoad();
