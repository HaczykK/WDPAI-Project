<?php

declare(strict_types=1);

namespace App\Controller;

final class ProfileController extends AppController
{
    public function show(): void
    {
        $player = [
            'nickname' => 'Kamil_10',
            'rank' => 'Kierownik Orlika',
            'level' => 7,
            'sector' => 'Sektor 04',
            'block' => 'Blok 14B',
            'leagueBadge' => 'LIVE',
            'attendanceCount' => 42,
            'availability' => '100% Dyspozycyjność',
            'note' => 'Klucze do furtki zawsze w kieszeni, zapasowe getry w bagażniku. Zbiórka 15 minut przed gwizdkiem, spóźnialscy płacą za napoje.',
            'reputation' => 'SZTYWNA',
            'debt' => '0.00 PLN',
            'squadName' => 'Dzikie Boiska',
            'squadStatus' => 'AKTYWNY',
            'squadDescription' => 'Kapitan dywizji rejonowej Mokotów / Dolina. Ostatni meldunek na boisku: dzisiaj, 18:00.',
        ];

        $stickers = [
            [
                'code' => '#01',
                'category' => 'FREKWENCJA',
                'tag' => '#ORLIK',
                'tone' => 'danger',
                'icon' => '🏅',
                'name' => 'Stały Bywalec',
                'shortDesc' => 'Zawsze pierwszy na zbiórce',
                'longDesc' => 'Zna każdą krzywą linię na murawie i kąt wschodni boiska. Kto ma otworzyć bez dat, jestem pierwszy.',
            ],
            [
                'code' => '#02',
                'category' => 'SZACUNEK',
                'tag' => 'ROZLICZONE',
                'tone' => 'success',
                'icon' => '🔥',
                'name' => 'Czyste Konto',
                'shortDesc' => 'Brak zaległości zrzutkowych',
                'longDesc' => 'O długu na orlikach zapomnij i nowe siatki. BLIK leci w ułamku sekundy po gwizdku.',
            ],
            [
                'code' => '#03',
                'category' => 'ALARM 24/7',
                'tag' => 'RATUNEK',
                'tone' => 'warning',
                'icon' => '🛸',
                'name' => 'Ratownik Składu',
                'shortDesc' => 'Wbija w 5 min gdy brak gracza',
                'longDesc' => 'Wskok na rezerwę w 5 minut po telefonie, ratując mecz przed walkowerem 4 na 4.',
            ],
            [
                'code' => '#04',
                'category' => 'SPRZĘTOWY',
                'tag' => 'KLUCZNIK',
                'tone' => 'orange',
                'icon' => '🔑',
                'name' => 'Gospodarz',
                'shortDesc' => 'Przyniósł piłkę i znaczniki',
                'longDesc' => 'Przyniósł własne pompki, znaczniki dla obu drużyn i ogarnął sprawne schodki ze słupkami.',
            ],
            [
                'code' => '#05',
                'category' => 'JUPITERY',
                'tag' => 'DO 24:00',
                'tone' => 'gold',
                'icon' => '🌙',
                'name' => 'Nocna Mara',
                'shortDesc' => 'Granie pod jupiterem do odcięcia',
                'longDesc' => 'Gdy gasną lampy orlika, odpala światło z aut. Nocne gierki do ostatniej piłki o 2 w nocy.',
            ],
            [
                'code' => '#06',
                'category' => 'ALL-WEATHER',
                'tag' => 'BLOKI',
                'tone' => 'neutral',
                'icon' => '🌧️',
                'name' => 'Blokowy Klasyk',
                'shortDesc' => 'Zaliczona gra w każdą pogodę',
                'longDesc' => 'Gra w deszczu, błocie i przy minus pięciu. „Nie ma złej pogody, są tylko miękkie charaktery”.',
            ],
        ];

        $this->render('profile', [
            'pageTitle' => 'DoGrywka - Twój Profil',
            'activeNav' => 'profile',
            'player' => $player,
            'stickers' => $stickers,
        ]);
    }
}
