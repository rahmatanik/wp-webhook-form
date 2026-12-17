# wp-webhook-form

[![CI](https://github.com/rahmatanik/wp-webhook-form/actions/workflows/ci.yml/badge.svg)](https://github.com/rahmatanik/wp-webhook-form/actions/workflows/ci.yml) ![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white) ![WordPress](https://img.shields.io/badge/WordPress-6.4%2B-21759B?logo=wordpress&logoColor=white) 

Drop a lead form on any WordPress page and send every submission to the tool you already use —
Make, n8n, Zapier, GoHighLevel, or your own endpoint. No form-builder bloat, no database tables.

1. Install and activate, then open **Settings → Webhook Form** and paste your `https://` webhook URL
   (or `define('WPWF_WEBHOOK_URL', '…');` in `wp-config.php`)
2. Add `[webhook_form]` to a page

Payload sent as JSON:

```json
{ "name": "Ana", "email": "ana@example.com", "message": "Hello", "site": "https://example.com", "source": "wp-webhook-form" }
```

## Built-in protections

- WordPress nonce on every submission
- Hidden honeypot field (bots get a silent "Thanks!")
- 5 submissions per hour per visitor — the IP is stored only as a salted hash in a short-lived transient
- Only public `https://` webhooks accepted (blocks localhost, private and link-local addresses)
- All input sanitized with WordPress core functions; output escaped

## Development

```bash
php tests/run.php     # pure-PHP tests, no WordPress or PHPUnit needed
```

## License

GPL-2.0-or-later © Rahmat Ullah
