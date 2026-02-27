# Paragonator PL (Symfony 7 + Vue + PostgreSQL + Docker)

MVP aplikacji CRUD do zarzadzania wydatkami (paragony, rachunki, faktury) z integracjami API:
- NBP (kursy walut)
- Biala Lista VAT (weryfikacja kontrahenta + log)
- Lookup firmy po NIP (w MVP przez dane z MF jako fallback do CEIDG/GUS)

## 1. Architektura

- `backend`: Symfony 7 (REST API, Security, Doctrine ORM, Migracje)
- `frontend`: Vue 3 + Vite (prosty panel uzytkownika)
- `database`: PostgreSQL 16
- `worker`: cykliczne joby (codzienna weryfikacja VAT + raport miesieczny)
- `redis`: opcjonalny (pod przyszle kolejki/cache)

Wzorce:
- Repository pattern: `src/Repository/*`
- Service pattern: `src/Service/*`
- Encje + migracje: Doctrine

## 2. Struktura projektu

```text
paragonator-pl/
  bin/
  config/
  docker/
    php/
  frontend/
    src/
      services/
  migrations/
  public/
  src/
    Command/
    Controller/
    Entity/
    EventSubscriber/
    Repository/
    Security/
    Service/
  tests/
    Unit/
    Integration/
  docker-compose.yml
  composer.json
  README.md
```

## 3. Uruchomienie

Wymagane: Docker + Docker Compose.

```bash
cd paragonator-pl
docker compose up --build
```

Po starcie:
- Backend API: `http://localhost:8000`
- Frontend Vue: `http://localhost:5173`
- PostgreSQL: `localhost:5432` (`app/app`, db: `paragonator`)

Kontenery uruchamiaja automatycznie:
- `composer install`
- `doctrine:database:create`
- `doctrine:migrations:migrate`

## 4. Migracje

Reczna obsluga migracji:

```bash
docker compose exec app php bin/console doctrine:migrations:migrate
docker compose exec app php bin/console doctrine:migrations:status
```

## 5. Uwierzytelnianie

Logowanie opiera sie o token Bearer zapisany w `app_user.api_token`.

### Rejestracja
```http
POST /api/auth/register
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "secret123"
}
```

### Logowanie
```http
POST /api/auth/login
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "secret123"
}
```

Odpowiedz zawiera `token`; kolejne zapytania wysylaj:
`Authorization: Bearer <token>`

Role:
- `ROLE_USER`: tylko wlasne dane
- `ROLE_ADMIN`: wglad we wszystkie dane

Promocja uzytkownika do administratora:
```bash
docker compose exec app php bin/console app:user:promote-admin user@example.com
```

## 6. Przykladowe endpointy API

### Kontrahenci
- `GET /api/contractors?page=1&limit=20&search=abc`
- `POST /api/contractors`
- `PUT /api/contractors/{id}`
- `DELETE /api/contractors/{id}`
- `GET /api/contractors/lookup/{nip}`

Przyklad `POST /api/contractors`:
```json
{
  "nip": "5250001009",
  "regon": "123456789",
  "name": "Sklep Test Sp. z o.o.",
  "address": "Warszawa, ul. Przykladowa 1",
  "vatStatus": "Czynny"
}
```

### Dokumenty
- `GET /api/documents?page=1&limit=20&status=draft&dateFrom=2026-02-01&dateTo=2026-02-28&sort=DESC`
- `POST /api/documents`
- `GET /api/documents/{id}`
- `PUT /api/documents/{id}`
- `DELETE /api/documents/{id}`

Przyklad `POST /api/documents`:
```json
{
  "documentDate": "2026-02-27",
  "contractorId": 1,
  "currency": "EUR",
  "category": "biuro",
  "status": "confirmed",
  "items": [
    {
      "name": "Papier A4",
      "quantity": 2,
      "unitPriceNet": 30.50,
      "vatRate": 23
    }
  ]
}
```

### Pozycje dokumentu
- `POST /api/documents/{id}/items`
- `PUT /api/document-items/{id}`
- `DELETE /api/document-items/{id}`

### Integracje
- `GET /api/integrations/nbp/rate?currency=USD&date=2026-02-20`
- `POST /api/integrations/vat/check`
- `GET /api/integrations/company/{nip}`

Przyklad `POST /api/integrations/vat/check`:
```json
{
  "documentId": 12
}
```

### Dashboard
- `GET /api/dashboard/summary?month=2026-02-01`

### Import/eksport
- `POST /api/import/csv` (multipart, field: `file`)
- `GET /api/export/documents.xlsx`
- `GET /api/export/monthly-report.xlsx`

## 7. Format CSV importu

Naglowki (wymagane minimum):

```csv
date,nip,contractor_name,currency,net,vat,gross,category,status
2026-02-01,5250001009,Sklep Test,PLN,100.00,23.00,123.00,biuro,confirmed
```

Import jest idempotentny: hash rekordu (`owner + date + nip + gross + category`) zapobiega duplikacji.

## 8. Joby cykliczne

Kontener `worker` wykonuje raz dziennie:
- `app:verify-vat-daily`
- `app:generate-monthly-reports`

Mozna tez uruchomic recznie:

```bash
docker compose exec app php bin/console app:verify-vat-daily
docker compose exec app php bin/console app:generate-monthly-reports --month=2026-02-01
```

## 9. Testy

```bash
docker compose exec app php bin/console doctrine:database:create --env=test --if-not-exists
docker compose exec app php bin/console doctrine:migrations:migrate --env=test --no-interaction
docker compose exec app ./vendor/bin/phpunit
```

Zaimplementowano:
- unit: walidator NIP
- integration (mock HTTP): NBP i Biala Lista VAT

## 10. Uwagi MVP

- Integracja CEIDG/GUS wymaga konfiguracji produkcyjnych endpointow/kluczy; w tym MVP lookup po NIP oparty jest o publiczne dane MF (Biala Lista), co daje nazwe/REGON/status VAT.
- Token auth w MVP jest prosty i stateless; dla produkcji zalecane JWT/refresh tokeny + rotacja.
- Frontend to panel administracyjny MVP, bez zaawansowanego UX.
