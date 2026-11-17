<?php

namespace App\Model;

use flight\database\SimplePdo;

class UserModel
{
    public function __construct(
        private SimplePdo $db
    ) {
    }

    public function findByUsername(string $username): ?array
    {
        $user = $this->db->fetchRow(
            'SELECT * FROM users WHERE username = ?',
            [$username]
        );

        return $user ? $user->getData() : null;
    }

    public function findByEmail(string $email): ?array
    {
        $user = $this->db->fetchRow(
            'SELECT * FROM users WHERE email = ?',
            [$email]
        );

        return $user ? $user->getData() : null;
    }

    public function create(
        string $username,
        string $email,
        string $passwordHash
    ): int {
        $this->db->runQuery(
            'INSERT INTO users (username, email, password_hash)
            VALUES (?, ?, ?)',
            [$username, $email, $passwordHash]
        );

        return (int) $this->db->lastInsertId();
    }

    public function verifyEmail(int $userId): void
    {
        $this->db->runQuery(
            'UPDATE users
            SET email_verified_at = NOW()
            WHERE id = ?',
            [$userId]
        );
    }

    public function findByLogin(string $login): ?array
    {
        $user = $this->db->fetchRow(
            'SELECT *
            FROM users
            WHERE username = ? OR email = ?
            LIMIT 1',
            [$login, $login]
        );

        return $user ? $user->getData() : null;
    }
}