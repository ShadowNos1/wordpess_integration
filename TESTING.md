# Testing & Screenshots

✅ Чтобы протестировать интеграцию вручную и сделать скриншоты:

1. Убедитесь, что WordPress инстанс запущен и плагин активирован.
2. В n8n импортируйте JSON workflow'ы и запустите их.
3. В настройках плагина укажите `n8n webhook URL` и (опционально) `n8n webhook secret`.
4. Добавьте `[lead_capture_form]` на страницу. Откройте страницу и отправьте форму.
5. В n8n: откройте Workflow -> Webhook node -> 'Execute Node' и отправьте форму. Снимите скриншот с включённой логикой: входящий payload и результирующие HTTP nodes.
6. В EspoCRM: проверьте, создалась ли или обновилась запись Lead. Сделайте скриншоты страницы Lead.
7. Измените статус Lead на `Qualified` и проверьте, что n8n сработал и отправил email (скриншот успешной Send Email node в n8n).

Полезные элементы для скриншотов:
- Страница WordPress с формой (и шорткод в контенте)
- Настройки плагина (Webhooks и Manager email)
- Входящий webhook в n8n (payload)
- HTTP request node в n8n (Create/Update responses)
- Lead в EspoCRM (после создания)
- Email-уведомление (в почтовом клиенте или n8n success log)

Примечание: если используете локальный n8n, чтобы увидеть публичный webhook URL используйте Ngrok или n8n cloud.
