<?php

declare(strict_types=1);

namespace App\Model;

class RewardModel
{
    /**
     * Catalogue complet des accessoires :
     * - source: 'badge' (débloqué automatiquement via badge/lecture/niveau) ou 'shop' (débloquable en boutique au niveau requis)
     * - condition: ['type' => 'genre'|'books'|'level', ...]
     */
    public const ITEMS = [
        // --- DÉBLOQUÉS VIA BADGES (GENRES, LIVRES TERMINÉS, NIVEAUX) ---
        'Masque.png' => [
            'file'      => 'Masque.png',
            'label'     => 'Masque maudit',
            'category'  => 'face',
            'x'         => 0, 'y' => 4, 'scale' => 0.98,
            'source'    => 'badge',
            'condition' => ['type' => 'genre', 'slug' => 'horreur', 'count' => 1, 'label' => 'Badge Horreur (1 livre terminé)'],
        ],
        'Baguette.png' => [
            'file'      => 'Baguette.png',
            'label'     => 'Baguette mystique',
            'category'  => 'hand',
            'x'         => 4, 'y' => 2, 'scale' => 0.95,
            'source'    => 'badge',
            'condition' => ['type' => 'genre', 'slug' => 'medieval-fantastique', 'count' => 1, 'label' => 'Badge Fantastique (1 livre terminé)'],
        ],
        'Monocle.png' => [
            'file'      => 'Monocle.png',
            'label'     => 'Monocle d\'érudit',
            'category'  => 'face',
            'x'         => 0, 'y' => -8, 'scale' => 0.96,
            'source'    => 'badge',
            'condition' => ['type' => 'books', 'count' => 1, 'label' => 'Badge Premier Chapitre (1 livre terminé)'],
        ],
        'Chapeau3.png' => [
            'file'      => 'Chapeau3.png',
            'label'     => 'Chapeau légendaire',
            'category'  => 'hat',
            'x'         => 0, 'y' => -20, 'scale' => 0.95,
            'source'    => 'badge',
            'condition' => ['type' => 'level', 'level' => 3, 'label' => 'Badge Explorateur (Niveau 3)'],
        ],

        // --- DISPONIBLES EN BOUTIQUE (SELON NIVEAU) ---
        'Casquette1.png' => [
            'file'      => 'Casquette1.png',
            'label'     => 'Casquette rouge',
            'category'  => 'hat',
            'x'         => 0, 'y' => -18, 'scale' => 0.92,
            'source'    => 'shop',
            'req_level' => 1,
        ],
        'Lunette1.png' => [
            'file'      => 'Lunette1.png',
            'label'     => 'Lunettes classiques',
            'category'  => 'face',
            'x'         => 0, 'y' => -8, 'scale' => 0.96,
            'source'    => 'shop',
            'req_level' => 1,
        ],
        'Bandana.png' => [
            'file'      => 'Bandana.png',
            'label'     => 'Bandana d\'aventurier',
            'category'  => 'hat',
            'x'         => 0, 'y' => -14, 'scale' => 0.94,
            'source'    => 'shop',
            'req_level' => 2,
        ],
        'Lunette2.png' => [
            'file'      => 'Lunette2.png',
            'label'     => 'Lunettes de soleil',
            'category'  => 'face',
            'x'         => 0, 'y' => -8, 'scale' => 0.96,
            'source'    => 'shop',
            'req_level' => 2,
        ],
        'Chapeau1.png' => [
            'file'      => 'Chapeau1.png',
            'label'     => 'Chapeau d\'explorateur',
            'category'  => 'hat',
            'x'         => 0, 'y' => -20, 'scale' => 0.95,
            'source'    => 'shop',
            'req_level' => 3,
        ],
        'Cacheoeuil.png' => [
            'file'      => 'Cacheoeuil.png',
            'label'     => 'Cache-œil pirate',
            'category'  => 'face',
            'x'         => -1, 'y' => -8, 'scale' => 0.96,
            'source'    => 'shop',
            'req_level' => 3,
        ],
        'Casquette2.png' => [
            'file'      => 'Casquette2.png',
            'label'     => 'Casquette collector',
            'category'  => 'hat',
            'x'         => 0, 'y' => -18, 'scale' => 0.92,
            'source'    => 'shop',
            'req_level' => 4,
        ],
        'Chapeau2.png' => [
            'file'      => 'Chapeau2.png',
            'label'     => 'Haut-de-forme',
            'category'  => 'hat',
            'x'         => 0, 'y' => -20, 'scale' => 0.95,
            'source'    => 'shop',
            'req_level' => 5,
        ],
        'Lunette3.png' => [
            'file'      => 'Lunette3.png',
            'label'     => 'Lunettes futuristes',
            'category'  => 'face',
            'x'         => -2, 'y' => -9, 'scale' => 0.96,
            'source'    => 'shop',
            'req_level' => 5,
        ],
        'Moustache.png' => [
            'file'      => 'Moustache.png',
            'label'     => 'Moustache distinguée',
            'category'  => 'face',
            'x'         => 0, 'y' => 2, 'scale' => 0.95,
            'source'    => 'shop',
            'req_level' => 6,
        ],
    ];

    /**
     * Calcule les stats (XP, niveau, rang) à partir des livres de l'utilisateur
     */
    public function computeUserStats(array $myBooks): array
    {
        $savedCount    = count($myBooks);
        $finishedCount = count(array_filter($myBooks, static fn (array $b): bool => !empty($b['completed_at'])));

        $totalXp     = ($finishedCount * 150) + ($savedCount * 50);
        $xpPerLevel  = 200;
        $level       = max(1, (int) floor($totalXp / $xpPerLevel) + 1);
        $currentXp   = $totalXp % $xpPerLevel;

        $ranks = [
            1 => 'Novice',
            2 => 'Apprenti lecteur',
            3 => 'Explorateur',
            4 => 'Aventurier',
            5 => 'Érudit',
        ];

        return [
            'saved_count'    => $savedCount,
            'finished_count' => $finishedCount,
            'total_xp'       => $totalXp,
            'level'          => $level,
            'rank'           => $ranks[$level] ?? 'Maître des récits',
            'xp'             => $currentXp,
            'next_level_xp'  => $xpPerLevel,
            'xp_percent'     => (int) round(($currentXp / $xpPerLevel) * 100),
        ];
    }

    public static function getCssClass(?string $file): string
    {
        if (!$file) {
            return '';
        }
        $slug = strtolower(pathinfo($file, PATHINFO_FILENAME));
        return 'acc-' . preg_replace('/[^a-z0-9]/', '', $slug);
    }

    /**
     * Retourne la liste des fichiers débloqués (badges de genre/niveau/lecture + achats boutique en session)
     */
    public function getUnlockedFiles(array $badges, array $stats, array $purchasedFiles): array
    {
        $unlocked = [];

        // Indexer tous les badges débloqués (genres + paliers de livres + niveaux)
        $unlockedBadges = [];
        foreach ($badges as $b) {
            if (!empty($b['unlocked']) && !empty($b['slug'])) {
                $unlockedBadges[$b['slug']] = (int) ($b['obtained'] ?? 1);
            }
        }

        foreach (self::ITEMS as $file => $item) {
            if ($item['source'] === 'badge') {
                $cond = $item['condition'];
                $isOk = match ($cond['type']) {
                    'genre' => ($unlockedBadges[$cond['slug']] ?? 0) >= ($cond['count'] ?? 1),
                    'books' => $stats['finished_count'] >= ($cond['count'] ?? 1),
                    'level' => $stats['level'] >= ($cond['level'] ?? 1),
                    default => false,
                };
                if ($isOk) {
                    $unlocked[] = $file;
                }
            } elseif ($item['source'] === 'shop' && in_array($file, $purchasedFiles, true)) {
                $unlocked[] = $file;
            }
        }

        return array_values(array_unique($unlocked));
    }

    /**
     * Construit la liste des items d'équipement possédés
     */
    public function getOwnedEquipments(array $unlockedFiles): array
    {
        $equipments = [];
        foreach ($unlockedFiles as $file) {
            if (isset(self::ITEMS[$file])) {
                $item = self::ITEMS[$file];
                $item['image'] = 'assets/img/avatar/accessories/' . $file;
                $equipments[] = $item;
            }
        }
        return $equipments;
    }

    /**
     * Construit la liste des articles de boutique avec leur état (acheté / accessible / verrouillé par niveau)
     */
    public function getShopCatalog(int $userLevel, array $purchasedFiles): array
    {
        $shop = [];
        foreach (self::ITEMS as $file => $item) {
            if ($item['source'] !== 'shop') {
                continue;
            }
            $item['image']      = 'assets/img/avatar/accessories/' . $file;
            $item['owned']      = in_array($file, $purchasedFiles, true);
            $item['can_unlock'] = !$item['owned'] && $userLevel >= $item['req_level'];
            $item['locked']     = !$item['owned'] && $userLevel < $item['req_level'];
            $shop[] = $item;
        }
        return $shop;
    }
}