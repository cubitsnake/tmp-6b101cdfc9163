<?php

declare(strict_types=1);

namespace App\Models;

/**
 * 예제용 모델. 나중에 PDO 등 실제 DB 연동으로 교체하세요.
 */
class User
{
    private const DATA = [
        1 => ['id' => 1, 'name' => '홍길동', 'email' => 'hong@example.com'],
        2 => ['id' => 2, 'name' => '김철수', 'email' => 'kim@example.com'],
    ];

    public static function all(): array
    {
        return array_values(self::DATA);
    }

    public static function find(int $id): ?array
    {
        return self::DATA[$id] ?? null;
    }
}
