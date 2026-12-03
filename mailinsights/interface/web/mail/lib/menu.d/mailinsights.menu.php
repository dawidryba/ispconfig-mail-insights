<?php

$mailinsights_titles = array(
	'en' => array('Mail Insights', 'Mailbox statistics', 'Message search', 'Alerts', 'Domain check', 'Settings'),
	'pl' => array('Mail Insights', 'Statystyki skrzynek', 'Wyszukiwarka wiadomości', 'Alarmy', 'Kontrola domen', 'Ustawienia'),
	'de' => array('Mail Insights', 'Postfachstatistik', 'Nachrichtensuche', 'Warnungen', 'Domainprüfung', 'Einstellungen'),
);
$mailinsights_lng = isset($_SESSION['s']['language']) && isset($mailinsights_titles[$_SESSION['s']['language']]) ? $_SESSION['s']['language'] : 'en';
$mailinsights_t = $mailinsights_titles[$mailinsights_lng];

$mailinsights_items = array(
	array('title' => $mailinsights_t[1], 'target' => 'content', 'link' => 'mail/mailinsights_mailbox_list.php', 'html_id' => 'mailinsights_mailbox_list'),
	array('title' => $mailinsights_t[2], 'target' => 'content', 'link' => 'mail/mailinsights_message_list.php', 'html_id' => 'mailinsights_message_list'),
	array('title' => $mailinsights_t[3], 'target' => 'content', 'link' => 'mail/mailinsights_alert_list.php', 'html_id' => 'mailinsights_alert_list'),
	array('title' => $mailinsights_t[4], 'target' => 'content', 'link' => 'mail/mailinsights_domain_list.php', 'html_id' => 'mailinsights_domain_list'),
);
if($_SESSION['s']['user']['typ'] == 'admin') {
	$mailinsights_items[] = array('title' => $mailinsights_t[5], 'target' => 'content', 'link' => 'mail/mailinsights_config_list.php', 'html_id' => 'mailinsights_config_list');
}

$module['nav'][] = array('title' => $mailinsights_t[0], 'open' => 1, 'items' => $mailinsights_items);

unset($mailinsights_titles, $mailinsights_lng, $mailinsights_t, $mailinsights_items);
