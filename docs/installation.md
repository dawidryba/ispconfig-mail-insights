# Installation and update

## Marketplace

Install **Mail Insights** in **System → Extensions** on every mail server. The installer creates the tables
`mailinsights_config`, `mailinsights_message`, `mailinsights_stats`, `mailinsights_login`, `mailinsights_quota`,
`mailinsights_alert` and the state directory `/var/lib/ispconfig-mailinsights`.

## From git

Run as root on each mail server:

```sh
git clone https://github.com/dawidryba/ispconfig-mail-insights.git /root/ispconfig-mail-insights
php /root/ispconfig-mail-insights/bin/install-local.php
```

Running it again updates the extension; it is safe to repeat. Installing changes nothing in Postfix, Dovecot or rspamd.

## Ansible

```yaml
- name: Mail Insights for ISPConfig
  hosts: ispconfig
  tasks:
    - ansible.builtin.copy: {src: ispconfig-mail-insights/, dest: /root/ispconfig-mail-insights/}
      register: src
    - ansible.builtin.command: php /root/ispconfig-mail-insights/bin/install-local.php
      when: src is changed
```

## After installation

- The first cron run only records where the logs end; data appears 5–10 minutes later. Older log lines are not
  imported.
- Without an entry in **Email → Mail Insights → Settings** a server uses the defaults: no send limit, alerts at 300
  sent messages or 100 failed logins per mailbox and hour, no email, no automatic block.

## Uninstall

Uninstall in **System → Extensions**. It removes the rspamd send limit file (only if it was written by Mail Insights),
reloads rspamd, drops the tables and deletes the state directory. White/blacklist entries and SMTP blocks made through
Mail Insights stay, because they are ordinary ISPConfig records.
