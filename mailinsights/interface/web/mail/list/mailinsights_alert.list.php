<?php

$liste['name'] = 'mailinsights_alert';
$liste['table'] = 'mailinsights_alert';
$liste['table_idx'] = 'alert_id';
$liste['search_prefix'] = 'search_';
$liste['records_per_page'] = '15';
$liste['file'] = 'mailinsights_alert_list.php';
$liste['edit_file'] = '';
$liste['delete_file'] = '';
$liste['paging_tpl'] = 'templates/paging.tpl.htm';
$liste['auth'] = 'yes';

$lng_file = 'lib/lang/' . $app->functions->check_language($_SESSION['s']['language']) . '_mailinsights_alert_list.lng';
include file_exists($lng_file) ? $lng_file : 'lib/lang/en_mailinsights_alert_list.lng';

$liste['item'][] = array(
	'field' => 'hour',
	'datatype' => 'DATETIME',
	'formtype' => 'TEXT',
	'op' => 'like',
	'prefix' => '%',
	'suffix' => '%',
	'width' => '',
	'value' => ''
);

$liste['item'][] = array(
	'field' => 'email',
	'datatype' => 'VARCHAR',
	'formtype' => 'TEXT',
	'op' => 'like',
	'prefix' => '%',
	'suffix' => '%',
	'width' => '',
	'value' => ''
);

$liste['item'][] = array(
	'field' => 'type',
	'datatype' => 'VARCHAR',
	'formtype' => 'SELECT',
	'op' => '=',
	'prefix' => '',
	'suffix' => '',
	'width' => '',
	'value' => array('sent' => $wb['type_sent_txt'], 'ratelimited' => $wb['type_ratelimited_txt'], 'auth_failed' => $wb['type_auth_failed_txt'])
);

$liste['item'][] = array(
	'field' => 'value',
	'datatype' => 'INTEGER',
	'formtype' => 'TEXT',
	'op' => '=',
	'prefix' => '',
	'suffix' => '',
	'width' => '',
	'value' => ''
);

$liste['item'][] = array(
	'field' => 'threshold',
	'datatype' => 'INTEGER',
	'formtype' => 'TEXT',
	'op' => '=',
	'prefix' => '',
	'suffix' => '',
	'width' => '',
	'value' => ''
);

$liste['item'][] = array(
	'field' => 'action',
	'datatype' => 'VARCHAR',
	'formtype' => 'SELECT',
	'op' => '=',
	'prefix' => '',
	'suffix' => '',
	'width' => '',
	'value' => array('smtp_disabled' => $wb['action_smtp_disabled_txt'])
);

