=== Webhook Form ===
Contributors: rahmatanik
Tags: form, webhook, make, n8n, zapier, leads
Requires at least: 6.4
Tested up to: 6.7
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later

A simple lead/contact form that posts to any webhook URL.

== Description ==

Add [webhook_form] to a page. Submissions are sent as JSON to your webhook (Make, n8n, Zapier, GoHighLevel, your own API).

* Nonce check, hidden honeypot field, 5 submissions per hour per visitor (IP is only stored as a salted hash, in a transient)
* Only public https:// webhooks are accepted
* Nothing is stored in your database except the webhook URL setting

== Privacy ==

Name, email and message are sent to the webhook URL you configure. Mention it in your privacy policy.
