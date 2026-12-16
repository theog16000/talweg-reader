<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;
use App\Model\BookModel;

class LibraryController
{
    public function __construct(
        protected Engine $app,
        private Session $session,
        private BookModel $bookModel
    ) {
    }

public function index(): void
{
    $userId = (int) $this->session->get('user_id');

    $recent = $this->bookModel->findRecentlyRead($userId, 5);

    $this->app->render('library', [
        'title'        => 'Bibliothèque',
        'username'     => $this->session->get('username'),
        'last_book'    => $recent[0] ?? null,
        'recent_books' => $recent,
        'recommended'  => array_slice(
            $this->bookModel->findAvailableForUser($userId),
            0,
            6
        ),
    ]);
}

public function mine(): void
{
    $userId = (int) $this->session->get('user_id');
    $query  = $this->app->request()->query;

    $genre  = trim((string) ($query->genre ?? ''));
    $search = trim((string) ($query->q ?? ''));

    $books = $this->bookModel->findMyBooks(
        $userId,
        $genre !== '' ? $genre : null,
        $search
    );

    $books = array_map(function (array $book): array {
        $book['finished']    = $book['completed_at'] !== null;
        $book['added_label'] = $this->formatDate((string) $book['added_at']);
        return $book;
    }, $books);

    $this->app->render('mybooks', [
        'title'    => 'Mes livres',
        'username' => $this->session->get('username'),
        'books'    => $books,
        'genres'   => $this->bookModel->findGenres(),
        'genre'    => $genre,
        'q'        => $search,
    ]);
}

public function remove(string $id): void
{
    $userId = (int) $this->session->get('user_id');

    $this->bookModel->removeFromLibrary($userId, (int) $id);

    $this->app->redirect('/mybooks');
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