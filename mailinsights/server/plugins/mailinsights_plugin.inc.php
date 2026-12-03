<?php

class mailinsights_plugin {

	var $plugin_name = 'mailinsights_plugin';
	var $class_name = 'mailinsights_plugin';

	function onInstall() {
		return false;
	}

	function onLoad() {
		global $app;

		$app->load('mailinsights');
		$app->plugins->registerEvent('mailinsights_config_insert', $this->plugin_name, 'config_changed');
		$app->plugins->registerEvent('mailinsights_config_update', $this->plugin_name, 'config_changed');
		$app->plugins->registerEvent('mailinsights_config_delete', $this->plugin_name, 'config_deleted');
		$app->plugins->registerEvent('mail_user_delete', $this->plugin_name, 'mailbox_deleted');
	}

	function config_changed($event_name, $data) {
		$this->apply_ratelimit((int)$data['new']['ratelimit_per_hour']);
	}

	function config_deleted($event_name, $data) {
		$this->apply_ratelimit(0);
	}

	function mailbox_deleted($event_name, $data) {
		global $app;

		$id = (int)$data['old']['mailuser_id'];
		foreach(array('mailinsights_stats', 'mailinsights_login', 'mailinsights_quota', 'mailinsights_alert') as $table) {
			$app->dbmaster->query('DELETE FROM ?? WHERE mailuser_id = ?', $table, $id);
		}
		$app->dbmaster->query('UPDATE mailinsights_message SET mailuser_id = 0, sys_userid = 0, sys_groupid = 0 WHERE mailuser_id = ?', $id);
	}

	private function apply_ratelimit($per_hour) {
		global $app;

		$file = mailinsights::RATELIMIT_FILE;
		if(!is_dir(dirname($file))) {
			if($per_hour > 0) $app->log('Mail Insights: rspamd is not installed, send limit not applied', LOGLEVEL_ERROR);
			return;
		}

		$old = is_file($file) ? file_get_contents($file) : null;
		if($old !== null && strpos($old, mailinsights::RATELIMIT_MARKER) !== 0) {
			$app->log('Mail Insights: ' . $file . ' exists and is not managed by Mail Insights, send limit not applied', LOGLEVEL_ERROR);
			return;
		}
		$new = $per_hour > 0 ? mailinsights::ratelimit_config($per_hour) : null;
		if($new === $old) return;

		if($new === null) {
			unlink($file);
		} else {
			file_put_contents($file, $new);
		}
		exec('rspamadm configtest 2>&1', $output, $rc);
		if($rc != 0) {
			if($old === null) {
				@unlink($file);
			} else {
				file_put_contents($file, $old);
			}
			$app->log('Mail Insights: rspamd config test failed, send limit change reverted: ' . implode(' ', $output), LOGLEVEL_ERROR);
			return;
		}
		$app->system->exec_safe('systemctl reload rspamd');
		$app->log('Mail Insights: send limit set to ' . $per_hour . ' messages per hour', LOGLEVEL_DEBUG);
	}
}
