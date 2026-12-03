<?php
$tform_def_file = 'form/mailinsights_config.tform.php';

require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

$app->auth->check_module_permissions('mail');
if(!$app->auth->is_admin()) die('Allowed for administrators only.');

$app->uses('tpl,tform,tform_actions');
$app->load('tform_actions');

$app->tform_actions = new tform_actions;
$app->tform_actions->onLoad();
