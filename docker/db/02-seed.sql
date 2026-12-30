-- Dane startowe DoGrywka (seed dla Krakowa)

CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- 1. Użytkownicy testowi (hasło startowe: DoGrywka123!)
INSERT INTO users (nickname, email, password_hash, role, level, xp, bio)
VALUES
    (
        'Kamil_10',
        'kamil@dogrywka.krakow.pl',
        crypt('DoGrywka123!', gen_salt('bf', 10)),
        'player',
        7,
        840,
        'Klucze do furtki zawsze w kieszeni, zapasowe getry w bagażniku. Zbiórka 15 minut przed gwizdkiem.'
    ),
    (
        'Seba_Kapitan',
        'seba@dogrywka.krakow.pl',
        crypt('DoGrywka123!', gen_salt('bf', 10)),
        'player',
        9,
        1120,
        'Ogarniam rezerwacje Orlika przy Reymonta oraz zrzutki BLIK.'
    ),
    (
        'Mlody_Koks',
        'moderator@dogrywka.krakow.pl',
        crypt('DoGrywka123!', gen_salt('bf', 10)),
        'moderator',
        11,
        1450,
        'Dbam o porządek w ogłoszeniach i terminowość zbiórek na Rejonie 04.'
    ),
    (
        'Kacper_Orlik',
        'kacper@dogrywka.krakow.pl',
        crypt('DoGrywka123!', gen_salt('bf', 10)),
        'player',
        8,
        960,
        'Streetball 3x3 w Parku Jordana po pracy.'
    ),
    (
        'Mateusz_L89',
        'mateusz@dogrywka.krakow.pl',
        crypt('DoGrywka123!', gen_salt('bf', 10)),
        'player',
        8,
        910,
        'Siatkówka halowa przy Błoniach, zawsze z zapasem piłek.'
    ),
    (
        'Piotrek_Turbo',
        'piotrek@dogrywka.krakow.pl',
        crypt('DoGrywka123!', gen_salt('bf', 10)),
        'player',
        6,
        690,
        NULL
    ),
    (
        'Bartas_Def',
        'bartas@dogrywka.krakow.pl',
        crypt('DoGrywka123!', gen_salt('bf', 10)),
        'player',
        5,
        540,
        NULL
    ),
    (
        'Wojtek_Snajper',
        'wojtek@dogrywka.krakow.pl',
        crypt('DoGrywka123!', gen_salt('bf', 10)),
        'player',
        5,
        510,
        NULL
    ),
    (
        'Chudi_Street',
        'chudi@dogrywka.krakow.pl',
        crypt('DoGrywka123!', gen_salt('bf', 10)),
        'player',
        4,
        420,
        NULL
    ),
    (
        'Tomek_Wariat',
        'tomek@dogrywka.krakow.pl',
        crypt('DoGrywka123!', gen_salt('bf', 10)),
        'player',
        6,
        710,
        'Wbijam na zastępstwo nawet 15 minut przed startem.'
    ),
    (
        'Krystian_Bramka',
        'krystian@dogrywka.krakow.pl',
        crypt('DoGrywka123!', gen_salt('bf', 10)),
        'player',
        4,
        380,
        NULL
    ),
    (
        'Ola_Siatka',
        'ola@dogrywka.krakow.pl',
        crypt('DoGrywka123!', gen_salt('bf', 10)),
        'player',
        7,
        805,
        NULL
    )
ON CONFLICT (email) DO NOTHING;

-- 2. Ustawienia użytkowników (relacja 1:1)
INSERT INTO user_settings (
    user_id,
    city,
    district,
    sector,
    search_radius,
    profile_visibility,
    blik_number
)
SELECT
    u.id,
    v.city,
    v.district,
    v.sector,
    v.search_radius,
    v.profile_visibility,
    v.blik_number
FROM (
    VALUES
        ('Kamil_10', 'Kraków', 'Krowodrza / Błonia', 'Rejon 04', 3, 'public', '504 123 987'),
        ('Seba_Kapitan', 'Kraków', 'ul. Reymonta / Krowodrza', 'Rejon 04', 5, 'public', '601 982 344'),
        ('Mlody_Koks', 'Kraków', 'Krowodrza / Błonia', 'Rejon 04', 8, 'public', '602 440 118'),
        ('Kacper_Orlik', 'Kraków', 'Park Jordana', 'Rejon 04', 4, 'public', '509 311 204'),
        ('Mateusz_L89', 'Kraków', 'Błonia / Zwierzyniec', 'Rejon 04', 5, 'public', '512 778 901'),
        ('Piotrek_Turbo', 'Kraków', 'Krowodrza', 'Rejon 04', 3, 'public', '503 884 112'),
        ('Bartas_Def', 'Kraków', 'ul. Reymonta', 'Rejon 04', 3, 'public', NULL),
        ('Wojtek_Snajper', 'Kraków', 'Czarnowiejska', 'Rejon 04', 4, 'public', NULL),
        ('Chudi_Street', 'Kraków', 'Krowodrza', 'Rejon 04', 3, 'squad', NULL),
        ('Tomek_Wariat', 'Kraków', 'ul. Lea', 'Rejon 04', 5, 'public', '515 229 730'),
        ('Krystian_Bramka', 'Kraków', 'Błonia', 'Rejon 04', 3, 'public', NULL),
        ('Ola_Siatka', 'Kraków', 'Zwierzyniec', 'Rejon 04', 4, 'public', '608 119 452')
) AS v (nickname, city, district, sector, search_radius, profile_visibility, blik_number)
JOIN users u ON u.nickname = v.nickname
ON CONFLICT (user_id) DO NOTHING;

-- 3. Krakowskie obiekty sportowe (1NF)
INSERT INTO pitches (
    name,
    short_label,
    sport_key,
    city,
    district,
    street_address,
    surface,
    has_lighting,
    notes,
    lat,
    lng,
    is_free
)
SELECT
    v.name,
    v.short_label,
    v.sport_key,
    v.city,
    v.district,
    v.street_address,
    v.surface,
    v.has_lighting,
    v.notes,
    v.lat,
    v.lng,
    v.is_free
FROM (
    VALUES
        (
            'Orlik przy ul. Reymonta',
            'ORLIK REYMONTA',
            'football',
            'Kraków',
            'Krowodrza',
            'ul. Reymonta 22',
            'Sztuczna trawa',
            TRUE,
            'Korki lane lub turfy',
            50.0649,
            19.9135,
            TRUE
        ),
        (
            'Park Jordana — Boisko B',
            'PARK JORDANA 3v3',
            'basketball',
            'Kraków',
            'Krowodrza',
            'al. 3 Maja / Park Jordana, Boisko B',
            'Tartan',
            FALSE,
            'Kosze z siatką łańcuchową',
            50.0616,
            19.9163,
            TRUE
        ),
        (
            'Hala Błonia',
            'HALA BŁONIA',
            'volleyball',
            'Kraków',
            'Zwierzyniec',
            'al. 3 Maja 5',
            'Parkiet halowy',
            TRUE,
            'Wymagane halówki z jasną podeszwą (non-marking)',
            50.0595,
            19.9102,
            FALSE
        ),
        (
            'Klubokawiarnia Czarnowiejska',
            'CZARNOWIEJSKA',
            'boardgames',
            'Kraków',
            'Krowodrza',
            'ul. Czarnowiejska 42',
            'Sala stolikowa',
            TRUE,
            'Duży stół na 7 osób',
            50.0668,
            19.9205,
            FALSE
        ),
        (
            'Świetlica Krowodrza',
            'KROWODRZA PING',
            'pingpong',
            'Kraków',
            'Krowodrza',
            'ul. Juliusza Lea 18',
            'Sala osiedlowa',
            TRUE,
            'Dwa pełnowymiarowe stoły do ping-ponga',
            50.0695,
            19.9175,
            FALSE
        ),
        (
            'Błonia Krakowskie — Pętla',
            'BŁONIA BIEG',
            'running',
            'Kraków',
            'Zwierzyniec',
            'al. Focha / Błonia',
            'Ścieżka asfaltowo-szutrowa',
            TRUE,
            'Pętla biegowa wokół Błoń (3,5 km)',
            50.0592,
            19.9036,
            TRUE
        )
) AS v (name, short_label, sport_key, city, district, street_address, surface, has_lighting, notes, lat, lng, is_free)
WHERE NOT EXISTS (
    SELECT 1 FROM pitches p WHERE p.name = v.name
);

-- 4. Przykładowe ustawki w Krakowie (relacje 1:N z users i pitches)
INSERT INTO games (
    organizer_id,
    pitch_id,
    title,
    sport_key,
    starts_at,
    duration_minutes,
    players_limit,
    total_cost,
    visibility,
    join_code_hash,
    description,
    equipment,
    reservation_code,
    alert_banner,
    organizer_note,
    is_featured
)
SELECT
    u.id,
    p.id,
    v.title,
    v.sport_key,
    v.starts_at,
    v.duration_minutes,
    v.players_limit,
    v.total_cost,
    v.visibility,
    v.join_code_hash,
    v.description,
    v.equipment,
    v.reservation_code,
    v.alert_banner,
    v.organizer_note,
    v.is_featured
FROM (
    VALUES
        (
            'Seba_Kapitan',
            'Orlik przy ul. Reymonta',
            'Piłka nożna 6v6 // Orlik Reymonta',
            'football',
            (CURRENT_DATE + 1 + TIME '18:00') AT TIME ZONE 'Europe/Warsaw',
            90,
            12,
            0,
            'public',
            NULL,
            'Szukamy 2 graczy do szybkiej gry 6v6 na Orliku. Poziom rekreacyjny, tempo równe, gramy na dwie bramki.',
            'Mamy piłkę meczową i 6 znaczników. Zabierz korki na sztuczną trawę lub turfy.',
            'REZERWACJA ORLIK #51204 POTWIERDZONA',
            'Oświetlenie opłacone! Zbiórka pod bramką wejściową 15 minut przed startem.',
            'Orlik darmowy z rezerwacji miejskiej – zabieramy po dwie koszulki (jasną i ciemną).',
            TRUE
        ),
        (
            'Kacper_Orlik',
            'Park Jordana — Boisko B',
            'Kosz 3v3 // Park Jordana',
            'basketball',
            (CURRENT_DATE + 2 + TIME '17:30') AT TIME ZONE 'Europe/Warsaw',
            75,
            6,
            0,
            'public',
            NULL,
            'Brakuje jednej osoby do pełnych dwóch trójek na boisku B w Parku Jordana. Gramy do 15 punktów, wygrany zostaje na placu.',
            'Piłka Spalding 3x3 na miejscu. Przydadzą się dwie koszulki (jasna i ciemna).',
            NULL,
            NULL,
            NULL,
            FALSE
        ),
        (
            'Mateusz_L89',
            'Hala Błonia',
            'Siatkówka halowa // Hala Błonia',
            'volleyball',
            (CURRENT_DATE + 3 + TIME '19:00') AT TIME ZONE 'Europe/Warsaw',
            90,
            12,
            180,
            'public',
            NULL,
            'Spokojna gierka 6 na 6 na pełnowymiarowym parkiecie. Zrzutka 15 PLN od osoby na wynajem hali.',
            'Wymagane halówki z jasną podeszwą (non-marking). Siatka i piłki Mikasa zapewnione na hali.',
            'REZERWACJA HALA #488291 POTWIERDZONA',
            'Zbiórka zamyka się 2h przed startem. Parkiet opłacony z góry na recepcji!',
            'Wysyłajcie z dopiskiem: HALA BŁONIA + NICK. Przed wejściem zamykam listę wpłat.',
            FALSE
        ),
        (
            'Kamil_10',
            'Klubokawiarnia Czarnowiejska',
            'Catan + planszówki // Czarnowiejska',
            'boardgames',
            (CURRENT_DATE + 4 + TIME '20:00') AT TIME ZONE 'Europe/Warsaw',
            120,
            7,
            70,
            'public',
            NULL,
            'Ciepła miejscówka, wolne krzesła przy dużym stole. Zrzutka na rezerwację stołu i dzbanki herbaty.',
            'Mam podstawkę Catan + dodatek Żeglarze oraz Tajniaków.',
            'STOLIK #14 REZERWACJA',
            NULL,
            'Rozliczamy się na miejscu albo BLIK-iem po grze.',
            FALSE
        ),
        (
            'Tomek_Wariat',
            'Błonia Krakowskie — Pętla',
            'Wieczorne bieganie // Pętla Błonia',
            'running',
            (CURRENT_DATE + 5 + TIME '19:30') AT TIME ZONE 'Europe/Warsaw',
            60,
            16,
            0,
            'public',
            NULL,
            'Spokojne 2 kółka wokół Błoń tempem konwersacyjnym (ok. 5:30/km). Zbiórka przy Cichym Kąciku.',
            'Zabierz czołówkę lub opaskę odblaskową.',
            NULL,
            NULL,
            NULL,
            FALSE
        ),
        (
            'Kamil_10',
            'Świetlica Krowodrza',
            'Ping-pong dla ekipy // Świetlica Krowodrza',
            'pingpong',
            (CURRENT_DATE + 2 + TIME '20:00') AT TIME ZONE 'Europe/Warsaw',
            90,
            6,
            60,
            'private',
            crypt('KROWODRZA26', gen_salt('bf', 10)),
            'Zamknięta gierka deblowa dla znajomych z bloku. Mamy dwa stoły na wyłączność — wejście na hasło od organizatora.',
            'Rakietki zapasowe i piłeczki 3-gwiazdkowe są na miejscu.',
            'SALA PING-PONG #02',
            'Wejście do lobby wyłącznie z hasłem od organizatora.',
            'Zrzutka 10 PLN za salę rozliczana BLIK-iem przed startem.',
            FALSE
        )
) AS v (
    organizer_nickname,
    pitch_name,
    title,
    sport_key,
    starts_at,
    duration_minutes,
    players_limit,
    total_cost,
    visibility,
    join_code_hash,
    description,
    equipment,
    reservation_code,
    alert_banner,
    organizer_note,
    is_featured
)
JOIN users u ON u.nickname = v.organizer_nickname
JOIN pitches p ON p.name = v.pitch_name
WHERE NOT EXISTS (
    SELECT 1 FROM games g WHERE g.title = v.title
);

-- 5. Uczestnicy ustawek i zrzutki (relacja M:N przez game_participants)
INSERT INTO game_participants (game_id, user_id, status, is_paid, note)
SELECT
    g.id,
    u.id,
    v.status,
    v.is_paid,
    v.note
FROM (
    VALUES
        -- Orlik Reymonta (10/12 w składzie, darmowy orlik)
        ('Piłka nożna 6v6 // Orlik Reymonta', 'Seba_Kapitan', 'squad', TRUE, 'Organizator • Ma piłkę i znaczniki'),
        ('Piłka nożna 6v6 // Orlik Reymonta', 'Kamil_10', 'squad', TRUE, 'Potwierdzony na zbiórce'),
        ('Piłka nożna 6v6 // Orlik Reymonta', 'Piotrek_Turbo', 'squad', TRUE, 'Potwierdzony wczoraj'),
        ('Piłka nożna 6v6 // Orlik Reymonta', 'Mateusz_L89', 'squad', TRUE, 'Potwierdzony dzisiaj'),
        ('Piłka nożna 6v6 // Orlik Reymonta', 'Bartas_Def', 'squad', TRUE, 'Potwierdzony na zbiórce'),
        ('Piłka nożna 6v6 // Orlik Reymonta', 'Wojtek_Snajper', 'squad', TRUE, 'Potwierdzony na zbiórce'),
        ('Piłka nożna 6v6 // Orlik Reymonta', 'Chudi_Street', 'squad', TRUE, 'Potwierdzony na zbiórce'),
        ('Piłka nożna 6v6 // Orlik Reymonta', 'Krystian_Bramka', 'squad', TRUE, 'Potwierdzony na zbiórce'),
        ('Piłka nożna 6v6 // Orlik Reymonta', 'Kacper_Orlik', 'squad', TRUE, 'Potwierdzony na zbiórce'),
        ('Piłka nożna 6v6 // Orlik Reymonta', 'Tomek_Wariat', 'squad', TRUE, 'Potwierdzony na zbiórce'),

        -- Park Jordana 3v3 (5/6 w składzie)
        ('Kosz 3v3 // Park Jordana', 'Kacper_Orlik', 'squad', TRUE, 'Organizator • Przynosi piłkę'),
        ('Kosz 3v3 // Park Jordana', 'Piotrek_Turbo', 'squad', TRUE, 'Potwierdzony'),
        ('Kosz 3v3 // Park Jordana', 'Bartas_Def', 'squad', TRUE, 'Potwierdzony'),
        ('Kosz 3v3 // Park Jordana', 'Wojtek_Snajper', 'squad', TRUE, 'Potwierdzony'),
        ('Kosz 3v3 // Park Jordana', 'Chudi_Street', 'squad', TRUE, 'Potwierdzony'),

        -- Hala Błonia (10/12 w składzie + 2 na ławce, zrzutka BLIK 15 PLN)
        ('Siatkówka halowa // Hala Błonia', 'Mateusz_L89', 'squad', TRUE, 'Wpłacono (Gospodarz kasy)'),
        ('Siatkówka halowa // Hala Błonia', 'Kamil_10', 'squad', TRUE, 'BLIK wczoraj o 21:40'),
        ('Siatkówka halowa // Hala Błonia', 'Ola_Siatka', 'squad', TRUE, 'BLIK • 12:10'),
        ('Siatkówka halowa // Hala Błonia', 'Seba_Kapitan', 'squad', TRUE, 'BLIK • 14:20'),
        ('Siatkówka halowa // Hala Błonia', 'Piotrek_Turbo', 'squad', TRUE, 'BLIK • Dziś 07:42'),
        ('Siatkówka halowa // Hala Błonia', 'Bartas_Def', 'squad', TRUE, 'BLIK • Dziś 10:03'),
        ('Siatkówka halowa // Hala Błonia', 'Kacper_Orlik', 'squad', TRUE, 'Gotówka przed halą'),
        ('Siatkówka halowa // Hala Błonia', 'Mlody_Koks', 'squad', TRUE, 'BLIK • Wczoraj 19:28'),
        ('Siatkówka halowa // Hala Błonia', 'Krystian_Bramka', 'squad', FALSE, 'Czeka na wpłatę BLIK (15 PLN)'),
        ('Siatkówka halowa // Hala Błonia', 'Wojtek_Snajper', 'squad', FALSE, 'Czeka na wpłatę BLIK (15 PLN)'),
        ('Siatkówka halowa // Hala Błonia', 'Tomek_Wariat', 'bench', FALSE, '1. w kolejce na ławce rezerwowych'),
        ('Siatkówka halowa // Hala Błonia', 'Chudi_Street', 'bench', FALSE, '2. w kolejce na ławce rezerwowych'),

        -- Czarnowiejska (4/7 przy stole)
        ('Catan + planszówki // Czarnowiejska', 'Kamil_10', 'squad', TRUE, 'Gospodarz stołu'),
        ('Catan + planszówki // Czarnowiejska', 'Ola_Siatka', 'squad', TRUE, 'BLIK na herbatę'),
        ('Catan + planszówki // Czarnowiejska', 'Seba_Kapitan', 'squad', TRUE, 'BLIK'),
        ('Catan + planszówki // Czarnowiejska', 'Mateusz_L89', 'squad', FALSE, 'Rozliczenie na miejscu'),

        -- Błonia bieganie (4/16)
        ('Wieczorne bieganie // Pętla Błonia', 'Tomek_Wariat', 'squad', TRUE, 'Prowadzi tempo'),
        ('Wieczorne bieganie // Pętla Błonia', 'Kamil_10', 'squad', TRUE, 'Potwierdzony'),
        ('Wieczorne bieganie // Pętla Błonia', 'Ola_Siatka', 'squad', TRUE, 'Potwierdzony'),
        ('Wieczorne bieganie // Pętla Błonia', 'Piotrek_Turbo', 'squad', TRUE, 'Potwierdzony'),

        -- Świetlica Krowodrza — prywatne lobby (2/6)
        ('Ping-pong dla ekipy // Świetlica Krowodrza', 'Kamil_10', 'squad', TRUE, 'Organizator • Ma zapasowe rakietki'),
        ('Ping-pong dla ekipy // Świetlica Krowodrza', 'Seba_Kapitan', 'squad', TRUE, 'BLIK opłacony')
) AS v (game_title, nickname, status, is_paid, note)
JOIN games g ON g.title = v.game_title
JOIN users u ON u.nickname = v.nickname
ON CONFLICT (game_id, user_id) DO NOTHING;

-- 6. Definicje vlepek (obecność, rozliczenia, organizacja — bez statystyk meczowych)
INSERT INTO stickers (code, category, tag, tone, icon, name, short_desc, long_desc)
VALUES
    (
        '#01',
        'FREKWENCJA',
        '#ORLIK',
        'danger',
        '🏅',
        'Stały Bywalec',
        'Zawsze pierwszy na zbiórce',
        'Zna każdą krzywą linię na murawie i zawsze melduje się punktualnie na zbiórce przed gwizdkiem.'
    ),
    (
        '#02',
        'SZACUNEK',
        'ROZLICZONE',
        'success',
        '🔥',
        'Czyste Konto',
        'Brak zaległości zrzutkowych',
        'O długu na orlikach zapomnij. Zrzutka BLIK leci w ułamku sekundy po potwierdzeniu miejsca w szatni.'
    ),
    (
        '#03',
        'ALARM 24/7',
        'RATUNEK',
        'warning',
        '🛸',
        'Ratownik Składu',
        'Wbija w 5 min gdy brak gracza',
        'Wskok z ławki rezerwowych w ostatniej chwili, ratując zbiórkę przed brakiem kompletu.'
    ),
    (
        '#04',
        'SPRZĘTOWY',
        'KLUCZNIK',
        'orange',
        '🔑',
        'Gospodarz',
        'Przyniósł piłkę i znaczniki',
        'Przyniósł własną pompkę, piłkę meczową i znaczniki dla obu drużyn oraz ogarnął rezerwację obiektu.'
    ),
    (
        '#05',
        'JUPITERY',
        'DO 24:00',
        'gold',
        '🌙',
        'Nocna Mara',
        'Granie pod jupiterem do odcięcia',
        'Stała obecność na wieczornych gierkach pod jupiterami aż do wyłączenia oświetlenia.'
    ),
    (
        '#06',
        'ALL-WEATHER',
        'BLOKI',
        'neutral',
        '🌧️',
        'Blokowy Klasyk',
        'Zaliczona gra w każdą pogodę',
        'Obecność na zbiórce w deszczu i chłodzie. „Nie ma złej pogody, są tylko puste ławki”.'
    )
ON CONFLICT (code) DO NOTHING;

-- 7. Przyznane vlepki graczy (relacja M:N przez user_stickers)
INSERT INTO user_stickers (user_id, sticker_id, awarded_at)
SELECT
    u.id,
    s.id,
    v.awarded_at
FROM (
    VALUES
        ('Kamil_10', '#01', CURRENT_TIMESTAMP - INTERVAL '14 days'),
        ('Kamil_10', '#02', CURRENT_TIMESTAMP - INTERVAL '10 days'),
        ('Kamil_10', '#03', CURRENT_TIMESTAMP - INTERVAL '7 days'),
        ('Kamil_10', '#04', CURRENT_TIMESTAMP - INTERVAL '5 days'),
        ('Kamil_10', '#05', CURRENT_TIMESTAMP - INTERVAL '2 days'),
        ('Kamil_10', '#06', CURRENT_TIMESTAMP - INTERVAL '1 day'),
        ('Seba_Kapitan', '#01', CURRENT_TIMESTAMP - INTERVAL '12 days'),
        ('Seba_Kapitan', '#02', CURRENT_TIMESTAMP - INTERVAL '9 days'),
        ('Seba_Kapitan', '#04', CURRENT_TIMESTAMP - INTERVAL '3 days'),
        ('Tomek_Wariat', '#01', CURRENT_TIMESTAMP - INTERVAL '11 days'),
        ('Tomek_Wariat', '#03', CURRENT_TIMESTAMP - INTERVAL '4 days'),
        ('Tomek_Wariat', '#06', CURRENT_TIMESTAMP - INTERVAL '2 days'),
        ('Mateusz_L89', '#01', CURRENT_TIMESTAMP - INTERVAL '8 days'),
        ('Mateusz_L89', '#02', CURRENT_TIMESTAMP - INTERVAL '6 days'),
        ('Mateusz_L89', '#04', CURRENT_TIMESTAMP - INTERVAL '1 day')
) AS v (nickname, sticker_code, awarded_at)
JOIN users u ON u.nickname = v.nickname
JOIN stickers s ON s.code = v.sticker_code
ON CONFLICT (user_id, sticker_id) DO NOTHING;
