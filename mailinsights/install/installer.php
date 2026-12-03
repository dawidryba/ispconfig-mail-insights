<?php

class mailinsights_installer extends extension_installer_base {

	private $name = 'mailinsights';
	private $state_dir = '/var/lib/ispconfig-mailinsights';
	private $ratelimit_file = '/etc/rspamd/local.d/ratelimit.conf';
	private $ratelimit_marker = '# Managed by ISPConfig Mail Insights';

	public function install() {
		$this->setup();
		parent::install();
	}

	public function update() {
		$this->setup();
		parent::update();
	}

	public function uninstall() {
		if(is_file($this->ratelimit_file) && strpos(file_get_contents($this->ratelimit_file), $this->ratelimit_marker) === 0) {
			unlink($this->ratelimit_file);
			exec('systemctl reload rspamd 2>&1');
		}
		$db = $this->run_sql_file('drop.sql');
		if($db) $db->close();
		exec('rm -rf ' . escapeshellarg($this->state_dir));
		parent::uninstall();
	}

	public function enable() {
		global $app;

		$app->uses('extension_installer');
		$app->extension_installer->enable_files($this->name);
		parent::enable();
	}

	public function disable() {
		global $app;

		$app->uses('extension_installer');
		$app->extension_installer->disable_files($this->name);
		parent::disable();
	}

	private function setup() {
		if(!is_dir($this->state_dir)) mkdir($this->state_dir, 0700, true);
		$db = $this->run_sql_file('schema.sql');
		if($db) $db->close();
	}

	/**
	 * @return mysqli|null open connection to the ISPConfig database with DDL rights, null when it cannot connect
	 */
	private function run_sql_file($file) {
		global $app, $conf;

		$clientdb_host = 'localhost';
		$clientdb_user = 'root';
		$clientdb_password = '';
		if(is_file($this->ispconfig_dir . '/server/lib/mysql_clientdb.conf')) {
			include $this->ispconfig_dir . '/server/lib/mysql_clientdb.conf';
		}

		mysqli_report(MYSQLI_REPORT_OFF);
		$db = @new mysqli($clientdb_host, $clientdb_user, $clientdb_password, $conf['db_database']);
		if($db->connect_errno) {
			$app->log('Mail Insights extension: cannot connect to the database: ' . $db->connect_error, LOGLEVEL_WARN);
			return null;
		}

		if(!$db->multi_query(file_get_contents($this->extension_basedir . '/' . $this->name . '/install/' . $file))) {
			$app->log('Mail Insights extension: ' . $file . ' failed: ' . $db->error, LOGLEVEL_WARN);
		}
		while($db->more_results() && $db->next_result()) {
		}
		if($db->errno) {
			$app->log('Mail Insights extension: ' . $file . ' failed: ' . $db->error, LOGLEVEL_WARN);
		}

		return $db;
	}
}
