<?php

declare(strict_types=1);

namespace App\Models;

use App\Framework\Model;

final class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = ['name', 'email', 'password'];
    protected array $hidden = ['password'];

    public function verifyPassword(string $password): bool
    {
        return password_verify($password, (string) $this->getAttribute('password'));
    }
}
