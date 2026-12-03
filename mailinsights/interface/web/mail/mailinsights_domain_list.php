<?php
require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

$list_def_file = 'list/mailinsights_domain.list.php';

$app->auth->check_module_permissions('mail');

$app->uses('listform_actions');
$app->listform_actions->SQLOrderBy = 'ORDER BY mail_domain.domain';
$app->listform_actions->onLoad();
