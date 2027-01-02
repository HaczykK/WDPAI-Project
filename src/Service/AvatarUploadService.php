<?php

declare(strict_types=1);

namespace App\Service;

use finfo;

/**
 * Bezpieczna obsługa uploadu zdjęć profilowych:
 * - walidacja rozmiaru (maks. 2 MB),
 * - weryfikacja rzeczywistego typu MIME przez finfo oraz wymiarów przez getimagesize(),
 * - losowa nazwa pliku z bezpiecznym rozszerzeniem z białej listy,
 * - zapis w dedykowanym katalogu public/uploads/avatars/ i bezpieczne usuwanie starego pliku.
 */
final class AvatarUploadService
{
    public const MAX_FILE_SIZE_BYTES = 2 * 1024 * 1024;
    public const PUBLIC_PREFIX = '/uploads/avatars/';

    private const MIN_DIMENSION_PX = 32;
    private const MAX_DIMENSION_PX = 4096;

    /** @var array<string, string> */
    private const ALLOWED_MIME_TO_EXTENSION = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /** @var array<string, int> */
    private const ALLOWED_MIME_TO_IMAGETYPE = [
        'image/jpeg' => IMAGETYPE_JPEG,
        'image/png' => IMAGETYPE_PNG,
        'image/webp' => IMAGETYPE_WEBP,
    ];

    public function __construct(
        private string $uploadDirectory,
    ) {
    }

    /**
     * Waliduje i zapisuje przesłany plik avatara.
     *
     * @param array<string, mixed> $file Element tablicy $_FILES['avatar']
     * @return array{path: ?string, error: ?string}
     */
    public function storeUploadedAvatar(array $file, ?string $previousAvatarPath = null): array
    {
        $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            return ['path' => null, 'error' => null];
        }

        if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
            return ['path' => null, 'error' => 'Plik jest za duży. Maksymalny rozmiar zdjęcia profilowego to 2 MB.'];
        }

        if ($uploadError !== UPLOAD_ERR_OK) {
            return ['path' => null, 'error' => 'Nie udało się przesłać pliku zdjęcia profilowego. Spróbuj ponownie.'];
        }

        $tmpPath = is_string($file['tmp_name'] ?? null) ? $file['tmp_name'] : '';
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['path' => null, 'error' => 'Nieprawidłowy plik przesłany w żądaniu.'];
        }

        $size = @filesize($tmpPath);
        if ($size === false || $size <= 0) {
            return ['path' => null, 'error' => 'Przesłany plik jest pusty.'];
        }

        if ($size > self::MAX_FILE_SIZE_BYTES) {
            return ['path' => null, 'error' => 'Plik jest za duży. Maksymalny rozmiar zdjęcia profilowego to 2 MB.'];
        }

        $validation = $this->validateImageContent($tmpPath);
        if ($validation['error'] !== null || $validation['extension'] === null) {
            return ['path' => null, 'error' => $validation['error'] ?? 'Nieobsługiwany format obrazu.'];
        }

        if (!is_dir($this->uploadDirectory) && !@mkdir($this->uploadDirectory, 0755, true) && !is_dir($this->uploadDirectory)) {
            error_log('[DOGRYWKA_UPLOAD_ERROR] Cannot create avatar upload directory: ' . $this->uploadDirectory);

            return ['path' => null, 'error' => 'Błąd zapisu na serwerze (katalog uploadów niedostępny).'];
        }

        $filename = 'avatar_' . bin2hex(random_bytes(16)) . '.' . $validation['extension'];
        $destination = rtrim($this->uploadDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

        if (!@move_uploaded_file($tmpPath, $destination)) {
            error_log('[DOGRYWKA_UPLOAD_ERROR] move_uploaded_file failed for destination: ' . $destination);

            return ['path' => null, 'error' => 'Nie udało się zapisać zdjęcia profilowego na serwerze.'];
        }

        @chmod($destination, 0644);
        $this->deleteAvatar($previousAvatarPath);

        return [
            'path' => self::PUBLIC_PREFIX . $filename,
            'error' => null,
        ];
    }

    /**
     * Waliduje rzeczywistą zawartość obrazu (MIME z finfo + nagłówki i wymiary z getimagesize).
     *
     * @return array{extension: ?string, error: ?string}
     */
    public function validateImageContent(string $filePath): array
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return ['extension' => null, 'error' => 'Nie można odczytać przesłanego pliku.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($filePath);
        if (!is_string($detectedMime) || !isset(self::ALLOWED_MIME_TO_EXTENSION[$detectedMime])) {
            return [
                'extension' => null,
                'error' => 'Dozwolone są wyłącznie obrazy JPG, PNG lub WebP (wykryto nieobsługiwany typ pliku).',
            ];
        }

        $imageInfo = @getimagesize($filePath);
        if ($imageInfo === false) {
            return ['extension' => null, 'error' => 'Przesłany plik nie jest poprawnym obrazem.'];
        }

        $width = (int) ($imageInfo[0] ?? 0);
        $height = (int) ($imageInfo[1] ?? 0);
        $imageType = (int) ($imageInfo[2] ?? 0);

        if ($imageType !== self::ALLOWED_MIME_TO_IMAGETYPE[$detectedMime]) {
            return ['extension' => null, 'error' => 'Niespójny format obrazu — wybierz poprawny plik JPG, PNG lub WebP.'];
        }

        if (
            $width < self::MIN_DIMENSION_PX
            || $height < self::MIN_DIMENSION_PX
            || $width > self::MAX_DIMENSION_PX
            || $height > self::MAX_DIMENSION_PX
        ) {
            return [
                'extension' => null,
                'error' => 'Wymiary zdjęcia muszą mieścić się między 32×32 a 4096×4096 px.',
            ];
        }

        return [
            'extension' => self::ALLOWED_MIME_TO_EXTENSION[$detectedMime],
            'error' => null,
        ];
    }

    /**
     * Bezpiecznie usuwa poprzedni plik avatara z katalogu uploadów (z ochroną przed path traversal).
     */
    public function deleteAvatar(?string $avatarPath): void
    {
        if ($avatarPath === null || !str_starts_with($avatarPath, self::PUBLIC_PREFIX)) {
            return;
        }

        $filename = basename($avatarPath);
        if (preg_match('/^avatar_[a-f0-9]{32}\.(jpg|png|webp)$/', $filename) !== 1) {
            return;
        }

        $baseDir = realpath($this->uploadDirectory);
        if ($baseDir === false) {
            return;
        }

        $fullPath = $baseDir . DIRECTORY_SEPARATOR . $filename;
        $realTarget = realpath($fullPath);

        if ($realTarget !== false && str_starts_with($realTarget, $baseDir . DIRECTORY_SEPARATOR) && is_file($realTarget)) {
            @unlink($realTarget);
        }
    }
}
