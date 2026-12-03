# Security and privacy

- **No content, no subjects.** Only envelope data is stored: sender, recipient, size, status, remote answer, client IP,
  authenticated user, rspamd score and symbols. Data is deleted after 30 days (messages, logins) or 90 days (counters).
  Mention it in your privacy policy as delivery logs.
- **Permissions.** Every page checks the `mail` module and loads records with ISPConfig's `getAuthSQL`; settings pages
  are administrator-only. Whitelist/blacklist changes need update permission on the mailbox, a CSRF token and respect
  the customer's `limit_spamfilter_wblist`.
- **Output.** Values from logs (remote answers, relays, symbols) are HTML-escaped; chart data is JSON-encoded with
  `JSON_HEX_*` flags.
- **rspamd.** The plugin only touches `ratelimit.conf` when it owns it (marker line) and reverts on a failed
  configuration test.
- **Automatic SMTP block** goes through the datalog like a manual change and is shown in the mailbox form.
- **State.** `/var/lib/ispconfig-mailinsights` is `0700 root`.
