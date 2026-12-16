<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class BranchingReaderModel
{
    public function __construct(
        private SimplePdo $db
    ) {}

    public function findReading(int $userId, int $bookId): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT *
             FROM branching_readings
             WHERE user_id = ?
               AND book_id = ?',
            [$userId, $bookId]
        );

        return $row ? $row->getData() : null;
    }

    public function startReading(
        int $userId,
        int $bookId,
        string $startNodeKey
    ): array {
        $this->db->runQuery(
            'INSERT INTO branching_readings (
                user_id,
                book_id,
                current_node_key
            )
            VALUES (?, ?, ?)',
            [$userId, $bookId, $startNodeKey]
        );

        $reading = $this->findReading($userId, $bookId);

        if ($reading === null) {
            throw new \RuntimeException(
                'Impossible de créer la lecture.'
            );
        }

        // Le nœud de départ est le premier nœud visité.
        $this->db->runQuery(
            'INSERT INTO branching_reading_history (
                reading_id,
                node_key
            )
            VALUES (?, ?)',
            [$reading['id'], $startNodeKey]
        );

        return $reading;
    }

    public function moveToNode(
        int $readingId,
        string $nodeKey
    ): void {
        $this->db->runQuery(
            'UPDATE branching_readings
            SET current_node_key = ?
            WHERE id = ?
            AND completed_at IS NULL',
            [$nodeKey, $readingId]
        );

        $this->db->runQuery(
            'INSERT INTO branching_reading_history (
                reading_id,
                node_key
            )
            VALUES (?, ?)',
            [$readingId, $nodeKey]
        );
    }

    public function completeReading(int $readingId): void
    {
        $rows = $this->db->fetchAll(
            'SELECT node_key
            FROM branching_reading_history
            WHERE reading_id = ?
            ORDER BY id',
            [$readingId]
        );

        $path = array_map(
            static fn ($row) => (string) $row->getData()['node_key'],
            $rows
        );

        $pathJson = json_encode(
            $path,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        $this->db->runQuery(
            'UPDATE branching_readings
            SET path = ?,
                completed_at = CURRENT_TIMESTAMP
            WHERE id = ?
            AND completed_at IS NULL',
            [$pathJson, $readingId]
        );

        $this->db->runQuery(
            'DELETE FROM branching_reading_history
            WHERE reading_id = ?',
            [$readingId]
        );
    }

}