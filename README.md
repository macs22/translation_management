# Translation Management API

Simple Laravel 12 API for managing translations with tags, filtering, and fast exports.

## Setup

1. Install dependencies:
   - `composer install`
2. Create env file and app key:
   - `cp .env.example .env`
   - `php artisan key:generate`
3. Configure database in `.env` (MySQL or PostgreSQL).
4. Run migrations and seed:
   - `php artisan migrate`
   - `php artisan db:seed`

Default seeded user:
- Email: `admin@example.com`
- Password: `password`

## Authentication

Get a token:
```
POST /api/token
{
  "email": "admin@example.com",
  "password": "password",
  "device_name": "local"
}
```

Use the token in requests:
- `Authorization: Bearer {token}`

## API Endpoints

Translations:
- `POST /api/translations`
- `PUT /api/translations/{id}`
- `GET /api/translations`
  - Filters: `locale`, `tag`, `key`, `search`
- `GET /api/translations/{id}`

Export (flat JSON):
- `GET /api/translations/export?locale=en`

### Payloads

Create/update translation:
```
{
  "key": "homepage.title",
  "locale": "en",
  "value": "Welcome",
  "tags": ["web", "mobile"]
}
```

## Seeder Command

Generate a large dataset:
```
php artisan translations:generate --count=100000 --batch=1000 --locales=en,fr,es
```

## Design Notes

- `translations` has a unique `(key, locale)` index for fast lookups and integrity.
- Tag filtering uses `whereHas` only when requested.
- Export endpoint only selects `key` and `value`, uses `pluck` to avoid extra work.
- Tags are normalized to lowercase when saved.

## Tests

Run:
```
php artisan test
```
