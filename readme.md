# DoGrywka ⚽🏀

> **Osiedlowa platforma do organizacji lokalnych ustawek sportowych i rekreacyjnych na orlikach, halach i boiskach.**  
> Projekt realizowany w ramach przedmiotu *Wstęp do aplikacji internetowych* (Semestr V).

---

## 📌 O projekcie

**DoGrywka** to aplikacja webowa ułatwiająca zwoływanie składów na mecze piłki nożnej, koszykówki ulicznej (streetball 3x3), siatkówki, ping-ponga, biegania oraz lokalnych gier planszowych. Aplikacja łączy klimat miejski/streetwearowy z elementami grywalizacji:

- **Baza gracza (`/home`):** profil z avatarem, rangami (np. *Kierownik Orlika*), poziomem, paskiem postępu punktów XP oraz listą najbliższych ustawek.
- **Rejon i Mapa (`/region`):** interaktywna mapa OpenStreetMap (Leaflet.js) z pinami spotów (w tym prywatnych lobby z odznaką `🔒 PRYWATNE`), okręgiem promienia radaru z `/settings`, mobilnymi zakładkami `MAPA`/`LISTA`, panelem dodatkowych filtrów (`0 PLN`, wolne miejsca, promień radaru), geolokalizacją i asynchronicznym filtrowaniem przez `fetch('/api/games')`.
- **Szatnia (`/locker-room`):** panel aktywnych ustawek gracza z przełącznikiem po nazwach ustawek, paskiem zrzutki BLIK, asynchronicznym rozliczaniem wpłat (`POST /api/locker-room/payment` z `X-CSRF-Token`), listą składu, ławką rezerwowych i regulaminem.
- **Kreator ustawki (`/game-create`):** 4-krokowy formularz tworzenia ustawki (otwartej lub prywatnego lobby na hasło) z dynamiczną walidacją JS, auto-kalkulatorem zrzutki na osobę, podglądem *Karty meczu* oraz mini-mapą OpenStreetMap z geokodowaniem i reverse-geocodingiem adresu (Nominatim).
- **Profil i Ściana Sław (`/profile`):** bezpieczny upload zdjęcia profilowego (JPG/PNG/WebP, maks. 2 MB, weryfikacja MIME `finfo`), edycja nicku i bio, statystyki obecności i system vlepek nagradzających frekwencję, punktualność, rozliczenia zrzutek i organizację (bez śledzenia bramek/fauli).
- **Ustawienia (`/settings`):** konfiguracja powiadomień (w tym alarmu meczowego 2h przed startem obsługiwanego przez CRON), głównego rewiru, promienia wyszukiwania boisk (`1–10 km`), numeru BLIK oraz przełącznik **dwustopniowego logowania (2FA e-mail)**.
- **Bezpieczeństwo i Auth:** sesje PHP (`AuthService`), hashowanie haseł (`password_hash`/`password_verify`), ochrona **CSRF** we wszystkich formularzach i żądaniach `fetch()` `POST`, blokada brute-force (`HTTP 429`) z audytem `login_attempts`, reset hasła z jednorazowym tokenem (SHA-256), **2FA** 6-cyfrowym kodem e-mail, **Google OAuth 2.0**, role `player`/`moderator` + panel moderacji (`/moderation`) oraz globalna obsługa wyjątków (`500`).
- **Dark / Light Mode + WCAG:** pełne wsparcie dla ciemnego i jasnego motywu (`localStorage` + `prefers-color-scheme` + anty-FOUC), Mobile-First RWD i wyraźny stan `:focus-visible`.

---

## 🛠️ Stack technologiczny

- **Backend:** Czysty **PHP 8.3** z `declare(strict_types=1)`
  - Autorska, lekka architektura MVC (bez frameworków typu Laravel/Symfony).
  - Silnik routingu GET/POST z obsługą parametrów dynamicznych (`App\Routing`).
  - Autoloading klas zgodny z PSR-4 (`composer.json`).
- **Frontend:**
  - Semantyczny **HTML5** i czysty **CSS3** (brak Tailwind/Bootstrap).
  - Układy oparte o Flexbox i CSS Grid, zmienne CSS (`:root` / `html[data-theme="dark"]`).
  - Skrypty w czystym JavaScript (ES6+): dynamiczna walidacja formularzy (`login`, `register` + wskaźnik siły hasła, `game-create`), asynchroniczna komunikacja `fetch()` API (JSON `GET`/`POST`) oraz **Leaflet.js + OpenStreetMap / Nominatim** do obsługi map i geokodowania adresów.
- **Baza danych:** **PostgreSQL 16** (Alpine) – zintegrowana przez PDO (`pdo_pgsql`) z natywnymi prepared statements, transakcjami, wyzwalaczami `updated_at`, widokiem SQL (`v_upcoming_games_summary`) oraz relacjami 1:1, 1:N i M:N.
- **Autentykacja, bezpieczeństwo i poczta:** sesje PHP (`AuthService`), `CsrfService`, audyt i rate limiting (`login_attempts`, `HTTP 429`), 2FA kodem e-mail, **Google OAuth 2.0**, `AvatarUploadService` (weryfikacja `finfo` + blokada PHP w `/uploads/` w Nginx), **PHPMailer** + Mailpit oraz idempotentny **CRON** (`bin/cron.php`).
- **Infrastruktura (Docker Compose):**
  - `server` – Nginx (reverse proxy, statyki, blokada PHP w `/uploads/`).
  - `php` – PHP 8.3-FPM z automatycznym bootstrapem zależności Composera.
  - `cron` – cykliczne zadania (czyszczenie wygasłych tokenów/kodów + przypomnienia meczowe co 5 min).
  - `db` – PostgreSQL 16 z trwałym wolumenem `pg-data`.
  - `pgadmin-wdpai` – webowy interfejs do bazy danych.
  - `mailpit` – testowy serwer pocztowy SMTP (`1025`) z podglądem wiadomości (`8025`).

---

## 🚀 Szybki start (Docker)

### 1. Wymagania
- Zainstalowany [Docker Desktop](https://www.docker.com/) i Docker Compose.

### 2. Konfiguracja i uruchomienie aplikacji
Skopiuj szablon zmiennych środowiskowych i uruchom kontenery w katalogu głównym projektu:

```bash
cp .env.example .env
docker compose up --build -d
```

Opcjonalnie uzupełnij w `.env` klucze `GOOGLE_CLIENT_ID` oraz `GOOGLE_CLIENT_SECRET` (z Google Cloud Console, Redirect URI: `http://localhost:8080/auth/google/callback`), aby włączyć logowanie przez konto Google.

### 3. Dostępne usługi i porty

| Usługa | Adres URL / Port | Opis |
|---|---|---|
| **Aplikacja WWW** | [http://localhost:8080](http://localhost:8080) | Główny adres aplikacji |
| **Logowanie / Rejestracja** | [http://localhost:8080/login](http://localhost:8080/login) | Formularze `/login` oraz `/register` |
| **Baza (Dashboard)** | [http://localhost:8080/home](http://localhost:8080/home) | Strona główna z vlepkami i meczami |
| **Rejon i Mapa** | [http://localhost:8080/region](http://localhost:8080/region) | Mapa spotów i wyszukiwarka |
| **Szatnia** | [http://localhost:8080/locker-room](http://localhost:8080/locker-room) | Skład, zrzutka BLIK i ławka rezerwowych |
| **Kreator ustawki** | [http://localhost:8080/game-create](http://localhost:8080/game-create) | Formularz nowej ustawki z mini-mapą |
| **pgAdmin** | [http://localhost:5050](http://localhost:5050) | Zarządzanie bazą PostgreSQL |
| **Mailpit** | [http://localhost:8025](http://localhost:8025) | Podgląd wysyłanych wiadomości e-mail |
| **PostgreSQL** | `localhost:5433` | Port bazy danych (`wdpai_db` / `wdpai_user`) |

---

## 🗺️ Zarejestrowane trasy

- **`/`** oraz **`/login`** (`GET`, `POST`) – logowanie z sesją, ochroną CSRF, limitem prób (`429`) i blokadą zbanowanych kont (`SecurityController::login`).
- **`/login/verify`** (`GET`, `POST`) – drugi krok logowania (6-cyfrowy kod 2FA wysłany e-mailem) (`SecurityController::verifyTwoFactor`).
- **`/auth/google`** oraz **`/auth/google/callback`** (`GET`) – logowanie i automatyczna rejestracja przez Google OAuth 2.0 (`SecurityController::googleRedirect`, `googleCallback`).
- **`/logout`** (`POST`) – wylogowanie (chronione CSRF) i zamknięcie sesji (`SecurityController::logout`).
- **`/register`** (`GET`, `POST`) – rejestracja w PostgreSQL z walidacją złożoności hasła, domyślnymi ustawieniami, powitalną vlepką `#01` oraz mailem powitalnym w Mailpit (`SecurityController::register`).
- **`/forgot-password`** oraz **`/reset-password`** (`GET`, `POST`) – reset hasła jednorazowym tokenem (SHA-256, ważny 30 min) wysyłanym przez Mailpit (`SecurityController::forgotPassword`, `resetPassword`).
- **`/home`** (`GET`) – strona główna / panel zalogowanego gracza (`DefaultController::index`).
- **`/region`** (`GET`) oraz **`/api/games`** (`GET` JSON) – mapa spotów (w tym prywatne lobby `🔒 PRYWATNE`), zakładki mobilne, filtry (`0 PLN`, wolne miejsca, promień radaru, GPS) i asynchroniczne pobieranie danych (`RegionController::show`, `apiGames`).
- **`/locker-room`** (`GET`, `POST`) oraz **`/api/locker-room/payment`** (`POST` JSON) – szatnia, skład, ławka rezerwowych i asynchroniczne rozliczanie zrzutek BLIK z `X-CSRF-Token` (`LockerRoomController::show`, `handleAction`, `apiTogglePayment`).
- **`/profile`** (`GET`, `POST`) – profil gracza, edycja nicku i notatki (`bio`), bezpieczny upload avatara oraz Ściana Sław (`ProfileController::show`, `update`).
- **`/settings`** (`GET`, `POST`) – ustawienia, preferencje powiadomień, numer BLIK i przełącznik 2FA (`SettingsController::show`, `update`).
- **`/game-create`** (`GET`, `POST`) – kreator nowej ustawki (publicznej lub prywatnego lobby z hasłem) z mini-mapą i reverse-geocodingiem (`GameController::create`, `store`).
- **`/game/{id}`** (`GET`), **`/game/{id}/join`** (`POST`), **`/api/games/{id}/join`** (`POST` JSON) oraz **`/game/{id}/delete`** (`POST`) – szczegóły ustawki, weryfikacja hasła dla prywatnych lobby, link zaproszenia, asynchroniczne zapisy/wypisywanie oraz odwoływanie/usuwanie (`GameController::show`, `join`, `apiJoin`, `delete`).
- **`/moderation`** (`GET`, `POST`) – panel moderatora rejonu (usuwanie fałszywych ustawek, nadawanie roli moderatora, banowanie/odbanowywanie kont; dla pozostałych `403`) (`ModerationController::index`, `handleAction`).
- **`/faq`** (`GET`) – publiczna pomoc, zasady fair-play i regulamin boiska (`DefaultController::faq`).
- **Obsługa `403` / `404` / `500`** – brak uprawnień (`forbidden.html.php`), nieistniejące trasy (`not-found.html.php`) oraz globalna obsługa błędów (`server-error.html.php` i `500` JSON dla `/api/*`).

---

## 📁 Struktura katalogów

```text
.
├── bin/
│   └── cron.php               # Skrypt CLI CRON (czyszczenie + przypomnienia meczowe)
├── docker/                    # Konfiguracja środowiska kontenerowego (Nginx, PHP, crontab, entrypoint, Postgres)
├── public/                    # Document root serwera WWW
│   ├── css/style.css          # Style CSS, zmienne motywów, Mobile-First i RWD
│   ├── js/                    # Skrypty JS (theme, auth-*, settings, locker-room, game-details, region-*, game-create-*)
│   ├── uploads/avatars/       # Przesłane zdjęcia profilowe użytkowników
│   ├── views/                 # Szablony widoków (*.html.php)
│   │   └── components/        # Współdzielone komponenty (head, flash-alerts, nav)
│   └── index.php              # Front Controller, handler 500 i rejestracja tras
├── src/
│   ├── controllers/           # Kontrolery (App, Default, Game, LockerRoom, Moderation, Profile, Region, Security, Settings)
│   ├── Model/                 # Modele domenowe (Game, GameParticipant, Pitch, Sticker, User, UserSettings)
│   ├── Repository/            # Repozytoria PDO (Game, GameParticipant, LoginAttempt, PasswordReset, Pitch, Sticker, TwoFactorCode, User, UserSettings)
│   ├── Service/               # Serwisy aplikacyjne (Auth, AvatarUpload, CronTask, Csrf, GoogleOAuth, Mailer)
│   ├── Database.php           # Konektor PDO (PostgreSQL)
│   └── Routing.php            # Silnik routingu z leniwymi fabrykami DI
├── storage/logs/              # Logi uruchomień zadania CRON
├── .env.example               # Szablon zmiennych środowiskowych (bez sekretów)
├── composer.json              # Autoloader PSR-4 i zależność PHPMailer
├── docker-compose.yaml        # Definicja kontenerów i usług
├── AGENTS.md                  # Wytyczne architektoniczne, konwencje i plan prac
└── readme.md                  # Dokumentacja projektu
```

---

## 💻 Przydatne polecenia deweloperskie

```bash
# Sprawdzenie statusu kontenerów
docker compose ps

# Podgląd logów aplikacji lub CRON w czasie rzeczywistym
docker compose logs -f php
docker compose logs -f cron

# Ręczne uruchomienie zadania CRON (czyszczenie + przypomnienia meczowe)
docker compose exec php php bin/cron.php

# Przebudowanie autoloadera Composera po dodaniu nowej klasy
docker compose exec php composer dump-autoload

# Zatrzymanie środowiska
docker compose down
```
