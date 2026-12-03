<?php
require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

$list_def_file = 'list/mailinsights_mailbox.list.php';

$app->auth->check_module_permissions('mail');

$app->uses('listform_actions');
$app->listform_actions->SQLOrderBy = 'ORDER BY mail_user.email';
$app->listform_actions->onLoad();
