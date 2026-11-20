<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;
use App\Model\BookModel;


class BookController
{
    public function __construct(
        protected Engine $app,
        private BookModel $bookModel,
        private Session $session
    ) {
    }

    public function resume(string $uid): void
    {
        $book = $this->bookModel->findByUid($uid);

        if ($book === null) {
            $this->app->halt(404, 'Livre introuvable');
            return;
        }

        $this->app->render('resume', [
            'title'    => $book['title'],
            'username' => $this->session->get('username'),
            'book'     => $book,
        ]);
    }
}