<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;
use App\Model\BadgeModel;

class AwardController
{
    public function __construct(
        protected Engine $app,
        private Session $session,
        private BadgeModel $badgeModel
    ) {
    }

    public function index(): void
    {

     $userId = (int) $this->session->get('user_id');

        $this->app->render('award', [
            'title' => 'Récompenses',
            'username' => $this->session->get('username'),
            'user_avatar' => $this->session->get('avatar'),
 'badges'   => $this->badgeModel->findForUser($userId),        ]);
    }
}