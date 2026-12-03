<?php

$liste['name'] = 'mailinsights_config';
$liste['table'] = 'mailinsights_config';
$liste['table_idx'] = 'config_id';
$liste['search_prefix'] = 'search_';
$liste['records_per_page'] = '15';
$liste['file'] = 'mailinsights_config_list.php';
$liste['edit_file'] = 'mailinsights_config_edit.php';
$liste['delete_file'] = 'mailinsights_config_del.php';
$liste['paging_tpl'] = 'templates/paging.tpl.htm';
$liste['auth'] = 'yes';

$liste['item'][] = array(
	'field' => 'server_id',
	'datatype' => 'INTEGER',
	'formtype' => 'SELECT',
	'op' => '=',
	'prefix' => '',
	'suffix' => '',
	'datasource' => array(
		'type' => 'SQL',
		'querystring' => 'SELECT server_id, server_name FROM server WHERE mail_server = 1 AND {AUTHSQL} ORDER BY server_name',
		'keyfield' => 'server_id',
		'valuefield' => 'server_name'
	),
	'width' => '',
	'value' => ''
);

$liste['item'][] = array(
	'field' => 'ratelimit_per_hour',
	'datatype' => 'INTEGER',
	'formtype' => 'TEXT',
	'op' => '=',
	'prefix' => '',
	'suffix' => '',
	'width' => '',
	'value' => ''
);

$liste['item'][] = array(
	'field' => 'alert_sent_per_hour',
	'datatype' => 'INTEGER',
	'formtype' => 'TEXT',
	'op' => '=',
	'prefix' => '',
	'suffix' => '',
	'width' => '',
	'value' => ''
);

$liste['item'][] = array(
	'field' => 'auto_disable_smtp',
	'datatype' => 'VARCHAR',
	'formtype' => 'SELECT',
	'op' => '=',
	'prefix' => '',
	'suffix' => '',
	'width' => '',
	'value' => array('y' => $app->lng('yes_txt'), 'n' => $app->lng('no_txt'))
);

