<?php
declare(strict_types=1);

final class UserModel
{
    public function __construct(private PDO $pdo) {}

    public function all(): array
    {
        return $this->pdo->query('SELECT id, name, email, role FROM users ORDER BY id')->fetchAll();
    }
}
