<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class BadgeModel
{
    /** Paliers par genre : nombre de livres terminés requis */
    private const TIERS = [
        'bronze' => 1,
        'argent' => 3,
        'or'     => 5,
    ];

    /** Apparence par slug de genre (clé = genres.slug) */
    private const GENRE_STYLES = [
        'horreur'              => ['image' => 'Thriller.png', 'color' => '#830909', 'border' => '#000000'],
        'medieval-fantastique' => ['image' => 'Fantasy.png',  'color' => '#6A5AA6', 'border' => '#D1C3F2'],
        'science-fiction'      => ['image' => 'SciFi.png',    'color' => '#1B4965', 'border' => '#62B6CB'],
        'mystere'              => ['image' => 'Mystery.png',  'color' => '#3D405B', 'border' => '#E07A5F'],
        'thriller'             => ['image' => 'Thriller.png', 'color' => '#590D22', 'border' => '#FF4D6D'],
        'aventure'             => ['image' => 'Adventure.png','color' => '#2D6A4F', 'border' => '#95D5B2'],
        'historique'           => ['image' => 'History.png',  'color' => '#7F4F24', 'border' => '#DDB892'],
        'fantastique'          => ['image' => 'Fantasy.png',  'color' => '#5A189A', 'border' => '#C77DFF'],
    ];

    private const DEFAULT_STYLE = ['image' => 'Nouvel.png', 'color' => '#444444', 'border' => '#999999'];

    public function __construct(
        private SimplePdo $db,
        private ?RewardModel $rewardModel = null
    ) {
        $this->rewardModel ??= new RewardModel();
    }

    public function findForUser(int $userId): array
    {
        // 1. Statistiques globales de l'utilisateur (livres enregistrés, terminés, niveau)
        $userBooks = $this->db->fetchAll(
            'SELECT ub.book_id, br.completed_at
             FROM user_books ub
             LEFT JOIN branching_readings br
                    ON br.book_id = ub.book_id AND br.user_id = ub.user_id
             WHERE ub.user_id = ?',
            [$userId]
        );

        $normalizedBooks = array_map(
            static fn ($r): array => $r instanceof \flight\util\Collection ? $r->getData() : (array) $r,
            $userBooks
        );

        $stats         = $this->rewardModel->computeUserStats($normalizedBooks);
        $finishedTotal = (int) $stats['finished_count'];
        $currentLevel  = (int) $stats['level'];

        // 2. Badges de lecture globale (1er livre fini, 3 livres finis, etc.)
        $badges = [
            $this->buildMilestoneBadge(
                name: 'Premier Chapitre',
                slug: 'first-book',
                current: $finishedTotal,
                target: 1,
                tier: 'bronze',
                image: 'Nouvel.png',
                color: '#2B5876',
                border: '#8ECAE6'
            ),
            $this->buildMilestoneBadge(
                name: 'Dévoreur d\'histoires',
                slug: 'three-books',
                current: $finishedTotal,
                target: 3,
                tier: 'argent',
                image: 'Nouvel.png',
                color: '#9B2226',
                border: '#E9D8A6'
            ),
            // 3. Badges de niveau (Niveau 2, Niveau 3, Niveau 5)
            $this->buildMilestoneBadge(
                name: 'Apprenti Lecteur (Niv. 2)',
                slug: 'level-2',
                current: $currentLevel,
                target: 2,
                tier: 'bronze',
                image: 'Nouvel.png',
                color: '#386641',
                border: '#A7C957'
            ),
            $this->buildMilestoneBadge(
                name: 'Explorateur (Niv. 3)',
                slug: 'level-3',
                current: $currentLevel,
                target: 3,
                tier: 'argent',
                image: 'Nouvel.png',
                color: '#3A0CA3',
                border: '#B5179E'
            ),
            $this->buildMilestoneBadge(
                name: 'Érudit (Niv. 5)',
                slug: 'level-5',
                current: $currentLevel,
                target: 5,
                tier: 'or',
                image: 'Nouvel.png',
                color: '#B58300',
                border: '#FFD166'
            ),
        ];

        // 4. Badges par genre littéraire (1 = Bronze, 3 = Argent, 5 = Or)
        $rows = $this->db->fetchAll(
            'SELECT g.id, g.name, g.slug,
                    COUNT(DISTINCT CASE WHEN br.completed_at IS NOT NULL
                                        THEN bg.book_id END) AS finished
             FROM genres g
             LEFT JOIN book_genres bg ON bg.genre_id = g.id
             LEFT JOIN branching_readings br
                    ON br.book_id = bg.book_id AND br.user_id = ?
             GROUP BY g.id
             ORDER BY g.name',
            [$userId]
        );

        foreach ($rows as $r) {
            $row      = $r instanceof \flight\util\Collection ? $r->getData() : (array) $r;
            $badges[] = $this->buildGenreBadge($row);
        }

        // 5. Tri : affiche les badges déjà obtenus en premier (utile sur /profile)
        usort($badges, static function (array $a, array $b): int {
            if ($a['unlocked'] !== $b['unlocked']) {
                return $b['unlocked'] <=> $a['unlocked'];
            }
            return ($b['obtained'] / max(1, $b['total'])) <=> ($a['obtained'] / max(1, $a['total']));
        });

        return $badges;
    }

    /** Construit un badge de palier (Niveau ou Nombre total de livres terminés) */
    private function buildMilestoneBadge(
        string $name,
        string $slug,
        int $current,
        int $target,
        string $tier,
        string $image,
        string $color,
        string $border
    ): array {
        $unlocked = $current >= $target;

        return [
            'name'     => $name,
            'slug'     => $slug,
            'image'    => $image,
            'color'    => $color,
            'border'   => $border,
            'obtained' => min($current, $target),
            'total'    => $target,
            'level'    => $unlocked ? $tier : null,
            'unlocked' => $unlocked,
        ];
    }

    /** Construit un badge évolutif par genre (Bronze -> Argent -> Or) */
    private function buildGenreBadge(array $row): array
    {
        $finished = (int) $row['finished'];
        $style    = self::GENRE_STYLES[$row['slug']] ?? self::DEFAULT_STYLE;

        $level  = null;
        $target = null;
        foreach (self::TIERS as $name => $required) {
            if ($finished >= $required) {
                $level = $name;
            } elseif ($target === null) {
                $target = $required;
            }
        }
        $target ??= max(self::TIERS);

        return $style + [
            'name'     => $row['name'],
            'slug'     => $row['slug'],
            'obtained' => min($finished, $target),
            'total'    => $target,
            'level'    => $level,
            'unlocked' => $level !== null,
        ];
    }
}