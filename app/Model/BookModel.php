<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class BookModel
{
    public function __construct(
        private SimplePdo $db
    ) {
    }

    public function findAvailableForUser(int $userId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT b.*
             FROM books b
             WHERE NOT EXISTS (
                 SELECT 1
                 FROM user_books ub
                 WHERE ub.book_id = b.id
                   AND ub.user_id = ?
             )
             ORDER BY b.title',
            [$userId]
        );

        return array_map(
            static fn ($row) => $row->getData(),
            $rows
        );
    }

    public function addToLibrary(int $userId, int $bookId): void
    {
        $this->db->runQuery(
            'INSERT INTO user_books (user_id, book_id)
            VALUES (?, ?)',
            [$userId, $bookId]
        );
    }

    public function findLibraryForUser(int $userId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT b.*
            FROM books b
            INNER JOIN user_books ub ON ub.book_id = b.id
            WHERE ub.user_id = ?
            ORDER BY ub.added_at DESC',
            [$userId]
        );

        return array_map(
            static fn ($row) => $row->getData(),
            $rows
        );
    }

    public function findForUser(int $bookId, int $userId): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT b.*
            FROM books b
            INNER JOIN user_books ub ON ub.book_id = b.id
            WHERE b.id = ?
            AND ub.user_id = ?',
            [$bookId, $userId]
        );

        return $row ? $row->getData() : null;
    }
}