<?php
require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

$app->auth->check_module_permissions('mail');

$app->uses('tpl,tform,getconf,mailinsights_dns');
$app->tpl->newTemplate('form.tpl.htm');
$app->tpl->setInclude('content_tpl', 'templates/mailinsights_domain.htm');

$lng_file = 'lib/lang/' . $app->functions->check_language($_SESSION['s']['language']) . '_mailinsights_domain.lng';
include file_exists($lng_file) ? $lng_file : 'lib/lang/en_mailinsights_domain.lng';

$id = $app->functions->intval(isset($_REQUEST['id']) ? $_REQUEST['id'] : 0);
$domain = $app->db->queryOneRecord('SELECT domain_id, server_id, domain, dkim, dkim_selector, dkim_public FROM mail_domain WHERE domain_id = ? AND ' . $app->tform->getAuthSQL('r', 'mail_domain'), $id);
if(!$domain) $app->error($wb['no_permission_txt']);

$server_config = $app->getconf->get_server_config($domain['server_id'], 'server');
$hostname = $server_config['hostname'];
$addresses = mailinsights_dns::resolve($hostname, 'A');

$results = array();
if(empty($addresses)) {
	$app->tpl->setVar('error', $app->functions->htmlentities(sprintf($wb['no_server_ip_txt'], $hostname)));
} else {
	$states = array('ok' => 'success', 'warning' => 'warning', 'error' => 'danger');
	foreach(mailinsights_dns::check($domain['domain'], $hostname, $addresses[0], $domain['dkim'] == 'y', $domain['dkim_selector'], $domain['dkim_public']) as $result) {
		$advice = $result['check'] . '_' . $result['state'] . '_txt';
		$results[] = array(
			'check' => $wb[$result['check'] . '_txt'],
			'state' => $wb['state_' . $result['state'] . '_txt'],
			'row_class' => $states[$result['state']],
			'detail' => $app->functions->htmlentities($result['detail']),
			'advice' => isset($wb[$advice]) ? $app->functions->htmlentities(sprintf($wb[$advice], $addresses[0], $hostname)) : '',
		);
	}
}

$app->tpl->setVar(array(
	'id' => $id,
	'domain' => $app->functions->htmlentities($domain['domain']),
	'hostname' => $app->functions->htmlentities($hostname),
	'server_ip' => $app->functions->htmlentities(empty($addresses) ? '-' : $addresses[0]),
));
$app->tpl->setLoop('results', $results);
$app->tpl->setVar($wb);
$app->tpl_defaults();
$app->tpl->pparse();
