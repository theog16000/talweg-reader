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
        $book = ctype_digit($uid)
            ? $this->bookModel->findById((int) $uid)
            : $this->bookModel->findByUid($uid);

        if ($book === null) {
            $this->app->halt(404, 'Livre introuvable');
            return;
        }

        $userId = (int) $this->session->get('user_id');
        if ($userId > 0) {
            $book['saved'] = $this->bookModel->findForUser((int) $book['id'], $userId) !== null;
        }

        $genreSlug = $this->bookModel->getPrimaryGenreSlug((int) $book['id']);

        $this->app->render('resume', [
            'title'       => $book['title'],
            'username'    => $this->session->get('username'),
            'user_avatar' => $this->session->get('avatar'),
            'book'        => $book,
            'genre_slug'  => $genreSlug,
        ]);
    }

    public function index(): void
    {
        $userId = (int) $this->session->get('user_id');
        $query  = $this->app->request()->query;

        $genre  = trim((string) ($query->genre ?? ''));
        $search = trim((string) ($query->q ?? ''));

        $books = $this->bookModel->findAllWithAuthors(
            $userId,
            $genre !== '' ? $genre : null,
            $search
        );

        $books = array_map(function (array $book): array {
            $book['saved']       = $book['added_at'] !== null;
            $book['finished']    = $book['completed_at'] !== null;
            $book['added_label'] = $book['saved']
                ? $this->formatDate((string) $book['added_at'])
                : null;
            return $book;
        }, $books);

        $this->app->render('bookshop', [
            'title'       => 'Librairie',
            'username'    => $this->session->get('username'),
            'user_avatar' => $this->session->get('avatar'),
            'books'       => $books,
            'genres'      => $this->bookModel->findGenres(),
            'genre'       => $genre,
            'q'           => $search,
        ]);
    }

    public function add(string $id): void
    {
        $userId = (int) $this->session->get('user_id');

        $this->bookModel->addToLibrary($userId, (int) $id);

        $this->app->redirect('/bookshop');
    }

    public function remove(string $id): void
    {
        $userId = (int) $this->session->get('user_id');

        $this->bookModel->removeFromLibrary($userId, (int) $id);

        $this->app->redirect('/bookshop');
    }

    private function formatDate(string $date): string
    {
        $months = [
            1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
            'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre',
        ];

        $time = strtotime($date);

        return date('j', $time) . ' ' . $months[(int) date('n', $time)] . ' ' . date('Y', $time);
    }
}