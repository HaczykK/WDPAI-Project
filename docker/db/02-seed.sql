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
        'organizer',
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
        'organizer',
        8,
        960,
        'Streetball 3x3 w Parku Jordana po pracy.'
    ),
    (
        'Mateusz_L89',
        'mateusz@dogrywka.krakow.pl',
        crypt('DoGrywka123!', gen_salt('bf', 10)),
        'organizer',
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
