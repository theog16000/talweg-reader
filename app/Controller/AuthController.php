<?php

namespace App\Controller;

use flight\Engine;
use App\Model\UserModel;
use App\Model\EmailVerificationModel;
use flight\Session;

class AuthController
{
    public function __construct(
        protected Engine $app,
        private UserModel $userModel,
        private EmailVerificationModel $emailVerificationModel,
        private Session $session
    ) {
    }

    public function register(): void
    {
        $this->app->render('register', [
            'title' => 'Créer un compte'
        ]);
    }

    public function registerPost(): void
    {
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

        $errors = [];

        if (mb_strlen($username) < 3 || mb_strlen($username) > 50) {
            $errors[] = 'Le pseudo doit contenir entre 3 et 50 caractères.';
        } elseif ($this->userModel->findByUsername($username)) {
            $errors[] = 'Ce pseudo est déjà utilisé.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'L’adresse e-mail n’est pas valide.';
        } elseif ($this->userModel->findByEmail($email)) {
            $errors[] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if (strlen($password) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        if ($password !== $passwordConfirm) {
            $errors[] = 'Les deux mots de passe ne correspondent pas.';
        }

        if ($errors) {
            $this->app->render('register', [
                'title' => 'Créer un compte',
                'errors' => $errors,
                'username' => $username,
                'email' => $email,
            ]);
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $userId = $this->userModel->create(
            $username,
            $email,
            $passwordHash
        );

        $verificationToken = $this->emailVerificationModel->create($userId);

        $this->app->render('register_success', [
            'title' => 'Compte créé',
            'email' => $email,
            'verificationToken' => $verificationToken,
        ]);

    }

    public function verifyEmail(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));

        if ($token === '') {
            $this->app->render('verify_email', [
                'success' => false,
                'message' => 'Lien de validation invalide.'
            ]);
            return;
        }

        $verification = $this->emailVerificationModel->findValidToken($token);

        if (!$verification) {
            $this->app->render('verify_email', [
                'success' => false,
                'message' => 'Ce lien de validation est invalide ou a expiré.'
            ]);
            return;
        }

        $userId = (int) $verification['user_id'];

        $this->userModel->verifyEmail($userId);
        $this->emailVerificationModel->deleteForUser($userId);

        $this->app->render('verify_email', [
            'success' => true,
            'message' => 'Votre adresse e-mail a bien été validée.'
        ]);
    }

    public function login(): void
    {
        $this->app->render('login', [
            'title' => 'Connexion'
        ]);
    }

    public function loginPost(): void
    {
        $login = trim((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $user = $this->userModel->findByLogin($login);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->app->render('login', [
                'title' => 'Connexion',
                'error' => 'Identifiant ou mot de passe incorrect.',
                'login' => $login,
            ]);
            return;
        }

        if ($user['email_verified_at'] === null) {
            $this->app->render('login', [
                'title' => 'Connexion',
                'error' => 'Vous devez d’abord valider votre adresse e-mail.',
                'login' => $login,
            ]);
            return;
        }

        $this->session->set('user_id', (int) $user['id']);
        $this->session->set('username', $user['username']);

        $this->app->redirect('library');
    }

    public function logout(): void
    {
        $this->session->clear();

        $this->app->redirect('login');
    }
}