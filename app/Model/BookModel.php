<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class BookModel
{
    // Partie commune : un livre + ses auteurs dans le champ "authors"
    private const SELECT_WITH_AUTHORS = '
        SELECT b.*, GROUP_CONCAT(a.name, \', \') AS authors
        FROM books b
        LEFT JOIN book_authors ba ON ba.book_id = b.id
        LEFT JOIN authors a ON a.id = ba.author_id
    ';

    public function __construct(
        private SimplePdo $db
    ) {
    }

    /** Page résumé : retrouve un livre par son book_uid */
    public function findByUid(string $uid): ?array
    {
        $row = $this->db->fetchRow(
            self::SELECT_WITH_AUTHORS . '
             WHERE b.book_uid = ?
             GROUP BY b.id',
            [$uid]
        );

        return $row ? $row->getData() : null;
    }

    /** Librairie : livres que l'utilisateur n'a pas encore */
    public function findAvailableForUser(int $userId): array
    {
        $rows = $this->db->fetchAll(
            self::SELECT_WITH_AUTHORS . '
             WHERE NOT EXISTS (
                 SELECT 1
                 FROM user_books ub
                 WHERE ub.book_id = b.id
                   AND ub.user_id = ?
             )
             GROUP BY b.id
             ORDER BY b.title',
            [$userId]
        );

        return array_map(static fn ($row) => $row->getData(), $rows);
    }

    /** Bouton « Ajouter à ma bibliothèque » */
    public function addToLibrary(int $userId, int $bookId): void
    {
        $this->db->runQuery(
            'INSERT OR IGNORE INTO user_books (user_id, book_id)
             VALUES (?, ?)',
            [$userId, $bookId]
        );
    }

    /** Bibliothèque de l'utilisateur */
    public function findLibraryForUser(int $userId): array
    {
        $rows = $this->db->fetchAll(
            self::SELECT_WITH_AUTHORS . '
             INNER JOIN user_books ub ON ub.book_id = b.id
             WHERE ub.user_id = ?
             GROUP BY b.id
             ORDER BY ub.added_at DESC',
            [$userId]
        );

        return array_map(static fn ($row) => $row->getData(), $rows);
    }

    /** Vos dernières lectures, de la plus récente à la plus ancienne */
    public function findRecentlyRead(int $userId, int $limit = 5): array
    {
        $rows = $this->db->fetchAll(
            self::SELECT_WITH_AUTHORS . '
             INNER JOIN branching_readings r ON r.book_id = b.id
             WHERE r.user_id = ?
             GROUP BY b.id
             ORDER BY (
                 SELECT MAX(h.visited_at)
                 FROM branching_reading_history h
                 WHERE h.reading_id = r.id
             ) DESC
             LIMIT ' . (int) $limit,
            [$userId]
        );

        return array_map(static fn ($row) => $row->getData(), $rows);
    }

    /** Inchangé : utilisé par ReaderController et BranchingReaderController */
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