<?php

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class AuthMiddleware
{
    public function __construct(
        private Engine $app,
        private Session $session
    ) {
    }

    public function before(): void
    {
        if (!$this->session->get('user_id')) {
            $this->app->redirect('login');
            exit;
        }
    }
}