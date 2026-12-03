<?php

$form['title'] = 'Mail Insights settings';
$form['description'] = '';
$form['name'] = 'mailinsights_config';
$form['action'] = 'mailinsights_config_edit.php';
$form['db_table'] = 'mailinsights_config';
$form['db_table_idx'] = 'config_id';
$form['db_history'] = 'yes';
$form['tab_default'] = 'config';
$form['list_default'] = 'mailinsights_config_list.php';
$form['auth'] = 'yes';

$form['auth_preset']['userid'] = 0;
$form['auth_preset']['groupid'] = 0;
$form['auth_preset']['perm_user'] = 'riud';
$form['auth_preset']['perm_group'] = 'riud';
$form['auth_preset']['perm_other'] = '';

$form['tabs']['config'] = array(
	'title' => 'Settings',
	'width' => 100,
	'template' => 'templates/mailinsights_config_edit.htm',
	'fields' => array(
		'server_id' => array(
			'datatype' => 'INTEGER',
			'formtype' => 'SELECT',
			'default' => '',
			'datasource' => array(
				'type' => 'SQL',
				'querystring' => 'SELECT server_id, server_name FROM server WHERE mail_server = 1 AND mirror_server_id = 0 AND {AUTHSQL} ORDER BY server_name',
				'keyfield' => 'server_id',
				'valuefield' => 'server_name'
			),
			'validators' => array(
				0 => array('type' => 'UNIQUE', 'errmsg' => 'server_id_error_unique'),
			),
			'value' => ''
		),
		'ratelimit_per_hour' => array(
			'datatype' => 'INTEGER',
			'formtype' => 'TEXT',
			'default' => '0',
			'validators' => array(
				0 => array('type' => 'RANGE', 'range' => '0:100000', 'errmsg' => 'number_error_range'),
			),
			'value' => '',
			'width' => '10',
			'maxlength' => '6'
		),
		'alert_sent_per_hour' => array(
			'datatype' => 'INTEGER',
			'formtype' => 'TEXT',
			'default' => '300',
			'validators' => array(
				0 => array('type' => 'RANGE', 'range' => '0:100000', 'errmsg' => 'number_error_range'),
			),
			'value' => '',
			'width' => '10',
			'maxlength' => '6'
		),
		'alert_failed_per_hour' => array(
			'datatype' => 'INTEGER',
			'formtype' => 'TEXT',
			'default' => '100',
			'validators' => array(
				0 => array('type' => 'RANGE', 'range' => '0:100000', 'errmsg' => 'number_error_range'),
			),
			'value' => '',
			'width' => '10',
			'maxlength' => '6'
		),
		'auto_disable_smtp' => array(
			'datatype' => 'VARCHAR',
			'formtype' => 'CHECKBOX',
			'default' => 'n',
			'value' => array(0 => 'n', 1 => 'y')
		),
		'notify_email' => array(
			'datatype' => 'VARCHAR',
			'formtype' => 'TEXT',
			'default' => '',
			'validators' => array(
				0 => array('type' => 'ISEMAIL', 'allowempty' => 'y', 'errmsg' => 'notify_email_error_isemail'),
			),
			'filters' => array(
				0 => array('event' => 'SAVE', 'type' => 'STRIPTAGS'),
				1 => array('event' => 'SAVE', 'type' => 'STRIPNL'),
				2 => array('event' => 'SAVE', 'type' => 'TRIM'),
			),
			'value' => '',
			'width' => '30',
			'maxlength' => '255'
		),
	)
);
