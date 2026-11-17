<?php

namespace App\Model;

use flight\database\SimplePdo;

class EmailVerificationModel
{
    public function __construct(
        private SimplePdo $db
    ) {
    }

    public function create(int $userId): string
    {
        // Token envoyé à l'utilisateur
        $token = bin2hex(random_bytes(32));

        // Seul son hash est conservé en BDD
        $tokenHash = hash('sha256', $token);

        $expiresAt = date('Y-m-d H:i:s', time() + 86400);

        $this->db->runQuery(
            'INSERT INTO email_verification_tokens
                (user_id, token_hash, expires_at)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE
                token_hash = VALUES(token_hash),
                expires_at = VALUES(expires_at),
                created_at = CURRENT_TIMESTAMP',
            [$userId, $tokenHash, $expiresAt]
        );

        return $token;
    }

    public function findValidToken(string $token): ?array
    {
        $tokenHash = hash('sha256', $token);

        $row = $this->db->fetchRow(
            'SELECT *
            FROM email_verification_tokens
            WHERE token_hash = ?
            AND expires_at > NOW()',
            [$tokenHash]
        );

        return $row ? $row->getData() : null;
    }

    public function deleteForUser(int $userId): void
    {
        $this->db->runQuery(
            'DELETE FROM email_verification_tokens
            WHERE user_id = ?',
            [$userId]
        );
    }
}