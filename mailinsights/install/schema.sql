CREATE TABLE IF NOT EXISTS `mailinsights_config` (
  `config_id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `sys_userid` int(11) unsigned NOT NULL DEFAULT 0,
  `sys_groupid` int(11) unsigned NOT NULL DEFAULT 0,
  `sys_perm_user` varchar(5) NOT NULL DEFAULT '',
  `sys_perm_group` varchar(5) NOT NULL DEFAULT '',
  `sys_perm_other` varchar(5) NOT NULL DEFAULT '',
  `server_id` int(11) unsigned NOT NULL DEFAULT 0,
  `ratelimit_per_hour` int(11) unsigned NOT NULL DEFAULT 0,
  `alert_sent_per_hour` int(11) unsigned NOT NULL DEFAULT 300,
  `alert_failed_per_hour` int(11) unsigned NOT NULL DEFAULT 100,
  `auto_disable_smtp` enum('n','y') NOT NULL DEFAULT 'n',
  `notify_email` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`config_id`),
  UNIQUE KEY `server_id` (`server_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `mailinsights_message` (
  `message_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sys_userid` int(11) unsigned NOT NULL DEFAULT 0,
  `sys_groupid` int(11) unsigned NOT NULL DEFAULT 0,
  `sys_perm_user` varchar(5) NOT NULL DEFAULT 'r',
  `sys_perm_group` varchar(5) NOT NULL DEFAULT 'r',
  `sys_perm_other` varchar(5) NOT NULL DEFAULT '',
  `server_id` int(11) unsigned NOT NULL DEFAULT 0,
  `mailuser_id` int(11) unsigned NOT NULL DEFAULT 0,
  `tstamp` int(11) unsigned NOT NULL DEFAULT 0,
  `qid` varchar(32) NOT NULL DEFAULT '',
  `direction` varchar(8) NOT NULL DEFAULT '',
  `sender` varchar(255) NOT NULL DEFAULT '',
  `recipient` varchar(255) NOT NULL DEFAULT '',
  `size` int(11) unsigned NOT NULL DEFAULT 0,
  `status` varchar(16) NOT NULL DEFAULT '',
  `relay` varchar(255) NOT NULL DEFAULT '',
  `reason` varchar(255) NOT NULL DEFAULT '',
  `client_ip` varchar(45) NOT NULL DEFAULT '',
  `sasl_user` varchar(255) NOT NULL DEFAULT '',
  `spam_action` varchar(32) NOT NULL DEFAULT '',
  `spam_score` decimal(7,2) DEFAULT NULL,
  `spam_symbols` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`message_id`),
  UNIQUE KEY `server_qid_recipient` (`server_id`, `qid`, `recipient`(191)),
  KEY `tstamp` (`tstamp`),
  KEY `mailuser_tstamp` (`mailuser_id`, `tstamp`),
  KEY `sender` (`sender`(191)),
  KEY `recipient` (`recipient`(191))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `mailinsights_stats` (
  `mailuser_id` int(11) unsigned NOT NULL,
  `hour` int(11) unsigned NOT NULL,
  `server_id` int(11) unsigned NOT NULL DEFAULT 0,
  `sent` int(11) unsigned NOT NULL DEFAULT 0,
  `sent_bytes` bigint(20) unsigned NOT NULL DEFAULT 0,
  `received` int(11) unsigned NOT NULL DEFAULT 0,
  `received_bytes` bigint(20) unsigned NOT NULL DEFAULT 0,
  `rejected` int(11) unsigned NOT NULL DEFAULT 0,
  `spam` int(11) unsigned NOT NULL DEFAULT 0,
  `bounced` int(11) unsigned NOT NULL DEFAULT 0,
  `ratelimited` int(11) unsigned NOT NULL DEFAULT 0,
  `auth_ok` int(11) unsigned NOT NULL DEFAULT 0,
  `auth_failed` int(11) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`mailuser_id`, `hour`),
  KEY `hour` (`hour`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `mailinsights_login` (
  `mailuser_id` int(11) unsigned NOT NULL,
  `hour` int(11) unsigned NOT NULL,
  `ip` varchar(45) NOT NULL,
  `service` varchar(16) NOT NULL,
  `ok` int(11) unsigned NOT NULL DEFAULT 0,
  `failed` int(11) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`mailuser_id`, `hour`, `ip`, `service`),
  KEY `hour` (`hour`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `mailinsights_quota` (
  `mailuser_id` int(11) unsigned NOT NULL,
  `day` date NOT NULL,
  `used` bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`mailuser_id`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `mailinsights_alert` (
  `alert_id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `sys_userid` int(11) unsigned NOT NULL DEFAULT 0,
  `sys_groupid` int(11) unsigned NOT NULL DEFAULT 0,
  `sys_perm_user` varchar(5) NOT NULL DEFAULT 'r',
  `sys_perm_group` varchar(5) NOT NULL DEFAULT 'r',
  `sys_perm_other` varchar(5) NOT NULL DEFAULT '',
  `server_id` int(11) unsigned NOT NULL DEFAULT 0,
  `mailuser_id` int(11) unsigned NOT NULL DEFAULT 0,
  `email` varchar(255) NOT NULL DEFAULT '',
  `hour` int(11) unsigned NOT NULL DEFAULT 0,
  `type` varchar(16) NOT NULL DEFAULT '',
  `value` int(11) unsigned NOT NULL DEFAULT 0,
  `threshold` int(11) unsigned NOT NULL DEFAULT 0,
  `action` varchar(16) NOT NULL DEFAULT '',
  PRIMARY KEY (`alert_id`),
  UNIQUE KEY `mailuser_type_hour` (`mailuser_id`, `type`, `hour`),
  KEY `hour` (`hour`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
