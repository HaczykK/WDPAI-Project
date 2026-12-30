# AGENTS.md

Ten plik jest przewodnikiem dla agentow AI pracujacych w tym repozytorium. Przed wprowadzeniem zmian przeczytaj go razem z `readme.md` i sprawdz aktualny stan kodu. Nie zakladaj, ze opisana funkcja istnieje, dopoki nie potwierdzisz tego w plikach projektu.

## Cel projektu

To edukacyjna aplikacja webowa „DoGrywka” (organizacja lokalnych ustawek sportowych, rezerwacji boisk/orlikow oraz zrzutek na obiekty) napisana w czystym PHP 8.3. Korzysta z lekkiej, samodzielnie zaimplementowanej architektury MVC, bez frameworka PHP. Aplikacja dziala w kontenerach Nginx, PHP-FPM i PostgreSQL uruchamianych przez Docker Compose.

Aktualnie aplikacja obsluguje nastepujace trasy (z pelna autentykacja sesyjna przez `AuthService`, zapisem/odczytem w PostgreSQL, wzorcem PRG `303` z whitelista kodow `?status=`/`?error=`, kontrola rol `player`/`moderator`, wlasnoscia ustawki `organizer_id`, dynamiczna walidacja JS oraz asynchronicznym `fetch()` JSON API `GET`/`POST`; jedynie `/forgot-password` czeka jeszcze na wysylke maila przez Mailpit w Etapie 6):

- `/` oraz `/login` (`GET`, `POST`) – logowanie z `password_verify()`, dynamiczna walidacja JS (`auth-login.js`), sesja i blokada zbanowanych kont (`SecurityController::login`),
- `/logout` (`POST`) – wylogowanie, czyszczenie sesji i przekierowanie PRG (`SecurityController::logout`),
- `/register` (`GET`, `POST`) – rejestracja z `password_hash()`, dynamiczna walidacja JS + wskaznik sily hasla (`auth-register.js`), domyslnymi `user_settings` i powitalna vlepka `#01` w transakcji (`SecurityController::register`),
- `/forgot-password` (`GET`, `POST`) – formularz odzyskiwania hasla z walidacja adresu e-mail (`SecurityController::forgotPassword`),
- `/home` (`GET`) – strona glowna / baza zalogowanego gracza z vlepkami i lista ustawek (`DefaultController::index`),
- `/region` (`GET`) oraz `/api/games` (`GET` JSON) – wyszukiwarka spotow, panel dodatkowych filtrow (`0 PLN`, wolne miejsca, promien radaru z `/settings`), filtry dyscyplin, mobilne zakladki `MAPA`/`LISTA`, interaktywna mapa OpenStreetMap/Leaflet z okregiem radaru i geolokalizacja oraz asynchroniczne odswiezanie przez `fetch()` (`RegionController::show`, `apiGames`),
- `/locker-room` (`GET`, `POST`) oraz `/api/locker-room/payment` (`POST` JSON) – szatnia aktywnych ustawek gracza (przelacznik gierek, zrzutka BLIK, asynchroniczne rozliczanie wplat przez organizatora ustawki lub moderatora przez `fetch()`, lista skladu, lawka rezerwowych, regulamin) (`LockerRoomController::show`, `handleAction`, `apiTogglePayment`),
- `/profile` (`GET`, `POST`) – profil gracza, edycja nicku i notatki ze skladu (`bio`) oraz Sciana Slaw z vlepkami (`ProfileController::show`, `update`),
- `/settings` (`GET`, `POST`) – preferencje uzytkownika, suwak zasiegu i numer BLIK (`SettingsController::show`, `update`),
- `/game-create` (`GET`, `POST`) – kreator nowej ustawki z dynamiczna walidacja JS, auto-kalkulatorem zrzutki, mini-mapa Leaflet i geokodowaniem adresu Nominatim (`GameController::create`, `store`),
- `/game/{id}` (`GET`), `/game/{id}/join` (`POST`), `/api/games/{id}/join` (`POST` JSON) oraz `/game/{id}/delete` (`POST`) – szczegoly ustawki, sklad, asynchroniczne dolaczanie/wypisywanie przez `fetch()` oraz odwolywanie/usuwanie przez organizatora ustawki lub moderatora (`GameController::show`, `join`, `apiJoin`, `delete`),
- `/moderation` (`GET`, `POST`) – panel moderatora rejonu (dostepny wylacznie dla roli `moderator`, dla pozostalych `403 Forbidden`): przeglad i usuwanie wszystkich ustawek (w tym prywatnych), nadawanie roli moderatora oraz banowanie/odbanowywanie kont (`ModerationController::index`, `handleAction`),
- `/faq` (`GET`) – publiczna strona pomocy, zasad fair-play i regulaminu boiska (`DefaultController::faq`),
- odpowiedzi `403` (`AppController::renderForbidden`, `forbidden.html.php`), `404` (`DefaultController::notFound`, `not-found.html.php`) oraz odpowiedzi JSON API (`AppController::json`, `jsonError`, `readJsonBody`, `requireApiUser`).

## Stack technologiczny

- PHP 8.3 z `declare(strict_types=1)`
- Composer i autoloading PSR-4 (`App\` -> `src/`, `App\Controller\` -> `src/controllers/`)
- Nginx jako serwer HTTP (reverse proxy i serwowanie plikow statycznych)
- PHP-FPM (Alpine) do wykonywania kodu PHP
- PostgreSQL 16 jako relacyjna baza danych (docelowo przez PDO `pdo_pgsql`)
- Docker oraz Docker Compose (uslugi: `server`, `php`, `db`, `mailpit`, `pgadmin-wdpai`, `ollama`)
- HTML5 i CSS3 bez frameworka UI (wlasny design system, dark/light mode, mobile-first, zmienne CSS w `:root` i `html[data-theme="dark"]`, Flexbox, CSS Grid)
- Czysty JavaScript (ES6+) + lekka biblioteka **Leaflet.js (1.9.4)** z darmowymi kafelkami **OpenStreetMap** i geokodowaniem **Nominatim** wylacznie do obslugi map (`region-map.js`, `game-create-map.js`)

## Struktura katalogow

```text
.
├── docker/
│   ├── db/                    # obraz PostgreSQL, 01-schema.sql i 02-seed.sql
│   ├── nginx/                 # obraz i konfiguracja Nginx (nginx.conf)
│   └── php/                   # obraz PHP-FPM (rozszerzenia: pdo_pgsql, gd itp.)
├── public/                    # jedyny publicznie dostepny katalog (document root)
│   ├── css/style.css          # globalne style, zmienne motywów i RWD
│   ├── js/                    # skrypty frontendowe (theme.js, auth-login.js, auth-register.js, settings.js, locker-room.js, game-details.js, region-map.js, region-filters.js, game-create.js, game-create-map.js)
│   ├── index.php              # front controller i definicje tras
│   └── views/                 # szablony widokow (*.html.php) oraz components/nav.html.php
├── src/
│   ├── controllers/           # kontrolery (AppController, DefaultController, GameController, LockerRoomController, ModerationController, ProfileController, RegionController, SecurityController, SettingsController)
│   ├── Model/                 # modele domenowe (Game, GameParticipant, Pitch, Sticker, User, UserSettings)
│   ├── Repository/            # repozytoria PDO (GameRepository, GameParticipantRepository, PitchRepository, StickerRepository, UserRepository, UserSettingsRepository)
│   ├── Service/               # serwisy aplikacyjne (AuthService - sesja PHP, odczyt zalogowanego gracza, ochrona tras)
│   ├── Database.php           # konektor PDO (App\Database::connect) dla PostgreSQL
│   └── Routing.php            # rejestracja i obsluga tras (z leniwymi fabrykami DI)
├── .env                       # konfiguracja zmiennych srodowiskowych i portow
├── composer.json              # konfiguracja autoloadingu PSR-4
├── docker-compose.yaml        # definicje kontenerow i uslug
└── readme.md                  # dokumentacja projektu
```

Nie umieszczaj logiki aplikacji ani danych wrazliwych w `public/`. Ten katalog jest document rootem Nginx i sluzy tylko jako punkt wejscia oraz miejsce na widoki i zasoby publiczne (CSS, JS, grafiki).

## Architektura MVC

Projekt stosuje uproszczony przeplyw MVC:

```text
przegladarka
    -> Nginx (:8080)
    -> public/index.php
    -> Routing
    -> Controller
    -> Model / Repozytorium (PostgreSQL PDO)
    -> View lub odpowiedz JSON (`AppController::json`)
    -> odpowiedz HTML, JSON albo przekierowanie PRG (303) po POST
```

### Front Controller

`public/index.php` jest jedynym punktem wejscia aplikacji. Laduje autoloader Composera, definiuje leniwy provider polaczenia `Database::connect()` oraz fabryki kontrolerow z repozytoriami, rejestruje trasy, przekazuje metode HTTP i URI do routera oraz uruchamia widok 404, gdy zadna trasa nie pasuje.

Nowe trasy dodawaj w tym pliku w postaci:

```php
$routing->get('/game-create', GameController::class, 'create');
$routing->post('/game-create', GameController::class, 'store');
```

### Router

`src/Routing.php` laczy metode HTTP i sciezke URL z publiczna metoda kontrolera. Parametry zapisane w klamrach jako `{param}` sa zamieniane na wyrazenie regularne dopasowujace cyfry (`\d+`), konwertowane na `int` i przekazywane do akcji kontrolera przez argumenty. Obsluguje leniwe fabryki kontrolerow (`registerFactory` / konstruktor oraz opcjonalny 4. argument w `get()`/`post()`), dzieki czemu trasy statyczne (`/faq`, `404`) nie otwieraja polaczenia z PostgreSQL.

Przyklad: `/game/{id}` wywoluje `GameController::show(int $id)`.

Router obsluguje obecnie metody GET i POST. Nie dodawaj logiki biznesowej do routera.

### Controller

Kontrolery znajduja sie w `src/controllers/`, uzywaja przestrzeni nazw `App\Controller` i dziedzicza po `AppController`. Ich zadaniem jest:

- odebranie i walidacja danych wejsciowych,
- wywolanie modelu lub serwisu / repozytorium,
- przygotowanie danych dla widoku (w tym `$activeNav` dla `nav.html.php`),
- wybranie szablonu przez `$this->render('nazwa-widoku', $dane)` albo przekierowanie po poprawnym `POST`.

Kontroler powinien byc cienki. Nie umieszczaj w nim zapytan SQL, HTML ani stylow CSS.

### Model

Warstwa schematu PostgreSQL (`docker/db/01-schema.sql`, `docker/db/02-seed.sql`), konektor `src/Database.php` (`App\Database::connect(): PDO`), serwis sesji `src/Service/AuthService.php` oraz modele (`src/Model/`) i repozytoria (`src/Repository/`) sa zaimplementowane i podpiete pod wszystkie trasy aplikacyjne. Gdy funkcja wymaga trwalego przechowywania danych:

- korzystaj z bazy PostgreSQL przez PDO (`pdo_pgsql`) i istniejacy konektor `src/Database.php` (`connect(): PDO` zasilany zmiennymi `.env` przekazanymi do `php` w `docker-compose.yaml`),
- wydziel dedykowane klasy modelu (`src/Model/`) i repozytorium (`src/Repository/`), wstrzykujac zaleznosci z `public/index.php` zamiast tworzyc `Database` lub pisac zapytania SQL w kontrolerze,
- zawsze stosuj natywne prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`).

Dla nowych klas zgodnych z mapowaniem `App\` w Composerze preferuj katalogi i nazwy klas o zgodnej wielkosci liter, np.:

```text
src/Database.php                   -> App\Database
src/Model/Game.php                 -> App\Model\Game
src/Repository/GameRepository.php  -> App\Repository\GameRepository
```

Po dodaniu lub przeniesieniu klas odswiez autoloader poleceniem `composer dump-autoload`.

### View

Widoki znajduja sie w `public/views/` i maja nazwy `*.html.php`. `AppController::render()` przekazuje do nich dane jako zmienne przy uzyciu `extract(..., EXTR_SKIP)`.

Widoki odpowiadaja za prezentacje. Dozwolone sa w nich proste instrukcje warunkowe i petle, ale nie logika biznesowa, dostep do bazy ani obsluga routingu. Pliki CSS i JS podpinaj z parametrem `filemtime(...)`, aby unikac problemow z cache przegladarki.

Kazda wartosc pochodzaca od uzytkownika lub z bazy musi byc escapowana w kontekscie HTML:

```php
<?= htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8') ?>
```

## Konwencje implementacji

- Zachowuj `declare(strict_types=1)` we wszystkich nowych plikach PHP.
- Zakres domeny: aplikacja skupia sie wylacznie na organizacji ustawek, rezerwacjach boisk/orlikow, zrzutkach na obiekty, obecnosci i frekwencji. NIE zbieramy ani nie modelujemy danych z samego przebiegu meczu (liczba bramek, strzelcy, faule, kartki, asysty). Vlepki i odznaki nagradzaja wylacznie obecnosc, punktualnosc, rozliczenia zrzutek i organizacje (np. Staly Bywalec, Czyste Konto za zrzutki, Ratownik Skladu, Gospodarz, Nocna Mara, Blokowy Klasyk).
- Lokalizacja danych testowych: utrzymuj spojne przykladowe dane dla **Krakowa** (okolice ul. Reymonta, Parku Jordana, Blon, Krowodrzy).
- Uzywaj deklaracji typow parametrow, zwracanych wartosci i wlasciwosci.
- Nazwy klas zapisuj w `PascalCase`, metod i zmiennych w `camelCase`, a plikow widokow, JS i tras URL w `kebab-case` po angielsku (`locker-room.html.php`, `/locker-room`, `/region`).
- Nazwy techniczne w kodzie zapisuj po angielsku; tekst interfejsu i domeny (vlepki, ustawki, rejon, szatnia) po polsku.
- Jeden kontroler powinien obslugiwac jeden spojny obszar aplikacji (np. `GameController`, `SecurityController`, `LockerRoomController`).
- Dane przekazuj do widoku jawnie w tablicy drugiego argumentu `render()`.
- Nie tworz globalnego stanu i nie uzywaj `$_GET`, `$_POST`, `$_SESSION` ani `$_SERVER` poza warstwa wejscia/kontrolerem, jezeli dane mozna przekazac jako argument.
- Nie dodawaj frameworka PHP (Laravel, Symfony) ani bibliotek UI (Bootstrap, Tailwind, React, Vue) bez wyraznej zgody uzytkownika. Do map uzywamy wylacznie istniejacego Leaflet.js + OpenStreetMap/Nominatim.
- Style CSS organizuj w `public/css/style.css` z uzyciem zmiennych z `:root` i `html[data-theme="dark"]`, zasad Mobile-First oraz obowiazkowego stanu `:focus-visible`.
- Sekrety umieszczaj w `.env`; nigdy nie commituj hasel, tokenow ani danych dostepowych.
- Nie edytuj `vendor/` recznie.
- Zachowuj zakres zadania i nie zmieniaj niezwiazanych plikow.

## Plan dalszych prac

Wszystkie glowne widoki (RWD Mobile/Desktop, motyw Dark/Light, WCAG), mapy Leaflet/OSM oraz bazowa obsluga `GET`/`POST` z walidacja na mockowanych danych sa juz ukonczone. Kolejne etapy realizuj stopniowo, w **malych krokach pod osobne, atomowe commity** (uzytkownik sam testuje w przegladarce i wykonuje `git commit`):

1. **Drobne porzadki *(ukonczone)*:**
   - ostylowanie `public/views/not-found.html.php` pod design system i motyw Dark/Light,
   - usuniecie nieuzywanego `public/views/projects.html.php`,
   - dodanie lekkich widokow dla linkow `/faq` oraz `/forgot-password` (z walidacja `POST`).
2. **Baza danych PostgreSQL, schemat i polaczenie PDO *(ukonczone)*:**
   - znormalizowany (1NF, 2NF, 3NF) schemat 7 tabel w `docker/db/01-schema.sql` (`users`, `user_settings` w relacji `1:1`, `pitches`, `games`, `game_participants`, `stickers`, `user_stickers`),
   - idempotentne dane startowe dla Krakowa w `docker/db/02-seed.sql` (12 graczy z hashami `pgcrypto`, 12 rekordow ustawien, 6 obiektow sportowych, 5 ustawek z uczestnikami i 6 vlepek),
   - klasa `src/Database.php` (`App\Database::connect(): PDO`) laczaca sie przez `pdo_pgsql` ze zmiennych `.env` oraz `healthcheck` i trwaly wolumen `pg-data` w `docker-compose.yaml`.
3. **Modele, Repozytoria (DAO), CRUD i wzorzec PRG *(ukonczone)*:**
   - modele w `src/Model/` (`User`, `UserSettings`, `Pitch`, `Game`, `GameParticipant`, `Sticker`),
   - leniwe wstrzykiwanie zaleznosci w `src/Routing.php` i `public/index.php` (kompozycja `Database -> Repository -> Controller` przez domkniecia bez otwierania polaczenia na trasach statycznych),
   - repozytoria w `src/Repository/` (`PitchRepository`, `GameRepository`, `GameParticipantRepository`, `UserRepository`, `UserSettingsRepository`, `StickerRepository`),
   - podpiecie realnych danych z bazy pod `/home`, `/region`, `/game/{id}`, `/game/{id}/join`, `/game-create`, `/locker-room`, `/profile`, `/settings` oraz przekierowania PRG (`303 See Other`) z whitelista kodow `?status=` / `?error=` (z tymczasowym graczem startowym `Kamil_10` do czasu Etapu 4).
4. **Autentykacja, sesje i role *(ukonczone)*:**
   - serwis sesji `src/Service/AuthService.php` z leniwym wstrzykiwaniem DI, `session_regenerate_id(true)` przy logowaniu oraz natychmiastowym wylogowaniem zbanowanych kont,
   - transakcyjna rejestracja (`POST /register`) z `password_hash()`, domyslnymi `user_settings` i powitalna vlepka `#01`, logowanie (`POST /login` z `password_verify()`), wylogowanie (`POST /logout`) oraz edycja profilu (`POST /profile`: nick i `bio`),
   - ochrona wszystkich prywatnych tras przed niezalogowanymi (redirect PRG `303` na `/login?error=auth_required`), przy zachowaniu publicznych tras bez polaczenia z baza (`/faq`, `404`),
   - model rol `player` + `moderator` (RBAC) oraz wlasnosc ustawki (`games.organizer_id`): widok `403 Forbidden` (`forbidden.html.php`), rozliczanie zrzutek BLIK w Szatni i usuwanie ustawki (`POST /game/{id}/delete`) dla organizatora lub moderatora oraz panel moderatora `/moderation` (usuwanie wszystkich ustawek, nadawanie roli moderatora, banowanie/odbanowywanie kont przez `users.is_banned`).
5. **Dynamiczna walidacja JS oraz `fetch` API (JSON) *(ukonczone)*:**
   - wspolne style CSS walidacji pol, wskaznika sily hasla i stanow ladowania (`public/css/style.css`),
   - dynamiczna walidacja formularzy po stronie klienta (`auth-login.js`, `auth-register.js` z paskiem sily hasla, rozszerzony `game-create.js`) z komunikatami pod polami, `aria-invalid`/`aria-describedby` i manipulacja DOM,
   - helpery JSON w `AppController` (`json`, `jsonError`, `readJsonBody`, `requireApiUser`) oraz `AuthService::wasLoggedOutBecauseBanned()` zwracajace `401`/`403` JSON zamiast przekierowania `303`,
   - endpointy JSON z `fetch()` bez pelnego przeladowania strony (ze stanem ladowania, obsluga kodow HTTP i bledow oraz zachowanym fallbackiem formularzy):
     - `GET /api/games` (`RegionController::apiGames`, rozszerzony `GameRepository::findUpcomingPublic`) pod mape, „Spot dnia”, liste kafelkow, liczniki, filtry (`free`, `available`, `within_radius`, `radius`, `lat`, `lng`),
     - `POST /api/locker-room/payment` (`LockerRoomController::apiTogglePayment` + `locker-room.js`) do asynchronicznego rozliczania wplat BLIK przez organizatora lub moderatora,
     - `POST /api/games/{id}/join` (`GameController::apiJoin` + `game-details.js`) do asynchronicznego dolaczania i wypisywania ze skladu/lawki w `/game/{id}`,
   - usprawnienia UX w `/region`: klikniecie pina zostaje na mapie z otwartym popupem i linkiem „Szczegoly / Dolacz” (bez scrollowania strony w dol), rozwijany panel filtrow przy wyszukiwarce (`0 PLN`, wolne miejsca, promien radaru + „Wyczysc filtry”), przelacznik zakladek `MAPA` / `LISTA` i wieksza mapa na telefonie, okrag radaru `L.circle` zgodny z `/settings` oraz zapamietywanie pozycji GPS w `sessionStorage`.
6. **Bezpieczenstwo (25/25 Security Bingo), prywatne lobby z haslem, 2FA, Google OAuth, uslugi dodatkowe i porzadki architektoniczne *(kolejny etap)*:**
   - **Prywatne lobby (`visibility = 'private'`) na mapie + haslo/kod dostepu *(ustalone z uzytkownikiem na poczatek Etapu 6)*:**
     - dodanie kolumny `join_code_hash` w tabeli `games` (`docker/db/01-schema.sql` + instrukcja `ALTER TABLE` dla istniejacej bazy), aktualizacja modelu `Game` i `GameRepository`,
     - pole hasla/kodu w `/game-create` po wyborze „Zamkniete lobby” (walidacja JS + backend, zapis wylacznie jako hash `password_hash()`, nigdy plaintext),
     - wyswietlanie zamknietych ustawek na mapie i liscie `/region` z wyraznym oznaczeniem `🔒 PRYWATNE` (aby bylo widac zajete boisko i by znajomi mogli znalezc ustawke na mapie),
     - weryfikacja hasla przez `password_verify()` przy dolaczaniu w `/game/{id}` (zarowno PRG `POST /game/{id}/join`, jak i JSON `POST /api/games/{id}/join`; organizator i moderator omijaja wymog hasla) oraz przycisk „Kopiuj link zaproszenia” na `/game/{id}`,
   - **Pelne Security Bingo (25/25) i wyzwalacz/widok SQL:**
     - tokeny CSRF we wszystkich formularzach `POST` (w tym `/login`, `/register`, B2/C2) oraz zadaniach `fetch()` `POST` (`/api/...`),
     - limit prob logowania z blokada czasowa (np. 5 nieudanych prob / 15 min -> HTTP `429`, A4) polaczony z logowaniem nieudanych prob logowania do audytu (login, IP, czas, powod — bez hasel!, E5) w tabeli `login_attempts`,
     - brak stack trace / surowych bledow na produkcji (E4): globalny `set_exception_handler` w `public/index.php`, przyjazny widok `500` (oraz `500` JSON dla `/api/...`), `display_errors = Off` przy `APP_ENV=production`,
     - uzupelnienia walidacji i danych: `UserRepository` jako wspoldzielona instancja / singleton w DI (D1), gorne limity dlugosci wejscia (`email`/`login` <= 254, `password` <= 128, D2), walidacja zlozonosci hasla po stronie serwera (min. 8 znakow + mala/wielka litera + cyfra, B4), minimalny zestaw kolumn usera z bazy — niepobieranie `password_hash` w zapytaniach list/ustawek poza logowaniem (C5), sensowne kody HTTP (`400`/`401`/`422`/`429`) rowniez przy bledach formularzy auth (A5), wsparcie `X-Forwarded-Proto` dla flagi cookie `Secure` (D3) oraz wymuszenie HTTPS na `/login` i `/register` przez `APP_FORCE_HTTPS=true` na produkcji (E1),
     - dedykowany wyzwalacz lub widok SQL w `docker/db/01-schema.sql`,
   - **Wysylka e-maili (SMTP / PHPMailer + Mailpit) oraz dwustopniowe logowanie (2FA kodem e-mail):**
     - konfiguracja SMTP w `.env` i podglad w Mailpit (`http://localhost:8025`), mail powitalny po rejestracji oraz dzialajacy reset hasla w `/forgot-password` (jednorazowy token z czasem wygasniecia),
     - opcjonalne **2FA kodem 6-cyfrowym na e-mail** wlaczone przelacznikiem w `/settings` (kolumna np. `two_factor_enabled` + tabela kodow z hashem kodu, czasem wygasniecia 10 min i limitem prob; po `/login` tymczasowy stan `pending_2fa_user_id` bez pelnego zalogowania, weryfikacja na `/login/verify`, uniewaznienie kodu i `session_regenerate_id(true)`),
   - **Logowanie przez Google (OAuth 2.0) + usuniecie przycisku Apple:**
     - usuniecie nieaktywnego przycisku Apple z `login.html.php` i `register.html.php`,
     - prawdziwy przeplyw Google OAuth 2.0 (`GET /auth/google` z losowym `state` w sesji -> `GET /auth/google/callback`, kolumna `google_id` w `users`, konfiguracja `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` w `.env`, automatyczne logowanie lub rejestracja z domyslnymi ustawieniami i powitalna vlepka `#01`),
   - **Bezpieczny upload zdjecia profilowego:**
     - walidacja rozmiaru, rzeczywistego MIME (`finfo`) i rozszerzenia, unikalna nazwa pliku, zapis w dedykowanym katalogu uploadow, sciezka wzgledna w `users.avatar_path` i wyswietlanie avatara w profilu/naglowku,
   - **Zadanie cykliczne CRON:**
     - np. wysylka przypomnien o nadchodzacych ustawkach lub porzadkowanie wygaslych tokenow/kodow 2FA/`login_attempts` z logowaniem wynikow i odpornoscia na ponowienie,
   - **Porzadki architektoniczne i Docker:**
     - eliminacja powtorzen w szablonach (wspolne komponenty `head` / `footer`) i helperach, dodanie bezpiecznego `.env.example` oraz dopracowanie `docker-compose.yaml` / `Dockerfile` pod powtarzalne uruchomienie na czystym srodowisku (bez wymogu GPU dla `ollama`, z gotowym autoloaderem Composera).
7. **Tlumaczenia (PL/EN), testy jednostkowe, finalizacja i wdrozenie:**
   - obsluga jezyka polskiego i angielskiego (wydzielony mechanizm/katalog tlumaczen obejmujacy rowniez walidacje i komunikaty bledow),
   - uruchamialne, izolowane testy jednostkowe dla istotnej logiki backendu (przypadki poprawne i bledne) z udokumentowanym poleceniem uruchomienia,
   - koncowy audyt WCAG (raport Lighthouse / axe / WAVE z data, wynikiem, zrzutem i opisem poprawek w `readme.md`),
   - rozbudowa `readme.md` (diagram ERD w Mermaid `erDiagram`, opis architektury i przeplywu, dane kont demo, realne zrzuty ekranu, tabela Security Bingo z dowodami, instrukcja testow i aktualny eksport `.sql`),
   - wdrozenie publiczne (deploy z galezi `main` z baza, uploadami i konfiguracja srodowiskowa) oraz link i krotki opis wdrozenia w `readme.md`.

## Uruchamianie projektu

```bash
docker compose up --build -d
```

Szybki start tylko pod Nginx + PHP (przed etapem bazy):

```bash
docker compose up -d server php
```

Aplikacja jest domyslnie dostepna pod `http://localhost:8080`. Port mozna zmienic przez zmienna `APP_PORT` w `.env`.

Uslugi towarzyszace w srodowisku:
- **pgAdmin**: `http://localhost:5050`
- **Mailpit**: `http://localhost:8025`
- **PostgreSQL**: port `5433` (domyslna baza `wdpai_db`, uzytkownik `wdpai_user`)

Przydatne polecenia:

```bash
docker compose ps
docker compose logs -f
docker compose exec php php -l src/Routing.php
docker compose exec php composer dump-autoload
docker compose down
```

Jesli katalog `vendor/` nie istnieje lub zaktualizowano `composer.json`, zainstaluj zaleznosci:

```bash
docker compose exec php composer install
```

## Weryfikacja zmian

W projekcie nie ma obecnie skonfigurowanego zestawu testow automatycznych ani narzedzia do formatowania. Po zmianie:

- uruchom `php -l` dla kazdego zmienionego pliku PHP,
- sprawdz `composer dump-autoload`, jezeli zmieniales klasy lub namespace,
- uruchom kontenery i sprawdz zmienione endpointy w przegladarce,
- sprawdz przypadek poprawny, bledne dane oraz nieistniejaca trase (404),
- upewnij sie, ze logi `docker compose logs` nie zawieraja nowych bledow (PHP Fatal, PDOException, Nginx 502),
- nie twierdz, ze testy przeszly, jezeli ich faktycznie nie uruchomiono.

## Zasady dla agentow AI

- Najpierw przeczytaj pliki bezposrednio zwiazane z zadaniem i potwierdz aktualna implementacje.
- Przed edycja sprawdz `git status`; zachowaj zmiany uzytkownika i nie cofaj ich.
- **Tryb pracy krok po kroku (atomowe, bardzo drobne commity):**
  - Przed rozpoczeciem wiekszego etapu najpierw zaproponuj liste malych, pojedynczych commitow i ustal kolejnosc z uzytkownikiem (bez edycji kodu w tym kroku).
  - Realizuj **wylacznie jeden maly krok (pod jeden commit) naraz** — nigdy nie implementuj calego punktu z planu ani wielu klas/widokow w jednej odpowiedzi. Po kazdym kroku zatrzymaj sie, podaj instrukcje testu i gotowa propozycje `git commit`, czekajac na sygnal do przejscia dalej.
  - Rozbijaj zadania maksymalnie drobno wedlug warstwy:
    - **Widoki i UI:** osobno kontroler/HTML, CSS mobile, CSS desktop, JS, logika `POST`.
    - **Baza danych:** osobno konektor `Database.php`, osobno tworzenie kolejnych tabel w `init.sql` (np. po 1–2 tabele), osobno dane startowe (seed).
    - **Backend (Modele, Repozytoria, Auth):** maksymalnie jedna klasa modelu, jedno repozytorium (lub wydzielona metoda) albo podpiecie/akcja jednej trasy na commit (np. osobno `register`, `login`, `logout`, osobno ochrona tras, osobno podpiecie kazdego kolejnego widoku pod baze i PRG).
    - **JS, API i uslugi:** osobno walidacja dla kazdego formularza, osobno pojedynczy endpoint JSON, osobno obsluga `fetch()`, osobno kazdy mechanizm bezpieczenstwa (CSRF, upload, Mailpit).
- Realizuj kolejne etapy po kolei zgodnie z planem prac i nie wprowadzaj warstwy bazy danych bez wyraznej decyzji uzytkownika.
- Utrzymuj rozdzial odpowiedzialnosci MVC.
- Jesli wymaganie jest niejednoznaczne, wybierz rozwiazanie zgodne z istniejacymi wzorcami; pytaj tylko wtedy, gdy wybor istotnie zmieni zachowanie aplikacji.
- Po zakonczeniu opisz zmienione pliki, kroki weryfikacji oraz propozycje commita.
