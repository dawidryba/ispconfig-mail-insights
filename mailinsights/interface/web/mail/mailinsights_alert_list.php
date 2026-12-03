<?php
require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

$list_def_file = 'list/mailinsights_alert.list.php';

$app->auth->check_module_permissions('mail');

$app->uses('listform_actions');
$app->listform_actions->SQLOrderBy = 'ORDER BY mailinsights_alert.hour DESC, mailinsights_alert.alert_id DESC';
$app->listform_actions->onLoad();
