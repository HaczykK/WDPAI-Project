<?php

declare(strict_types=1);

namespace App\Controller;

abstract class AppController
{
    protected function render(string $template, array $variables = []): void
    {
        $templatePath = dirname(__DIR__, 2) . '/public/views/' . $template . '.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        extract($variables, EXTR_SKIP);
        require $templatePath;
    }

    protected function renderForbidden(string $message = 'Nie masz uprawnień do wykonania tej operacji.'): void
    {
        http_response_code(403);
        $this->render('forbidden', [
            'pageTitle' => 'DoGrywka - 403 Brak uprawnień',
            'message' => $message,
        ]);
    }
}