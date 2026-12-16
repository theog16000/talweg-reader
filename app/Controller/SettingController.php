<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;
use App\Model\UserModel;
use App\Model\BookModel;
use App\Model\RewardModel;

class SettingController
{
    public function __construct(
        protected Engine $app,
        private Session $session,
        private UserModel $userModel,
        private BookModel $bookModel,
        private RewardModel $rewardModel
    ) {
    }

    public function index(): void
    {
        $userId   = (int)$this->session->get('user_id');
        $username = (string) ($this->session->get('username') ?? 'Lecteur');

        $userRecord =$this->userModel->findByUsername($username);$myBooks    = $userId > 0 ?$this->bookModel->findMyBooks($userId) : [];$stats      = $this->rewardModel->computeUserStats($myBooks);

        $currentAvatar =$this->session->get('avatar') ?? [
            'base'      => 'base_1.png',
            'hair'      => 'hair_1.png',
            'accessory' => null,
        ];

        $this->app->render('setting', [
            'title'       => 'Réglages',
            'username'    => $username,
            'user_email'  => $userRecord['email'] ?? 'etudiant@talweg.local',
            'created_at'  => $userRecord['created_at'] ?? null,
            'stats'       => $stats,
            'books_count' => count($myBooks),
            'user_avatar' => $currentAvatar,
        ]);
    }
}