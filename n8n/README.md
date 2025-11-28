# n8n Workflows

Nodes expect to have credentials configured in n8n:
- EspoCRM: baseUrl and apiKey values.
- SMTP: connection details for sending email.
- Optional: WP basicAuth credentials if you want to add comments from EspoCRM to WordPress.

Import `workflow_wordpress_to_espocrm.json` and `workflow_espocrm_status_notify.json` into n8n.

Configuration guidance:
- For the `Search` and `HTTP Request` nodes, replace `{{ $credentials.espocrm.apiKey }}` and `{{ $credentials.espocrm.baseUrl }}` values with your actual EspoCRM credentials using the n8n UI.
- The webhook nodes should be set to paths:
  - `wordpress-lead` — for WP submissions
  - `espocrm-lead-updated` — for EspoCRM updates

Security:
- If you configured `n8n Webhook Secret` in the plugin, configure n8n webhook to verify `X-Lead-Secret` header matches your secret.

Error Handling:
- Add a catch node in each workflow to handle 4xx/5xx responses and notify admin or write to logs.

Duplicate detection:
- The workflow includes Search by Email and Search by Phone; it updates an existing Lead if found, otherwise creates a new Lead.


