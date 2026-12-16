<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class BookModel
{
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

    private const GENRE_STYLES = [
        'horreur'              => ['image' => 'Thriller.png', 'color' => '#830909', 'border' => '#000000'],
        'thriller'             => ['image' => 'Thriller.png', 'color' => '#590D22', 'border' => '#FF4D6D'],
        'medieval-fantastique' => ['image' => 'Fantasy.png',  'color' => '#6A5AA6', 'border' => '#D1C3F2'],
        'fantastique'          => ['image' => 'Fantasy.png',  'color' => '#5A189A', 'border' => '#C77DFF'],
        'science-fiction'      => ['image' => 'Nouvel.png',   'color' => '#1B4965', 'border' => '#62B6CB'],
        'mystere'              => ['image' => 'Nouvel.png',   'color' => '#3D405B', 'border' => '#E07A5F'],
        'aventure'             => ['image' => 'Nouvel.png',   'color' => '#2D6A4F', 'border' => '#95D5B2'],
        'historique'           => ['image' => 'Nouvel.png',   'color' => '#7F4F24', 'border' => '#DDB892'],
    ];

    /** Page résumé : retrouve un livre par son book_uid (avec ses genres et cover JSON) */
    public function findByUid(string $uid): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT b.*,
                    GROUP_CONCAT(DISTINCT a.name) AS authors,
                    (SELECT GROUP_CONCAT(g2.name, \'|\')
                     FROM book_genres bg2
                     JOIN genres g2 ON g2.id = bg2.genre_id
                     WHERE bg2.book_id = b.id) AS genres_list
             FROM books b
             LEFT JOIN book_authors ba ON ba.book_id = b.id
             LEFT JOIN authors a ON a.id = ba.author_id
             WHERE b.book_uid = ?
             GROUP BY b.id',
            [$uid]
        );

        if (!$row) {
            return null;
        }

        $data = $row->getData();
        $data['authors'] = $data['authors'] ? str_replace(',', ', ', $data['authors']) : '';
        $data['genres']  = !empty($data['genres_list']) ? explode('|', $data['genres_list']) : [];

        return $this->applyJsonMeta($data);
    }

    /** Un livre par son id (avec auteurs, genres et cover JSON) */
    public function findById(int $id): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT b.*,
                    GROUP_CONCAT(DISTINCT a.name) AS authors,
                    (SELECT GROUP_CONCAT(g2.name, \'|\')
                     FROM book_genres bg2
                     JOIN genres g2 ON g2.id = bg2.genre_id
                     WHERE bg2.book_id = b.id) AS genres_list
             FROM books b
             LEFT JOIN book_authors ba ON ba.book_id = b.id
             LEFT JOIN authors a ON a.id = ba.author_id
             WHERE b.id = ?
             GROUP BY b.id',
            [$id]
        );

        if (!$row) {
            return null;
        }

        $data = $row->getData();
        $data['authors'] = $data['authors'] ? str_replace(',', ', ', $data['authors']) : '';
        $data['genres']  = !empty($data['genres_list']) ? explode('|', $data['genres_list']) : [];

        return $this->applyJsonMeta($data);
    }

    /** Librairie : tous les livres, avec état « enregistré / terminé » pour cet utilisateur */
    public function findAllWithAuthors(
        int $userId,
        ?string $genreSlug = null,
        string $search = ''
    ): array {
        $sql = '
            SELECT b.*,
                   GROUP_CONCAT(DISTINCT a.name) AS authors,
                   (SELECT GROUP_CONCAT(g2.name, \'|\')
                    FROM book_genres bg2
                    JOIN genres g2 ON g2.id = bg2.genre_id
                    WHERE bg2.book_id = b.id) AS genres_list,
                   ub.added_at,
                   r.completed_at
            FROM books b
            LEFT JOIN user_books ub
                   ON ub.book_id = b.id AND ub.user_id = ?
            LEFT JOIN branching_readings r
                   ON r.book_id = b.id AND r.user_id = ?
            LEFT JOIN book_authors ba ON ba.book_id = b.id
            LEFT JOIN authors a ON a.id = ba.author_id
            WHERE 1 = 1';
        $params = [$userId, $userId];

        if ($genreSlug !== null) {
            $sql .= ' AND EXISTS (
                SELECT 1 FROM book_genres bg
                JOIN genres g ON g.id = bg.genre_id
                WHERE bg.book_id = b.id AND g.slug = ?)';
            $params[] = $genreSlug;
        }

        if ($search !== '') {
            $sql .= ' AND (b.title LIKE ? OR EXISTS (
                SELECT 1 FROM book_authors ba2
                JOIN authors a2 ON a2.id = ba2.author_id
                WHERE ba2.book_id = b.id AND a2.name LIKE ?))';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        $sql .= ' GROUP BY b.id ORDER BY b.title';

        $rows = $this->db->fetchAll($sql, $params);

        return array_map(function ($row): array {
            $data = $row->getData();
            $data['authors'] = $data['authors'] ? str_replace(',', ', ', $data['authors']) : '';
            $data['genres']  = !empty($data['genres_list']) ? explode('|', $data['genres_list']) : [];
            return $this->applyJsonMeta($data);
        }, $rows);
    }

    /** Accueil : livres que l'utilisateur n'a pas encore (recommandations) */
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

        return array_map(fn ($row): array => $this->applyJsonMeta($row->getData()), $rows);
    }

    /** Ajoute un livre à la bibliothèque de l'utilisateur */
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

        return array_map(fn ($row): array => $this->applyJsonMeta($row->getData()), $rows);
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

        return array_map(fn ($row): array => $this->applyJsonMeta($row->getData()), $rows);
    }

    /** Utilisé par ReaderController et BranchingReaderController */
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

        return $row ? $this->applyJsonMeta($row->getData()) : null;
    }

    /** Page « Mes livres » : livres enregistrés, avec date, genres et état de lecture */
    public function findMyBooks(int $userId, ?string $genreSlug = null, string $search = ''): array
    {
        $sql = '
            SELECT b.*,
                   GROUP_CONCAT(DISTINCT a.name) AS authors,
                   (SELECT GROUP_CONCAT(g2.name, \'|\')
                    FROM book_genres bg2
                    JOIN genres g2 ON g2.id = bg2.genre_id
                    WHERE bg2.book_id = b.id) AS genres_list,
                   ub.added_at,
                   r.completed_at
            FROM books b
            INNER JOIN user_books ub ON ub.book_id = b.id
            LEFT JOIN branching_readings r
                   ON r.book_id = b.id AND r.user_id = ub.user_id
            LEFT JOIN book_authors ba ON ba.book_id = b.id
            LEFT JOIN authors a ON a.id = ba.author_id
            WHERE ub.user_id = ?';
        $params = [$userId];

        if ($genreSlug !== null) {
            $sql .= ' AND EXISTS (
                SELECT 1 FROM book_genres bg
                JOIN genres g ON g.id = bg.genre_id
                WHERE bg.book_id = b.id AND g.slug = ?)';
            $params[] = $genreSlug;
        }

        if ($search !== '') {
            $sql .= ' AND (b.title LIKE ? OR EXISTS (
                SELECT 1 FROM book_authors ba2
                JOIN authors a2 ON a2.id = ba2.author_id
                WHERE ba2.book_id = b.id AND a2.name LIKE ?))';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        $sql .= ' GROUP BY b.id ORDER BY ub.added_at DESC';

        $rows = $this->db->fetchAll($sql, $params);

        return array_map(function ($row): array {
            $data = $row->getData();
            $data['authors'] = $data['authors'] ? str_replace(',', ', ', $data['authors']) : '';
            $data['genres']  = !empty($data['genres_list']) ? explode('|', $data['genres_list']) : [];
            return $this->applyJsonMeta($data);
        }, $rows);
    }

    /** Onglets de genres */
    public function findGenres(): array
    {
        $rows = $this->db->fetchAll('SELECT name, slug FROM genres ORDER BY name');

        return array_map(static fn ($row) => $row->getData(), $rows);
    }

    /** Menu ⋮ : retire le livre de la bibliothèque (la progression est conservée) */
    public function removeFromLibrary(int $userId, int $bookId): void
    {
        $this->db->runQuery(
            'DELETE FROM user_books WHERE user_id = ? AND book_id = ?',
            [$userId, $bookId]
        );
    }

    /**
     * Lit meta.cover dans le fichier JSON du livre si disponible
     */
    /**
     * Lit meta.cover dans le fichier JSON du livre et normalise le chemin vers public/img/
     */
    /**
     * Associe automatiquement chaque livre à son fichier JSON (via book_uid ou slug)
     * et résout le chemin réel de la couverture dans public/img/
     */
    private function applyJsonMeta(array $data): array
    {
        static $jsonIndex = null;
        $root = dirname(__DIR__, 2);

        // 1. Indexe une seule fois par requête tous les JSON de livres du projet
        if ($jsonIndex === null) {
            $jsonIndex = [];
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                /** @var \SplFileInfo $file */
                $path = $file->getPathname();
                if (
                    $file->isFile()
                    && strtolower($file->getExtension()) === 'json'
                    && !str_contains($path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR)
                    && !str_contains($path, DIRECTORY_SEPARATOR . 'node_modules' . DIRECTORY_SEPARATOR)
                ) {
                    $decoded = json_decode((string) file_get_contents($path), true);
                    if (is_array($decoded) && isset($decoded['meta'])) {
                        if (!empty($decoded['meta']['book_uid'])) {
                            $jsonIndex['uid:' . $decoded['meta']['book_uid']] = $decoded['meta'];
                        }
                        if (!empty($decoded['meta']['slug'])) {
                            $jsonIndex['slug:' . $decoded['meta']['slug']] = $decoded['meta'];
                        }
                    }
                }
            }
        }

        // 2. Récupère les métadonnées du JSON correspondant (cover + genres si absents en BDD)
        $meta = null;
        if (!empty($data['book_uid']) && isset($jsonIndex['uid:' . $data['book_uid']])) {
            $meta = $jsonIndex['uid:' . $data['book_uid']];
        } elseif (!empty($data['slug']) && isset($jsonIndex['slug:' . $data['slug']])) {
            $meta = $jsonIndex['slug:' . $data['slug']];
        }

        if ($meta !== null) {
            if (!empty($meta['cover'])) {
                $data['cover'] = $meta['cover'];
            }
            if (empty($data['genres']) && !empty($meta['genres']) && is_array($meta['genres'])) {
                $data['genres'] = $meta['genres'];
            }
        }

        // 3. Normalise le chemin et vérifie l'extension réelle (.jpg / .png / .webp) dans public/img/
        $publicDir = $root . '/public';
        $rawCover  = !empty($data['cover']) ? ltrim((string) $data['cover'], '/') : 'img/image2.jpg';

        if (!str_starts_with($rawCover, 'http')) {
            $clean = preg_replace('#^(public/|assets/)#', '', $rawCover);
            if (!str_starts_with($clean, 'img/')) {
                $clean = 'img/' . $clean;
            }

            $baseNoExt = preg_replace('/\.(jpg|jpeg|png|webp)$/i', '', $clean);
            $candidates = [
                $clean,
                $baseNoExt . '.jpg',
                $baseNoExt . '.png',
                $baseNoExt . '.webp',
                'assets/' . $clean,
            ];

            $resolved = null;
            foreach ($candidates as $rel) {
                if (is_file($publicDir . '/' . $rel)) {
                    $resolved = $rel;
                    break;
                }
            }

            // Si le fichier demandé n'existe pas, prend la première image disponible dans public/img/
            if ($resolved === null && is_dir($publicDir . '/img')) {
                $imgs = glob($publicDir . '/img/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
                if (!empty($imgs)) {
                    $resolved = 'img/' . basename($imgs[0]);
                }
            }

            $data['cover'] = $resolved ?? $clean;
        }

        return $data;
    }

    /** Retourne le slug du genre principal d'un livre (ex: 'medieval-fantastique', 'horreur', 'science-fiction') */
    public function getPrimaryGenreSlug(int $bookId): string
    {
        $row = $this->db->fetchRow(
            'SELECT g.slug
             FROM book_genres bg
             JOIN genres g ON g.id = bg.genre_id
             WHERE bg.book_id = ?
             ORDER BY bg.genre_id ASC
             LIMIT 1',
            [$bookId]
        );

        return $row ? (string) $row->getData()['slug'] : 'default';
    }
}

