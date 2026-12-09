<?php

class cronjob_mailinsights extends cronjob {

	protected $_schedule = '*/5 * * * *';
	protected $_run_at_new = true;

	private $retention = array('mailinsights_message' => 2592000, 'mailinsights_login' => 2592000, 'mailinsights_stats' => 7776000, 'mailinsights_alert' => 7776000);
	private $quota_retention_days = 400;
	private $stat_fields = array('sent', 'sent_bytes', 'received', 'received_bytes', 'rejected', 'spam', 'bounced', 'ratelimited');

	public function onRunJob() {
		global $app, $conf;

		$server_id = intval($conf['server_id']);
		$server = $app->db->queryOneRecord('SELECT mail_server FROM server WHERE server_id = ?', $server_id);
		if(!$server || !$server['mail_server']) {
			parent::onRunJob();
			return;
		}

		$app->load('mailinsights');
		$state = @json_decode(@file_get_contents(mailinsights::STATE_FILE), true);
		if(!is_array($state)) $state = array();
		$offsets = isset($state['offsets']) ? $state['offsets'] : array();

		if(!is_file(mailinsights::MAIL_LOG) && empty($state['missing_log'])) {
			$app->log('Mail Insights: ' . mailinsights::MAIL_LOG . ' does not exist, install rsyslog', LOGLEVEL_ERROR);
		}
		$collector = new mailinsights(isset($state['queue']) ? $state['queue'] : array());
		foreach(explode("\n", mailinsights::read_new($offsets, 'rspamd', mailinsights::RSPAMD_LOG)) as $line) {
			$collector->feed_rspamd($line);
		}
		foreach(explode("\n", mailinsights::read_new($offsets, 'mail', mailinsights::MAIL_LOG)) as $line) {
			$collector->feed_mail($line);
		}
		$collector->prune(time());

		$mailboxes = $this->mailboxes($server_id);
		$this->store_messages($collector->messages, $mailboxes, $server_id);
		$this->store_stats($collector, $mailboxes, $server_id);
		$this->store_quota($server_id, $mailboxes);
		$this->check_alerts($server_id, $mailboxes);

		foreach($this->retention as $table => $seconds) {
			$column = $table == 'mailinsights_message' ? 'tstamp' : 'hour';
			$app->dbmaster->query('DELETE FROM ?? WHERE ?? < ?', $table, $column, time() - $seconds);
		}
		$app->dbmaster->query('DELETE FROM mailinsights_quota WHERE day < CURDATE() - INTERVAL ? DAY', $this->quota_retention_days);

		if(!is_dir(dirname(mailinsights::STATE_FILE))) mkdir(dirname(mailinsights::STATE_FILE), 0700, true);
		file_put_contents(mailinsights::STATE_FILE, json_encode(array('offsets' => $offsets, 'queue' => $collector->queue, 'missing_log' => !is_file(mailinsights::MAIL_LOG))));

		parent::onRunJob();
	}

	/**
	 * @return array lowercased email and login => mail_user row (mailuser_id, email, sys_userid, sys_groupid, disablesmtp) for mailboxes on this server
	 */
	private function mailboxes($server_id) {
		global $app;

		$map = array();
		$rows = $app->db->queryAllRecords('SELECT mailuser_id, email, login, sys_userid, sys_groupid, disablesmtp FROM mail_user WHERE server_id = ?', $server_id);
		foreach(is_array($rows) ? $rows : array() as $row) {
			$map[strtolower($row['email'])] = $row;
			if($row['login'] !== '') $map[strtolower($row['login'])] = $row;
		}

		return $map;
	}

	private function store_messages($messages, $mailboxes, $server_id) {
		global $app;

		foreach($messages as $m) {
			$owner = null;
			foreach(array($m['recipient'], $m['sasl_user']) as $address) {
				if($owner === null && $address !== '' && isset($mailboxes[$address])) $owner = $mailboxes[$address];
			}
			$app->dbmaster->query(
				'INSERT INTO mailinsights_message (sys_userid, sys_groupid, server_id, mailuser_id, tstamp, qid, direction, sender, recipient, size, status, relay, reason, client_ip, sasl_user, spam_action, spam_score, spam_symbols)'
				. ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
				. ' ON DUPLICATE KEY UPDATE tstamp = VALUES(tstamp), status = VALUES(status), relay = VALUES(relay), reason = VALUES(reason)',
				$owner ? (int)$owner['sys_userid'] : 0,
				$owner ? (int)$owner['sys_groupid'] : 0,
				$server_id,
				$owner ? (int)$owner['mailuser_id'] : 0,
				$m['tstamp'], $m['qid'], $m['direction'], $m['sender'], $m['recipient'], $m['size'], $m['status'],
				$m['relay'], $m['reason'], $m['client_ip'], $m['sasl_user'], $m['spam_action'], $m['spam_score'], $m['spam_symbols']
			);
		}
	}

	private function store_stats($collector, $mailboxes, $server_id) {
		global $app;

		$rows = array();
		foreach($collector->stats as $key => $values) {
			list($address, $hour) = explode(' ', $key);
			if(!isset($mailboxes[$address])) continue;
			$id = $mailboxes[$address]['mailuser_id'];
			foreach($values as $field => $value) {
				$rows[$id][$hour][$field] = (isset($rows[$id][$hour][$field]) ? $rows[$id][$hour][$field] : 0) + $value;
			}
		}

		foreach($collector->logins as $key => $values) {
			list($address, $hour, $ip, $service) = explode(' ', $key);
			if(!isset($mailboxes[$address])) continue;
			$id = $mailboxes[$address]['mailuser_id'];
			$app->dbmaster->query(
				'INSERT INTO mailinsights_login (mailuser_id, hour, ip, service, ok, failed) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE ok = ok + VALUES(ok), failed = failed + VALUES(failed)',
				$id, (int)$hour, $ip, $service, $values['ok'], $values['failed']
			);
			$rows[$id][$hour]['auth_ok'] = (isset($rows[$id][$hour]['auth_ok']) ? $rows[$id][$hour]['auth_ok'] : 0) + $values['ok'];
			$rows[$id][$hour]['auth_failed'] = (isset($rows[$id][$hour]['auth_failed']) ? $rows[$id][$hour]['auth_failed'] : 0) + $values['failed'];
		}

		$fields = array_merge($this->stat_fields, array('auth_ok', 'auth_failed'));
		$update = array();
		foreach($fields as $field) $update[] = $field . ' = ' . $field . ' + VALUES(' . $field . ')';
		$sql = 'INSERT INTO mailinsights_stats (mailuser_id, hour, server_id, ' . implode(', ', $fields) . ') VALUES (?, ?, ?' . str_repeat(', ?', count($fields)) . ') ON DUPLICATE KEY UPDATE ' . implode(', ', $update);

		foreach($rows as $id => $hours) {
			foreach($hours as $hour => $values) {
				$params = array($sql, $id, (int)$hour, $server_id);
				foreach($fields as $field) $params[] = isset($values[$field]) ? $values[$field] : 0;
				call_user_func_array(array($app->dbmaster, 'query'), $params);

				$bytes = (isset($values['sent_bytes']) ? $values['sent_bytes'] : 0) + (isset($values['received_bytes']) ? $values['received_bytes'] : 0);
				if($bytes > 0) $this->add_traffic($id, date('Y-m', (int)$hour), $bytes);
			}
		}
	}

	private function add_traffic($mailuser_id, $month, $bytes) {
		global $app;

		$row = $app->dbmaster->queryOneRecord('SELECT traffic_id FROM mail_traffic WHERE mailuser_id = ? AND month = ?', $mailuser_id, $month);
		if($row) {
			$app->dbmaster->query('UPDATE mail_traffic SET traffic = traffic + ? WHERE traffic_id = ?', $bytes, $row['traffic_id']);
		} else {
			$app->dbmaster->query('INSERT INTO mail_traffic (mailuser_id, month, traffic) VALUES (?, ?, ?)', $mailuser_id, $month, $bytes);
		}
	}

	private function store_quota($server_id, $mailboxes) {
		global $app;

		$monitor = $app->dbmaster->queryOneRecord("SELECT data FROM monitor_data WHERE server_id = ? AND type = 'email_quota' ORDER BY created DESC LIMIT 1", $server_id);
		$data = $monitor ? @unserialize($monitor['data']) : false;
		if(!is_array($data)) return;
		foreach($data as $email => $usage) {
			$email = strtolower($email);
			if(!isset($mailboxes[$email]) || !isset($usage['used'])) continue;
			$app->dbmaster->query('REPLACE INTO mailinsights_quota (mailuser_id, day, used) VALUES (?, CURDATE(), ?)', $mailboxes[$email]['mailuser_id'], (int)$usage['used']);
		}
	}

	private function check_alerts($server_id, $mailboxes) {
		global $app;

		$config = $app->dbmaster->queryOneRecord('SELECT * FROM mailinsights_config WHERE server_id = ?', $server_id);
		if(!$config) $config = array('ratelimit_per_hour' => 0, 'alert_sent_per_hour' => 300, 'alert_failed_per_hour' => 100, 'auto_disable_smtp' => 'n', 'notify_email' => '');

		$by_id = array();
		foreach($mailboxes as $mailbox) $by_id[$mailbox['mailuser_id']] = $mailbox;

		$rows = $app->dbmaster->queryAllRecords('SELECT mailuser_id, hour, sent, ratelimited, auth_failed FROM mailinsights_stats WHERE server_id = ? AND hour >= ?', $server_id, mailinsights::hour(time()) - 3600);
		foreach(is_array($rows) ? $rows : array() as $row) {
			if(!isset($by_id[$row['mailuser_id']])) continue;
			$checks = array(
				'sent' => array($row['sent'], $config['alert_sent_per_hour']),
				'ratelimited' => array($row['ratelimited'], $config['ratelimit_per_hour'] > 0 ? 1 : 0),
				'auth_failed' => array($row['auth_failed'], $config['alert_failed_per_hour']),
			);
			foreach($checks as $type => $check) {
				list($value, $threshold) = $check;
				if($threshold > 0 && $value >= $threshold) $this->raise($by_id[$row['mailuser_id']], $server_id, $row['hour'], $type, $value, $threshold, $config);
			}
		}
	}

	private function raise($mailbox, $server_id, $hour, $type, $value, $threshold, $config) {
		global $app, $conf;

		$app->dbmaster->query(
			'INSERT IGNORE INTO mailinsights_alert (sys_userid, sys_groupid, server_id, mailuser_id, email, hour, type, value, threshold) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
			$mailbox['sys_userid'], $mailbox['sys_groupid'], $server_id, $mailbox['mailuser_id'], $mailbox['email'], $hour, $type, $value, $threshold
		);
		if($app->dbmaster->affectedRows() < 1) return;

		$action = '';
		if($type != 'auth_failed' && $config['auto_disable_smtp'] == 'y' && $mailbox['disablesmtp'] == 'n') {
			$app->dbmaster->datalogUpdate('mail_user', array('disablesmtp' => 'y'), 'mailuser_id', $mailbox['mailuser_id']);
			$app->dbmaster->query('UPDATE mailinsights_alert SET action = ? WHERE mailuser_id = ? AND type = ? AND hour = ?', 'smtp_disabled', $mailbox['mailuser_id'], $type, $hour);
			$action = 'smtp_disabled';
		}
		$app->log('Mail Insights: ' . $type . ' alert for ' . $mailbox['email'] . ' (' . $value . ' >= ' . $threshold . ')' . ($action ? ', SMTP disabled' : ''), LOGLEVEL_WARN);

		if($config['notify_email'] !== '') {
			$text = 'Mailbox: ' . $mailbox['email'] . "\n"
				. 'Alert: ' . $type . "\n"
				. 'Hour: ' . date('Y-m-d H:00', $hour) . "\n"
				. 'Value: ' . $value . ' (threshold ' . $threshold . ")\n"
				. ($action ? "Action: SMTP sending disabled for this mailbox. Re-enable it in Email > Mailbox > Options after checking the account.\n" : '');
			$app->functions->mail($config['notify_email'], '[Mail Insights] ' . $type . ': ' . $mailbox['email'] . ' on ' . gethostname(), $text, $config['notify_email']);
		}
	}
}
