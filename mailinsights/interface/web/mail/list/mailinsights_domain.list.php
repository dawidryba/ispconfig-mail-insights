<?php

$liste['name'] = 'mailinsights_domain';
$liste['table'] = 'mail_domain';
$liste['table_idx'] = 'domain_id';
$liste['search_prefix'] = 'search_';
$liste['records_per_page'] = '15';
$liste['file'] = 'mailinsights_domain_list.php';
$liste['edit_file'] = 'mailinsights_domain.php';
$liste['delete_file'] = '';
$liste['paging_tpl'] = 'templates/paging.tpl.htm';
$liste['auth'] = 'yes';

$liste['item'][] = array(
	'field' => 'domain',
	'datatype' => 'VARCHAR',
	'formtype' => 'TEXT',
	'op' => 'like',
	'prefix' => '%',
	'suffix' => '%',
	'width' => '',
	'value' => ''
);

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

