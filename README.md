<div align="center">

<a href="https://www.kr-design.pl"><img src=".github/kr-design.png" alt="KR Design" width="88"></a>

# Mail Insights for ISPConfig

[![CI](https://github.com/dawidryba/ispconfig-mail-insights/actions/workflows/ci.yml/badge.svg)](https://github.com/dawidryba/ispconfig-mail-insights/actions/workflows/ci.yml)
[![License: BSD-3-Clause](https://img.shields.io/badge/license-BSD--3--Clause-blue)](LICENSE)
![ISPConfig](https://img.shields.io/badge/ISPConfig-3.3%2B-1e73be)
![PHP](https://img.shields.io/badge/PHP-7.4%20%E2%80%93%208.5-777bb4?logo=php&logoColor=white)
![Mail stack](https://img.shields.io/badge/Postfix%20%7C%20Dovecot%20%7C%20rspamd-mail-2e7d32)
<br>
![Debian](https://img.shields.io/badge/Debian-12%20%7C%2013-a81d33?logo=debian&logoColor=white)
![Ubuntu](https://img.shields.io/badge/Ubuntu-22.04%20%7C%2024.04%20%7C%2026.04-e95420?logo=ubuntu&logoColor=white)
![Languages](https://img.shields.io/badge/panel-EN%20%7C%20PL%20%7C%20DE-555)

</div>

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

---

<p align="center">
  <a href="https://www.kr-design.pl"><img src=".github/kr-design.png" alt="KR Design" width="40"></a><br>
  Made by <a href="https://www.kr-design.pl">KR Design</a><br>
  More ISPConfig extensions:
  <a href="https://github.com/dawidryba/ispconfig-redis">Redis</a> ·
  <a href="https://github.com/dawidryba/ispconfig-site-tools">Site Tools</a> ·
  <a href="https://github.com/dawidryba/ispconfig-wp-tools">WP Tools</a>
</p>
