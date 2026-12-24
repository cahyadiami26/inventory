<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Renderer view sederhana: template PHP di folder app/Views.
 * Layout dipilih lewat $layout (default 'layouts/app').
 */
final class View
{
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/app'): void
    {
        $content = self::capture($template, $data);

        if ($layout === null) {
            echo $content;
            return;
        }

        // Data yang tersedia untuk layout.
        $layoutData = array_merge($data, [
            'content' => $content,
            'title'   => $data['title'] ?? config('app.name'),
            'activeRoute' => $data['activeRoute'] ?? current_route(),
        ]);

        echo self::capture($layout, $layoutData);
    }

    public static function partial(string $template, array $data = []): string
    {
        return self::capture($template, $data);
    }

    /** Render template menjadi string (dipakai antara lain untuk PDF). */
    public static function renderToString(string $template, array $data = []): string
    {
        return self::capture($template, $data);
    }

    private static function capture(string $template, array $data): string
    {
        $file = self::resolve($template);
        if ($file === null) {
            throw new \RuntimeException("View tidak ditemukan: {$template}");
        }
        // Variabel lokal untuk template.
        $renderVariableDefinitions = static function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            try {
                include $__file;
            } catch (\Throwable $e) {
                ob_end_clean();
                throw $e;
            }
            return (string) ob_get_clean();
        };
        return $renderVariableDefinitions($file, $data);
    }

    private static function resolve(string $template): ?string
    {
        $safe = str_replace(['..', '\\'], ['', '/'], $template);
        $file = ROOT_PATH . '/app/Views/' . $safe . '.php';
        return is_file($file) ? $file : null;
    }
}
