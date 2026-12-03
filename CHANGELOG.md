# Changelog

## 1.0.0 – 2026-12-03

- Per-mailbox statistics (sent, received, spam, rejected, bounced, send-limit hits, logins, storage) with 24 h, 7 d and
  30 d charts.
- Message search with delivery status, remote answer and rspamd verdict; accept/reject sender buttons.
- Alerts for sending spikes, send-limit hits and failed logins, with optional email and automatic SMTP block.
- Per-server send limit through rspamd `ratelimit`.
- Domain check: MX, SPF, DKIM, DMARC, reverse DNS and blacklists.
- Fills ISPConfig's `mail_traffic` again on rspamd servers.
- English, Polish and German translations.
