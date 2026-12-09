# Mail Insights for ISPConfig

Per-mailbox mail statistics, message tracking, compromised-account protection, spam self-service and a deliverability
check for ISPConfig mail servers running Postfix, Dovecot and rspamd.

Everything lives in the ISPConfig panel under **Email → Mail Insights**:

- **Mailbox statistics** – for each mailbox: messages and bytes sent and received, spam moved to Junk, messages
  rejected on receipt, bounces, send-limit hits, successful and failed logins with IP addresses, last successful login
  and storage history. Charts for 24 hours, 7 days and 30 days.
- **Message search** – "where did my email go?": delivery status of every message from the last 30 days with the
  remote server's answer, the rspamd verdict and its top symbols. Customers can accept or reject a sender with one
  click (ISPConfig's own spam filter white/blacklist). Subjects and content are never stored.
- **Alerts** – a mailbox that sends unusually many messages, hits the send limit or gets many failed logins raises an
  alert, optionally with an email to the administrator and an automatic SMTP block.
- **Domain check** – MX, SPF (including includes), DKIM key published vs. ISPConfig, DMARC policy, reverse DNS/HELO and
  four DNS blacklists for every mail domain, with advice on what to fix.
- **Settings** (administrators) – per-server send limit (rspamd `ratelimit`), alert thresholds, automatic SMTP block,
  notification address.

It also brings back ISPConfig's own **Statistics → Mailbox traffic**, which stays empty on servers that use rspamd
instead of amavis (ISPConfig only parses amavis log lines).

## How it fits into ISPConfig

- Packaged as an ISPConfig 3.3 extension; pages use ISPConfig's listform/tform, permissions (`{AUTHSQL}`), CSRF tokens
  and language files (English, Polish, German).
- Settings are replicated to the mail server through the datalog; the server plugin writes the rspamd configuration.
- Sender white/blacklist entries and SMTP blocks are written through the datalog into ISPConfig's own tables
  (`spamfilter_wblist`, `mail_user.disablesmtp`), so they show up and can be undone in the usual ISPConfig forms.
- A server cron job (every 5 minutes) reads only new lines of `/var/log/mail.log` and `/var/log/rspamd/rspamd.log`.
  Data goes to the master database, so multi-server setups work.

## Requirements

- ISPConfig 3.3 or newer, Postfix and Dovecot 2.3 or 2.4 logging to `/var/log/mail.log` through rsyslog. The ISPConfig
  autoinstaller and Ubuntu install rsyslog; on a manually installed Debian 12/13 run `apt install rsyslog` (without it
  the job logs an error once and collects nothing).
- rspamd for spam verdicts and the send limit (ISPConfig's default since 3.2). Without rspamd, statistics, message
  search, logins and the domain check still work.

## Installation

From the ISPConfig marketplace (**System → Extensions**) or from git on each mail server:

```sh
git clone https://github.com/dawidryba/ispconfig-mail-insights.git /root/ispconfig-mail-insights
php /root/ispconfig-mail-insights/bin/install-local.php
```

Details: [docs/installation.md](docs/installation.md).

## Documentation

- [Installation and update](docs/installation.md)
- [Usage](docs/usage.md)
- [Architecture](docs/architecture.md)
- [Security and privacy](docs/security.md)
- [Troubleshooting](docs/troubleshooting.md)
- [Development and packaging](docs/development.md)

## License

BSD 3-Clause, see [LICENSE](LICENSE).
