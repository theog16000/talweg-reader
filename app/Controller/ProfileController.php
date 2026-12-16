<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;
use App\Model\BookModel;
use App\Model\BadgeModel;
use App\Model\RewardModel;

class ProfileController
{
    public function __construct(
        protected Engine $app,
        private BookModel $bookModel,
        private BadgeModel $badgeModel,
        private RewardModel $rewardModel,
        private Session $session
    ) {
    }

    public function index(): void
    {
        $userId   = (int) $this->session->get('user_id');
        $username = (string) ($this->session->get('username') ?? 'Lecteur');

        if ($userId <= 0) {
            $this->app->redirect('/login');
            return;
        }

        $myBooks        = $this->bookModel->findMyBooks($userId);
        $stats          = $this->rewardModel->computeUserStats($myBooks);
        $badges         = $this->badgeModel->findForUser($userId);
        $purchasedFiles = (array) ($this->session->get('purchased_items') ?? []);

        $unlockedFiles  = $this->rewardModel->getUnlockedFiles($badges, $stats, $purchasedFiles);
        $equipments     = $this->rewardModel->getOwnedEquipments($unlockedFiles);
        $shopItems      = $this->rewardModel->getShopCatalog($stats['level'], $purchasedFiles);

        $currentAvatar  = $this->session->get('avatar') ?? [
            'base'      => 'base_1.png',
            'hair'      => 'hair_1.png',
            'accessory' => null,
        ];

        $user = array_merge($stats, [
            'id'       => $userId,
            'username' => $username,
        ]);

        $this->app->render('profile', [
            'title'         => 'Profil',
            'username'      => $username,
            'user'          => $user,
            'user_avatar'   => $currentAvatar,
            'badges'        => $badges,
            'equipments'    => $equipments,
            'shop_items'    => $shopItems,
            'equipped_file' => $currentAvatar['accessory'] ?? null,
        ]);
    }

    /** Débloquer / acheter un item de la boutique si le niveau requis est atteint */
    public function buy(): void
    {
        $userId = (int) $this->session->get('user_id');
        $file   = (string) ($this->app->request()->data->file ?? '');

        if ($userId > 0 && isset(RewardModel::ITEMS[$file])) {
            $item    = RewardModel::ITEMS[$file];
            $myBooks = $this->bookModel->findMyBooks($userId);
            $stats   = $this->rewardModel->computeUserStats($myBooks);

            if ($item['source'] === 'shop' && $stats['level'] >= ($item['req_level'] ?? 1)) {
                $purchased = (array) ($this->session->get('purchased_items') ?? []);
                if (!in_array($file, $purchased, true)) {
                    $purchased[] = $file;
                    $this->session->set('purchased_items', $purchased);
                }
            }
        }

        $this->app->redirect('/profile');
    }

    /** Équiper ou retirer rapidement un item depuis la section Équipement */
    public function toggleEquip(): void
    {
        $file   = (string) ($this->app->request()->data->file ?? '');
        $avatar = $this->session->get('avatar') ?? [
            'base'            => 'base_1.png',
            'hair'            => 'hair_1.png',
            'accessory'       => null,
            'accessory_style' => '',
        ];

        if (($avatar['accessory'] ?? null) === $file) {
            // Déjà équipé -> on le retire
            $avatar['accessory']       = null;
            $avatar['accessory_style'] = '';
        } elseif (isset(RewardModel::ITEMS[$file])) {
            $item = RewardModel::ITEMS[$file];
            $avatar['accessory']       = $file;
            $avatar['accessory_style'] = sprintf(
                'transform: translate(%d%%, %d%%) scale(%s);',
                $item['x'],
                $item['y'],
                $item['scale']
            );
        }

        $this->session->set('avatar', $avatar);
        $this->app->redirect('/profile');
    }
}