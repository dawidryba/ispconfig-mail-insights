<?php
require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

$list_def_file = 'list/mailinsights_config.list.php';

$app->auth->check_module_permissions('mail');
if(!$app->auth->is_admin()) die('Allowed for administrators only.');

$app->uses('listform_actions');
$app->listform_actions->SQLOrderBy = 'ORDER BY mailinsights_config.server_id';
$app->listform_actions->onLoad();
