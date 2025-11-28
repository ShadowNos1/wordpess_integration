# EspoCRM Setup for WP -> n8n Integration

Шаги по настройке EspoCRM для интеграции с WordPress через n8n.

## 1. Добавление/изменение полей сущности Lead

- Откройте EspoCRM -> Admin -> Entity Manager -> Lead -> Fields.
- Убедитесь, что у вас есть поля:
  - `name` (Text, required) — имя клиента
  - `email` (Email) — адрес
  - `phone` (Phone) — телефон
  - `description` (Text Area / Long Text) — сообщение или комментарий
- Добавьте кастомные поля:
  - `source` (Text) — значение: "Website"
  - `received_at` (Datetime) — время получения
  - `wordpress_external_id` (Text) — для двусторонней связи с WP (например, post_id)

Совет: Можно добавить `Lead Category` (Enum) или `Priority` (Enum) — для классификации лидов по результатам MCP.

## 2. API access

- EspoCRM exposes REST API at `https://<your-espocrm>/api/v1/`.
- Создайте или используйте API ключ: Admin -> OAuth Keys / API Keys (в зависимости от инсталляции). 
- Для простого prototyping можно использовать Basic Auth + API key:
  - `Authorization: Bearer <TOKEN>` header.

Пример запроса для получения Lead по email:
```
GET /api/v1/Lead?where={"email":"ivan@example.com"}
Authorization: Bearer <TOKEN>
```

Пример создания Lead:
```
POST /api/v1/Lead
Authorization: Bearer <TOKEN>
Content-Type: application/json
{
 "name":"Иван Иванов",
 "email":"ivan@example.com",
 "phone":"+79123456789",
 "description":"Тестовое сообщение",
 "source":"Website",
 "received_at":"2025-11-28T12:34:56Z"
}
```

Пример обновления Lead:
```
PATCH /api/v1/Lead/<id>
Authorization: Bearer <TOKEN>
Content-Type: application/json
{ "phone":"+79223333444", "description":"Добавлено: ..." }
```

## 3. Webhooks: отслеживание изменений (Lead -> n8n)

- В EspoCRM Admin -> Webhooks (или Hooks) -> Create new webhook:
  - Event: `entity.update` (или `entity.persist` если нужно отслеживать создание и обновление)
  - Target URL: `https://your-n8n.example/webhook/espocrm-lead-updated`
  - Entity: `Lead`
  - Include: `changes` and `data` — чтобы узнать, что изменилось и новое значение.

Пример полезной полезной полезного payload (зависит от версии EspoCRM):
```
{
  "elementType": "Lead",
  "data": {"id":"...","name":"...","status":"Qualified"},
  "changes": [{"field":"status","old":"New","new":"Qualified"}],
  "userId":"..."
}
```

## 4. Тестирование

1. В n8n импортируйте workflows из `n8n/`.
2. Настройте credentials для EspoCRM (base url + token).
3. В n8n откройте Webhook URL и скопируйте публичный URL (если используете cloud n8n).
4. В EspoCRM настройте webhook и отправьте тестовое событие или вручную обновите статус Lead.
5. Проверьте, что n8n получил webhook и отправил email, если статус стал `Qualified`.

## 5. Security & Production notes

- Защищайте webhook endpoints: либо выставляйте в n8n Basic Auth/Key или проверяйте `Authorization`/`secret` в payload.
- Используйте HTTPS и доверенные сертификаты для production.
- Ограничьте EspoCRM API token правами на сущность Lead только, если это поддерживается.
- При большом потоке лидов используйте очередь/worker для отправки, а также используйте rate-limiting и retry стратегии.

