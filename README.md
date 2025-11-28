# Интеграция WordPress → n8n → EspoCRM

Краткая реализация тестового задания: форма на WordPress отправляет лиды в n8n, где они проверяются и создаются/обновляются в EspoCRM; при смене статуса на `Qualified` отправляется уведомление.

## Файлы
- `wp-lead-capture/` — плагин WordPress (шорткод `[lead_capture_form]`)
- `n8n/` — JSON-файлы воркфлоу (см. `workflow_wordpress_to_espocrm.json`, `workflow_espocrm_status_notify.json`)
- `Espocrm_setup.md`, `TESTING.md`, `sample_payload.json`

## Быстрая установка
1. Скопируйте `wp-lead-capture` в `wp-content/plugins/` и активируйте.
2. Settings → Lead Capture: укажите `n8n Webhook URL` и `Manager Email`, при необходимости `Webhook Secret`.
3. Вставьте шорткод `[lead_capture_form]` на страницу.

## Суть решения
- Форма: name, email, phone, message.
- Валидация: client-side + server-side (проверка X-WP-Nonce).
- Передача: JSON POST на n8n; при наличии — заголовок `X-Lead-Secret`.

## n8n: коротко
- WordPress → Webhook → Validate & Enrich → Search по email/phone → Create/Update Lead в EspoCRM.
- EspoCRM → Webhook → при изменении статуса на `Qualified` отправка email менеджеру.
- Есть пример двусторонней синхронизации заметок (опция).

## EspoCRM: краткие шаги
- Добавьте поля: `source` (Website), `received_at` (datetime), `wordpress_external_id` (опционально).
- Настройте API-токен и webhook `entity.update` → n8n.

## Тестирование (кратко)
1. Импортируйте воркфлоу в n8n и настройте credentials (EspoCRM, SMTP).
2. Укажите webhook URL в плагине и (опционально) секрет.
3. Отправьте форму и проверьте: n8n → EspoCRM create/update.
4. Поменяйте статус Lead на `Qualified` → проверьте отправку письма.

## Быстрый запуск n8n (локально)
```powershell
docker run --rm -it -p 5678:5678 -v ${env:USERPROFILE}\.n8n:/home/node/.n8n n8nio/n8n
```
Для публичного URL используйте `ngrok http 5678`.

## Дальнейшие улучшения
- Нормализация телефона (E.164) перед поиском
- retry/backoff и логирование ошибок
- reCAPTCHA и согласие пользователей
- интеграция MCP/LLM для категоризации лидов

Если нужно — добавлю: curl-скрипты для теста, Docker-Compose пример или CI/CD инструкцию.

