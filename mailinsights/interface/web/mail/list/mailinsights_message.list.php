<?php

$liste['name'] = 'mailinsights_message';
$liste['table'] = 'mailinsights_message';
$liste['table_idx'] = 'message_id';
$liste['search_prefix'] = 'search_';
$liste['records_per_page'] = '50';
$liste['file'] = 'mailinsights_message_list.php';
$liste['edit_file'] = '';
$liste['delete_file'] = '';
$liste['paging_tpl'] = 'templates/paging.tpl.htm';
$liste['auth'] = 'yes';

$lng_file = 'lib/lang/' . $app->functions->check_language($_SESSION['s']['language']) . '_mailinsights_message_list.lng';
include file_exists($lng_file) ? $lng_file : 'lib/lang/en_mailinsights_message_list.lng';

$liste['item'][] = array(
	'field' => 'tstamp',
	'datatype' => 'DATETIME',
	'formtype' => 'TEXT',
	'op' => 'like',
	'prefix' => '%',
	'suffix' => '%',
	'width' => '',
	'value' => ''
);

$liste['item'][] = array(
	'field' => 'direction',
	'datatype' => 'VARCHAR',
	'formtype' => 'SELECT',
	'op' => '=',
	'prefix' => '',
	'suffix' => '',
	'width' => '',
	'value' => array('in' => $wb['direction_in_txt'], 'out' => $wb['direction_out_txt'], 'reject' => $wb['direction_reject_txt'])
);

$liste['item'][] = array(
	'field' => 'sender',
	'datatype' => 'VARCHAR',
	'formtype' => 'TEXT',
	'op' => 'like',
	'prefix' => '%',
	'suffix' => '%',
	'width' => '',
	'value' => ''
);

$liste['item'][] = array(
	'field' => 'recipient',
	'datatype' => 'VARCHAR',
	'formtype' => 'TEXT',
	'op' => 'like',
	'prefix' => '%',
	'suffix' => '%',
	'width' => '',
	'value' => ''
);

$liste['item'][] = array(
	'field' => 'status',
	'datatype' => 'VARCHAR',
	'formtype' => 'SELECT',
	'op' => '=',
	'prefix' => '',
	'suffix' => '',
	'width' => '',
	'value' => array('sent' => $wb['status_sent_txt'], 'deferred' => $wb['status_deferred_txt'], 'bounced' => $wb['status_bounced_txt'], 'rejected' => $wb['status_rejected_txt'])
);

