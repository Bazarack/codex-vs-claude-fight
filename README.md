# Paragonator PL

System zarządzania wydatkami (paragony, rachunki, faktury) z integracją polskich publicznych API.

## Stack technologiczny

- **Backend:** PHP 8.3 + Symfony 7.2
- **Frontend:** Vue.js 3 + Vite + Pinia
- **Baza danych:** PostgreSQL 16
- **Cache/Queue:** Redis 7
- **Konteneryzacja:** Docker + docker-compose

## Szybki start

```bash
# 1. Sklonuj repozytorium i wejdź do katalogu
cd paragonator-pl

# 2. Uruchom setup (buduje kontenery, instaluje zależności, migracje, JWT)
./setup.sh

# 3. Aplikacja jest dostępna:
#    Frontend:  http://localhost:5173
#    API:       http://localhost:8080/api
```

### Ręczne uruchomienie

```bash
# Budowanie i start kontenerów
docker compose up -d --build

# Instalacja zależności PHP
docker compose exec php composer install

# Generowanie kluczy JWT
docker compose exec php mkdir -p config/jwt
docker compose exec php openssl genrsa -out config/jwt/private.pem -passout pass:paragonator-jwt-passphrase 4096
docker compose exec php openssl rsa -pubout -in config/jwt/private.pem -out config/jwt/public.pem -passin pass:paragonator-jwt-passphrase

# Migracje bazy danych
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction

# Czyszczenie cache
docker compose exec php php bin/console cache:clear
```

## Architektura

```
paragonator-pl/
├── docker/                     # Konfiguracja Docker
│   ├── php/                    # PHP-FPM + Dockerfile
│   └── nginx/                  # Nginx reverse proxy
├── backend/                    # Symfony 7 API
│   ├── src/
│   │   ├── Controller/         # REST API kontrolery
│   │   ├── Entity/             # Encje Doctrine ORM
│   │   ├── Repository/         # Repozytoria (warstwa dostępu do danych)
│   │   ├── Service/            # Serwisy biznesowe
│   │   ├── Command/            # Komendy konsolowe (cron)
│   │   ├── Message/            # Wiadomości Messenger
│   │   └── MessageHandler/     # Handlery wiadomości (async)
│   ├── migrations/             # Migracje bazy danych
│   └── tests/                  # Testy PHPUnit
├── frontend/                   # Vue.js 3 SPA
│   └── src/
│       ├── views/              # Widoki (strony)
│       ├── components/         # Komponenty
│       ├── store/              # Pinia store (auth)
│       ├── services/           # Klient API (axios)
│       └── router/             # Vue Router
└── docker-compose.yml
```

### Wzorce projektowe

- **Repository pattern** - dostęp do danych przez repozytoria Doctrine
- **Service layer** - logika biznesowa w serwisach (NbpApiService, VatWhiteListService, itp.)
- **Message bus** - asynchroniczne zadania przez Symfony Messenger + Redis
- **JWT authentication** - bezstanowe uwierzytelnianie przez tokeny

## Usługi Docker

| Usługa | Port | Opis |
|--------|------|------|
| nginx | 8080 | Reverse proxy → PHP-FPM |
| php | 9000 | PHP-FPM (backend API) |
| database | 5433 | PostgreSQL 16 |
| redis | 6380 | Cache + kolejka wiadomości |
| frontend | 5173 | Vue.js dev server |
| messenger-worker | - | Konsument kolejki async |
| cron | - | Zadania cykliczne |

## API - Przykładowe requesty

### Rejestracja

```bash
curl -X POST http://localhost:8080/api/register \
  -H "Content-Type: application/json" \
  -d '{"email":"jan@example.pl","name":"Jan Kowalski","password":"haslo123!"}'
```

### Logowanie

```bash
curl -X POST http://localhost:8080/api/login \
  -H "Content-Type: application/json" \
  -d '{"username":"jan@example.pl","password":"haslo123!"}'
```

Odpowiedź zawiera `token` JWT. Używaj go w nagłówku `Authorization: Bearer <token>`.

### Kontrahenci

```bash
# Lista kontrahentów
curl -H "Authorization: Bearer $TOKEN" http://localhost:8080/api/contractors

# Dodaj kontrahenta
curl -X POST http://localhost:8080/api/contractors \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"nip":"5261040828","name":"Firma Test Sp. z o.o.","address":"ul. Testowa 1, Warszawa"}'

# Pobierz dane z GUS/CEIDG po NIP
curl -X POST http://localhost:8080/api/contractors/fetch-gus \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"nip":"5261040828"}'

# Weryfikacja VAT (Biała Lista)
curl -X POST http://localhost:8080/api/contractors/{id}/verify-vat \
  -H "Authorization: Bearer $TOKEN"
```

### Dokumenty

```bash
# Lista dokumentów (z paginacją, filtrowaniem, sortowaniem)
curl -H "Authorization: Bearer $TOKEN" \
  "http://localhost:8080/api/documents?page=1&limit=10&status=draft&sortBy=date&sortDir=DESC"

# Nowy dokument z pozycjami
curl -X POST http://localhost:8080/api/documents \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "date": "2024-03-15",
    "contractorId": "<uuid>",
    "category": "usługi",
    "currency": "PLN",
    "documentNumber": "FV/2024/001",
    "items": [
      {"name": "Usługa programistyczna", "quantity": "10", "unitPrice": "200.00", "vatRate": "23"},
      {"name": "Hosting", "quantity": "1", "unitPrice": "50.00", "vatRate": "23"}
    ]
  }'

# Zatwierdź dokument
curl -X PATCH http://localhost:8080/api/documents/{id}/confirm \
  -H "Authorization: Bearer $TOKEN"

# Import CSV
curl -X POST http://localhost:8080/api/documents/import-csv \
  -H "Authorization: Bearer $TOKEN" \
  -F "file=@dokumenty.csv"

# Eksport XLSX
curl -H "Authorization: Bearer $TOKEN" \
  -o dokumenty.xlsx \
  http://localhost:8080/api/documents/export/xlsx

# Raport miesięczny
curl -H "Authorization: Bearer $TOKEN" \
  -o raport.xlsx \
  "http://localhost:8080/api/documents/export/monthly-report?year=2024&month=3"
```

### Dashboard

```bash
# Podsumowanie miesięczne
curl -H "Authorization: Bearer $TOKEN" \
  "http://localhost:8080/api/dashboard/monthly-summary?year=2024"

# Podsumowanie kategorii
curl -H "Authorization: Bearer $TOKEN" \
  "http://localhost:8080/api/dashboard/category-summary?year=2024&month=3"
```

## Format CSV do importu

```csv
document_number,date,contractor_nip,currency,amount_net,amount_vat,amount_gross,category
FV/2024/001,2024-01-15,5261040828,PLN,1000.00,230.00,1230.00,usługi
FV/2024/002,2024-01-20,7740001454,EUR,500.00,115.00,615.00,materiały
```

Import jest idempotentny - ponowny import tego samego pliku nie duplikuje danych (klucz: `document_number` + `owner`).

## Integracje z polskimi API

### API NBP (Narodowy Bank Polski)
- Automatyczne pobieranie kursu walut z dnia dokumentu
- Przeliczanie kwot na PLN
- Obsługa weekendów (próbuje poprzednie dni robocze)

### Biała Lista (Wykaz podatników VAT)
- Weryfikacja statusu VAT kontrahenta po NIP
- Logowanie wyników weryfikacji (timestamp + pełna odpowiedź API)

### GUS REGON / CEIDG
- Pobieranie danych firmy po NIP
- Automatyczne uzupełnianie formularza kontrahenta

## Zadania cykliczne (cron)

| Czas | Komenda | Opis |
|------|---------|------|
| 06:00 codziennie | `app:verify-vat-status` | Weryfikacja statusu VAT wszystkich kontrahentów |
| 07:00 1-go dnia | `app:generate-monthly-report` | Generowanie raportów miesięcznych |

```bash
# Ręczne uruchomienie
docker compose exec php php bin/console app:verify-vat-status
docker compose exec php php bin/console app:generate-monthly-report --year=2024 --month=3
```

## Testy

```bash
# Testy jednostkowe
docker compose exec php php bin/phpunit --testsuite Unit

# Testy integracyjne (mock API)
docker compose exec php php bin/phpunit --testsuite Integration

# Wszystkie testy
docker compose exec php php bin/phpunit
```

## Migracje bazy danych

```bash
# Wykonaj migracje
docker compose exec php php bin/console doctrine:migrations:migrate

# Wygeneruj nową migrację
docker compose exec php php bin/console doctrine:migrations:diff

# Status migracji
docker compose exec php php bin/console doctrine:migrations:status
```

## Role i uprawnienia

| Rola | Dostęp |
|------|--------|
| `ROLE_USER` | Własne dokumenty i kontrahenci |
| `ROLE_ADMIN` | Wszystkie dane + panel `/api/admin/*` |

## Kategorie dokumentów

Predefiniowane: `usługi`, `materiały`, `sprzęt`, `transport`, `wyżywienie`, `biuro`, `inne`

## Walidacja NIP

NIP jest walidowany algorytmem kontrolnym (wagi: 6, 5, 7, 2, 3, 4, 5, 6, 7) zarówno przy tworzeniu kontrahenta, jak i podczas importu CSV.
