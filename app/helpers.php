<?php

declare(strict_types=1);

if (!function_exists('e')) {
    /** HTML 이스케이프 */
    function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}
