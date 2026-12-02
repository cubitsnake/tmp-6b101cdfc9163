<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class View
{
    public static function render(string $name, array $data = [], ?string $layout = 'layout'): string
    {
        $content = self::capture($name, $data);

        return $layout === null
            ? $content
            : self::capture($layout, [...$data, 'content' => $content]);
    }

    private static function capture(string $name, array $data): string
    {
        $file = BASE_PATH . '/app/Views/' . str_replace('.', '/', $name) . '.php';

        if (!is_file($file)) {
            throw new RuntimeException("View not found: {$name}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
