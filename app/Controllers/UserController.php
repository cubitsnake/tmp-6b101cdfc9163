<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;

class UserController extends Controller
{
    public function index(): string
    {
        return $this->view('users.index', [
            'title' => '사용자 목록',
            'users' => User::all(),
        ]);
    }

    public function show(string $id): string
    {
        $user = User::find((int) $id);

        if ($user === null) {
            return $this->json(['error' => 'User not found'], 404);
        }

        return $this->json($user);
    }
}
