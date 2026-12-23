# DoGrywka ⚽🏀

> **Osiedlowa platforma do organizacji lokalnych ustawek sportowych i rekreacyjnych na orlikach, halach i boiskach.**  
> Projekt realizowany w ramach przedmiotu *Wstęp do aplikacji internetowych* (Semestr V).

---

## 📌 O projekcie

**DoGrywka** to aplikacja webowa ułatwiająca zwoływanie składów na mecze piłki nożnej, koszykówki ulicznej (streetball 3x3), siatkówki, ping-ponga, biegania oraz lokalnych gier planszowych. Aplikacja łączy klimat miejski/streetwearowy z elementami grywalizacji:

- **Baza gracza (`/home`):** profil z rangami (np. *Kierownik Orlika*), poziomem, paskiem postępu punktów XP oraz listą najbliższych ustawek.
- **Rejon i Mapa (`/region`):** interaktywna mapa OpenStreetMap (Leaflet.js) z pinami spotów, okręgiem promienia radaru z `/settings`, mobilnymi zakładkami `MAPA`/`LISTA`, panelem dodatkowych filtrów (`0 PLN`, wolne miejsca, promień radaru), geolokalizacją i asynchronicznym filtrowaniem przez `fetch('/api/games')`.
- **Szatnia (`/locker-room`):** panel aktywnych ustawek gracza z przełącznikiem aktywności, paskiem zrzutki BLIK, asynchronicznym rozliczaniem wpłat (`POST /api/locker-room/payment`), listą składu, ławką rezerwowych i regulaminem.
- **Kreator ustawki (`/game-create`):** 4-krokowy formularz tworzenia ustawki z dynamiczną walidacją JS, auto-kalkulatorem zrzutki na osobę, podglądem *Karty meczu* oraz mini-mapą OpenStreetMap i geokodowaniem adresu (Nominatim).
- **Profil i Ściana Sław (`/profile`):** statystyki obecności i system vlepek nagradzających frekwencję, punktualność, rozliczenia zrzutek i organizację (np. *Stały Bywalec*, *Czyste Konto*, *Ratownik Składu*, *Gospodarz*, *Nocna Mara*, *Blokowy Klasyk*). Aplikacja skupia się na zbiórkach i obecności, bez śledzenia statystyk z samego przebiegu meczu (bramki, faule itp.).
- **Ustawienia (`/settings`):** konfiguracja powiadomień, głównego rewiru, promienia wyszukiwania boisk (`1–10 km`) oraz numeru BLIK.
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
- **Baza danych:** **PostgreSQL 16** (Alpine) – zintegrowana przez PDO (`pdo_pgsql`) z natywnymi prepared statements, transakcjami i relacjami 1:1, 1:N oraz M:N.
- **Autentykacja i role:** sesje PHP (`AuthService`), hashowanie haseł (`password_hash` / `password_verify`), model ról (`player`, `moderator`) + własność ustawki (`organizer_id`), banowanie kont (`is_banned`) oraz panel moderatora (`/moderation`).
- **Infrastruktura (Docker Compose):**
  - `server` – Nginx 1.25 jako HTTP reverse proxy.
  - `php` – PHP 8.3-FPM.
  - `db` – PostgreSQL 16.
  - `pgadmin-wdpai` – webowy interfejs do bazy danych.
  - `mailpit` – testowy serwer pocztowy SMTP z podglądem wiadomości.
  - `ollama` – kontener pod lokalne modele AI.

---

## 🚀 Szybki start (Docker)

### 1. Wymagania
- Zainstalowany [Docker Desktop](https://www.docker.com/) i Docker Compose.

### 2. Uruchomienie aplikacji
W katalogu głównym projektu wykonaj:

```bash
docker compose up --build -d
```

Szybki start samego serwera WWW i PHP (bez bazy i modeli AI):

```bash
docker compose up -d server php
```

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

- **`/`** oraz **`/login`** (`GET`, `POST`) – logowanie z sesją i blokadą zbanowanych kont (`SecurityController::login`).
- **`/logout`** (`POST`) – wylogowanie i zamknięcie sesji (`SecurityController::logout`).
- **`/register`** (`GET`, `POST`) – rejestracja w PostgreSQL wraz z domyślnymi ustawieniami i powitalną vlepką `#01` (`SecurityController::register`).
- **`/forgot-password`** (`GET`, `POST`) – odzyskiwanie hasła (`SecurityController::forgotPassword`).
- **`/home`** (`GET`) – strona główna / panel zalogowanego gracza (`DefaultController::index`).
- **`/region`** (`GET`) oraz **`/api/games`** (`GET` JSON) – mapa spotów, zakładki mobilne, filtry (`0 PLN`, wolne miejsca, promień radaru, GPS) i asynchroniczne pobieranie danych (`RegionController::show`, `apiGames`).
- **`/locker-room`** (`GET`, `POST`) oraz **`/api/locker-room/payment`** (`POST` JSON) – szatnia, skład, ławka rezerwowych i asynchroniczne rozliczanie zrzutek BLIK (`LockerRoomController::show`, `handleAction`, `apiTogglePayment`).
- **`/profile`** (`GET`, `POST`) – profil gracza, edycja nicku i notatki (`bio`) oraz Ściana Sław (`ProfileController::show`, `update`).
- **`/settings`** (`GET`, `POST`) – ustawienia i preferencje (`SettingsController::show`, `update`).
- **`/game-create`** (`GET`, `POST`) – kreator nowej ustawki (`GameController::create`, `store`).
- **`/game/{id}`** (`GET`), **`/game/{id}/join`** (`POST`), **`/api/games/{id}/join`** (`POST` JSON) oraz **`/game/{id}/delete`** (`POST`) – szczegóły ustawki, asynchroniczne zapisy/wypisywanie oraz odwoływanie/usuwanie przez organizatora ustawki lub moderatora (`GameController::show`, `join`, `apiJoin`, `delete`).
- **`/moderation`** (`GET`, `POST`) – panel moderatora rejonu (usuwanie fałszywych ustawek, nadawanie roli moderatora, banowanie/odbanowywanie kont; dla pozostałych `403`) (`ModerationController::index`, `handleAction`).
- **`/faq`** (`GET`) – publiczna pomoc, zasady fair-play i regulamin boiska (`DefaultController::faq`).
- **Obsługa `403` / `404`** – brak uprawnień (`forbidden.html.php`) oraz nieistniejące trasy (`not-found.html.php`).

---

## 📁 Struktura katalogów

```text
.
├── docker/                    # Konfiguracja środowiska kontenerowego (Nginx, PHP, Postgres)
├── public/                    # Document root serwera WWW
│   ├── css/style.css          # Style CSS, zmienne motywów, Mobile-First i RWD
│   ├── js/                    # Skrypty JS (theme, auth-login, auth-register, settings, locker-room, game-details, region-*, game-create-*)
│   ├── views/                 # Szablony widoków (*.html.php)
│   │   └── components/        # Współdzielone komponenty (nav.html.php)
│   └── index.php              # Front Controller i rejestracja tras
├── src/
│   ├── controllers/           # Kontrolery (App, Default, Game, LockerRoom, Moderation, Profile, Region, Security, Settings)
│   ├── Model/                 # Modele domenowe (Game, GameParticipant, Pitch, Sticker, User, UserSettings)
│   ├── Repository/            # Repozytoria PDO dla PostgreSQL
│   ├── Service/               # Serwisy aplikacyjne (AuthService)
│   ├── Database.php           # Konektor PDO (PostgreSQL)
│   └── Routing.php            # Silnik routingu z leniwymi fabrykami DI
├── .env                       # Zmienne środowiskowe (hasła, porty)
├── composer.json              # Konfiguracja autoloadera PSR-4
├── docker-compose.yaml        # Definicja kontenerów i usług
├── AGENTS.md                  # Wytyczne architektoniczne, konwencje i plan dalszych prac
└── readme.md                  # Dokumentacja projektu
```

---

## 💻 Przydatne polecenia deweloperskie

```bash
# Sprawdzenie statusu kontenerów
docker compose ps

# Podgląd logów w czasie rzeczywistym
docker compose logs -f

# Przebudowanie autoloadera Composera po dodaniu nowej klasy
docker compose exec php composer dump-autoload

# Zatrzymanie środowiska
docker compose down
```
