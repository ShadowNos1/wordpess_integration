# WP Lead Capture plugin

Small plugin to collect leads from a WordPress form and send to n8n.

Installation:
1. Copy `wp-lead-capture` folder to `wp-content/plugins/`.
2. Activate plugin.
3. Add `[lead_capture_form]` shortcode to a page.
4. Set `n8n webhook URL` and (optionally) `n8n webhook secret` in plugin settings.

This code is minimal and for demo purposes only; consider adding more robust validation, reCAPTCHA, and user consent options in production.