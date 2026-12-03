# Usage

All pages are under **Email → Mail Insights**. Customers see their own mailboxes and domains, resellers those of their
customers, administrators everything.

## Mailbox statistics

Pick a mailbox. The page shows totals and charts for the last 24 hours, 7 days or 30 days:

| Value | Counted when |
| --- | --- |
| Sent | the mailbox authenticated over SMTP and Postfix queued the message (once per message, size included) |
| Received | Dovecot accepted a message for the mailbox |
| Spam | a received message got the rspamd action *add header* or *rewrite subject* (goes to Junk) |
| Rejected on receipt | Postfix or rspamd refused a message for the mailbox before accepting it |
| Bounced | a message sent by the mailbox was refused by the remote server |
| Send limit hits | rspamd refused a message because the mailbox reached the send limit |
| Logins | IMAP, POP3 and SMTP logins, successful and failed, per IP |

Storage history comes from ISPConfig's own quota monitor (one value per day, kept for 400 days).

The login table lists the last 7 days by IP and service. Rows with only failed logins are highlighted: either an
attack or a device with an old password.

## Message search

Filter by direction, sender, recipient and status. Each message shows the time, the remote server's answer (for
example `550 5.1.1 User unknown`), the client IP, the authenticated user, the size and the rspamd verdict with its top
symbols. Data is kept for 30 days.

For incoming and rejected messages two buttons add the sender to the mailbox's **spam filter whitelist** (always
accept) or **blacklist** (always reject). They create the same records as **Email → Spamfilter → Whitelist/Blacklist**
and respect the customer's limit. The mailbox needs a spam filter policy user (ISPConfig creates one for most
mailboxes).

## Alerts

An alert is raised once per mailbox, type and hour:

- **Many messages sent** – at least *alert at messages per hour* messages in one hour.
- **Send limit reached** – rspamd refused a message because of the send limit.
- **Many failed logins** – at least *alert at failed logins per hour* failed logins in one hour.

With **Block SMTP automatically** a sending alert sets *Disable SMTP* on the mailbox (Email → Mailbox → Options).
Receiving and IMAP/POP3 keep working. Re-enable sending there after changing the password.

## Domain check

Checks a mail domain against the server's hostname (HELO) and the IPv4 address it resolves to: MX, SPF (ip4, ip6, a,
mx, include up to 5 levels), DKIM key in DNS vs. ISPConfig, DMARC policy, reverse DNS and Spamhaus ZEN, SpamCop,
Barracuda and PSBL. Each problem comes with advice. Spamhaus refuses public resolvers; such a result is shown as a
warning "result unknown".

## Settings (administrators)

One entry per mail server:

- **Send limit per mailbox and hour** – rspamd `ratelimit` for authenticated users (`user.lower` selector). Further
  messages get a temporary error. 0 = off.
- **Alert thresholds**, **Block SMTP automatically**, **Notification email** – see Alerts. Emails are sent with
  ISPConfig's mail settings (System → Main config → Mail).
