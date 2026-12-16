<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;
use App\Model\BookModel;
use App\Model\BadgeModel;
use App\Model\RewardModel;

class AvatarController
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
        $userId    = (int) $this->session->get('user_id');
        $myBooks   = $this->bookModel->findMyBooks($userId);
        $stats     = $this->rewardModel->computeUserStats($myBooks);
        $badges    = $this->badgeModel->findForUser($userId);
        $purchased = (array) ($this->session->get('purchased_items') ?? []);

        $unlockedFiles = $this->rewardModel->getUnlockedFiles($badges, $stats, $purchased);

        $accessories = [
            ['file' => null, 'label' => 'Aucun', 'x' => 0, 'y' => 0, 'scale' => 1, 'unlocked' => true],
        ];

        foreach (RewardModel::ITEMS as $file => $item) {
            $item['unlocked'] = in_array($file, $unlockedFiles, true);
            $accessories[]    = $item;
        }

        $catalog = [
            'bases'       => ['base_1.png'],
            'hairs'       => ['hair_1.png', 'hair_2.png', 'hair_3.png'],
            'accessories' => $accessories,
        ];

        $currentAvatar = $this->session->get('avatar') ?? [
            'base'            => 'base_1.png',
            'hair'            => 'hair_1.png',
            'accessory'       => null,
            'accessory_style' => '',
        ];

        $this->app->render('avatar', [
            'title'         => 'Mon Héro',
            'username'      => $this->session->get('username'),
            'user_avatar'   => $currentAvatar,
            'catalog'       => $catalog,
            'currentAvatar' => $currentAvatar,
        ]);
    }

    public function save(): void
    {
        $data = $this->app->request()->data;
        $file = !empty($data->accessory) ? (string) $data->accessory : null;

        $style = '';
        if ($file !== null && isset(RewardModel::ITEMS[$file])) {
            $item  = RewardModel::ITEMS[$file];
            $style = sprintf('transform: translate(%d%%, %d%%) scale(%s);', $item['x'], $item['y'], $item['scale']);
        }

        $this->session->set('avatar', [
            'base'            => $data->base ?? 'base_1.png',
            'hair'            => $data->hair ?? 'hair_1.png',
            'accessory'       => $file,
            'accessory_style' => $style,
        ]);

        $this->app->redirect('/avatar');
    }
}