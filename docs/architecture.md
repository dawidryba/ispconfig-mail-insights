# Architecture

```
mail server                                          panel
cron.d/600-mailinsights (*/5)                        Email → Mail Insights
  read new lines: rspamd.log, mail.log                 listform/tform pages, {AUTHSQL}
  → mailinsights (parser, no DB)                       mailinsights_wblist.php → spamfilter_wblist (datalog)
  → mailinsights_message / _stats / _login             mailinsights_config → datalog → plugin → rspamd
  → mail_traffic (ISPConfig traffic statistics)
  → mailinsights_quota (from monitor_data email_quota)
  → alerts → mail_user.disablesmtp (datalog), email
```

## Files

| Package path | Installed to |
| --- | --- |
| `server/lib/mailinsights.inc.php` | `server/lib/classes/` – log parser and helpers, no database access |
| `server/cron.d/600-mailinsights.inc.php` | `server/lib/classes/cron.d/` – collection, storage, alerts, retention |
| `server/plugins/mailinsights_plugin.inc.php` | `server/plugins-enabled/` – rspamd send limit, cleanup on mailbox delete |
| `interface/lib/classes/mailinsights_dns.inc.php` | `interface/lib/classes/` – DNS checks |
| `interface/web/mail/…` | pages, lists, form, templates, menu, languages |

## Parsing

The parser keeps a small queue (Postfix queue id → client IP, SASL user, sender, size, rspamd verdict) between runs
in `/var/lib/ispconfig-mailinsights/state.json` and forgets entries after 5 days. Lines used:

| Source | Line | Used for |
| --- | --- | --- |
| rspamd | `rspamd_task_write_log … qid: <…>, user: …, (default: F (action): [score/…] [symbols])` | verdict, send-limit hits |
| Postfix smtpd | `QID: client=host[ip], sasl_username=…` | client IP, authenticated sender |
| Postfix smtpd | `NOQUEUE: reject: RCPT from …; from=<…> to=<…>` | rejected on receipt |
| Postfix smtpd | `SASL LOGIN authentication failed … sasl_username=…` | failed SMTP logins |
| Postfix cleanup | `QID: milter-reject: …; from=<…> to=<…>` | rejected by rspamd |
| Postfix qmgr | `QID: from=<…>, size=…, nrcpt=…` | sender, size, sent count |
| Postfix lmtp/virtual/pipe/local | `QID: to=<…>, relay=…, status=…` | received, spam |
| Postfix smtp/error | `QID: to=<…>, relay=…, status=…` | delivered, deferred, bounced |
| Dovecot | `imap-login: Login: user=<…>, rip=…` (Dovecot 2.3) / `imap-login: Logged in: user=<…>, rip=…` (2.4) / `(auth failed, N attempts …)` | logins |

Both ISO 8601 (rsyslog default on Debian 12) and classic syslog timestamps are read. rspamd logs local time without a
zone; ISPConfig sets PHP to the system time zone, so both logs agree.

Log rotation is detected by inode change; lines written to the old file after the last run are skipped (at most 5
minutes once per rotation).

## Ownership

Rows in `mailinsights_message` and `mailinsights_alert` carry the `sys_groupid` of the local mailbox they belong to
(recipient for incoming, authenticated sender for outgoing), so ISPConfig's `{AUTHSQL}` filters them. Messages without
a local mailbox (forwarders, website mail) are visible to administrators only.

## Retention

| Table | Kept |
| --- | --- |
| `mailinsights_message`, `mailinsights_login` | 30 days |
| `mailinsights_stats`, `mailinsights_alert` | 90 days |
| `mailinsights_quota` | 400 days |

## Send limit

```
# Managed by ISPConfig Mail Insights
rates {
  mailinsights_user {
    selector = "user.lower";
    bucket { burst = N; rate = "N / 1h"; }
  }
}
```

Written to `/etc/rspamd/local.d/ratelimit.conf` only when that file is absent or starts with the marker line, checked
with `rspamadm configtest` (reverted on failure) and applied with `systemctl reload rspamd`.
