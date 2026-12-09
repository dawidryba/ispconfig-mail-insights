# Troubleshooting

**No data** – wait 10 minutes. `/var/log/mail.log` must exist (Debian 12+ does not install rsyslog by default:
`apt install rsyslog`). Check the job: `mysql dbispconfig -e "SELECT * FROM sys_cron WHERE name = 'cronjob_mailinsights'"`
and the state file `/var/lib/ispconfig-mailinsights/state.json` (offsets must grow). The server must be marked as mail
server in ISPConfig.

**Counts look low after installation** – only lines written after the first run are read.

**No spam verdicts** – rspamd must log task lines (`rspamd_task_write_log`) to `/var/log/rspamd/rspamd.log`, the
default on Debian.

**Send limit not applied** – look for `Mail Insights:` in **Monitor → System log**. An existing
`/etc/rspamd/local.d/ratelimit.conf` without the marker line is never overwritten; merge it by hand.

**Accept/reject sender fails with "no spam filter policy"** – create a policy user for the mailbox in
**Email → Spamfilter → Users**.

**Domain check shows the wrong IP** – the check uses the A record of the server hostname from
**System → Server config → Server → Hostname**. Behind NAT the hostname must resolve to the public address.

**Blacklist "result unknown"** – the server resolves through a public DNS resolver that Spamhaus refuses. Use a local
resolver (unbound, bind) on mail servers.
