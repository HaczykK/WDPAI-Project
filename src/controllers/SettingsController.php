<?php

declare(strict_types=1);

namespace App\Controller;

final class SettingsController extends AppController
{
    public function show(): void
    {
        $this->renderSettings($this->getDefaultSettings());
    }

    public function update(): void
    {
        $rawRadius = (string) ($_POST['search_radius'] ?? '');
        $searchRadius = ctype_digit($rawRadius) ? (int) $rawRadius : 0;

        $settings = [
            'notify_assistant' => (string) ($_POST['notify_assistant'] ?? '') === '1',
            'notify_match_alarm' => (string) ($_POST['notify_match_alarm'] ?? '') === '1',
            'notify_blik_pings' => (string) ($_POST['notify_blik_pings'] ?? '') === '1',
            'district' => trim((string) ($_POST['district'] ?? '')),
            'search_radius' => $searchRadius,
            'visibility' => trim((string) ($_POST['visibility'] ?? '')),
            'blik_number' => trim((string) ($_POST['blik_number'] ?? '')),
        ];

        $errorMessage = $this->validateSettings($settings);

        if ($errorMessage !== null) {
            $settings['search_radius'] = max(1, min(10, $searchRadius > 0 ? $searchRadius : 3));
            $this->renderSettings($settings, errorMessage: $errorMessage);
            return;
        }

        // TODO: zapis preferencji użytkownika do PostgreSQL w etapie bazy danych
        $this->renderSettings(
            $settings,
            successMessage: 'Ustawienia są poprawne! Zapis zmian w bazie podepniemy w kolejnym etapie.',
        );
    }

    private function renderSettings(
        array $settings,
        ?string $errorMessage = null,
        ?string $successMessage = null,
    ): void {
        $this->render('settings', [
            'pageTitle' => 'DoGrywka - Ustawienia',
            'activeNav' => 'settings',
            'player' => $this->getDefaultPlayer(),
            'settings' => $settings,
            'errorMessage' => $errorMessage,
            'successMessage' => $successMessage,
        ]);
    }

    private function getDefaultPlayer(): array
    {
        return [
            'nickname' => 'Kapi',
            'email' => 'kapi@osiedle.pl',
            'rank' => 'Kierownik Orlika',
            'level' => 24,
            'badge' => 'V.I.P. ORLIK',
            'liveMatches' => 14,
        ];
    }

    private function getDefaultSettings(): array
    {
        return [
            'notify_assistant' => true,
            'notify_match_alarm' => true,
            'notify_blik_pings' => true,
            'district' => 'Sektor 04 (Mokotów / Ochota)',
            'search_radius' => 3,
            'visibility' => 'public',
            'blik_number' => '504 123 987',
        ];
    }

    private function validateSettings(array $settings): ?string
    {
        $district = (string) $settings['district'];
        $districtLen = mb_strlen($district);
        if ($district === '' || $districtLen < 2 || $districtLen > 80) {
            return 'Główny rewir musi mieć od 2 do 80 znaków.';
        }

        $radius = (int) $settings['search_radius'];
        if ($radius < 1 || $radius > 10) {
            return 'Promień wyszukiwania boisk musi mieścić się w zakresie 1–10 km.';
        }

        if (!in_array($settings['visibility'], ['public', 'squad'], true)) {
            return 'Wybierz poprawny tryb widoczności w składach.';
        }

        $blikDigits = preg_replace('/[\s-]+/', '', (string) $settings['blik_number']) ?? '';
        if (!preg_match('/^\d{9}$/', $blikDigits)) {
            return 'Numer telefonu do zrzutek BLIK musi składać się z 9 cyfr (np. 504 123 987).';
        }

        return null;
    }
}
