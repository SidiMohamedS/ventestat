<?php
// public/logout.php
require_once __DIR__ . '/../includes/auth.php';

// Vider toutes les variables de session
$_SESSION = [];

// Supprimer le cookie de session (sinon il reste dans le navigateur)
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Détruire la session côté serveur
session_destroy();

// Rediriger vers la page de login
header('Location: /login.php');
exit;