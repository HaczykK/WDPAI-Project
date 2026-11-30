<?php

declare(strict_types=1);

namespace App\Controller;

final class SettingsController extends AppController
{
    public function show(): void
    {
        $player = [
            'nickname' => 'Kapi',
            'email' => 'kapi@osiedle.pl',
            'rank' => 'Kierownik Orlika',
            'level' => 24,
            'badge' => 'V.I.P. ORLIK',
            'liveMatches' => 14,
        ];

        $settings = [
            'notify_assistant' => true,
            'notify_match_alarm' => true,
            'notify_blik_pings' => true,
            'district' => 'Sektor 04 (Mokotów / Ochota)',
            'search_radius' => 3,
            'live_radar' => true,
            'visibility' => 'public',
            'blik_number' => '504 123 987',
            'password_updated_days' => 40,
        ];

        $this->render('settings', [
            'pageTitle' => 'DoGrywka - Ustawienia',
            'activeNav' => 'settings',
            'player' => $player,
            'settings' => $settings,
        ]);
    }
}
