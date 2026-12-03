<?php
$list_def_file = 'list/mailinsights_config.list.php';
$tform_def_file = 'form/mailinsights_config.tform.php';

require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

$app->auth->check_module_permissions('mail');
if(!$app->auth->is_admin()) die('Allowed for administrators only.');

$app->uses('tform_actions');
$app->tform_actions->onDelete();
