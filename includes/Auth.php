<?php
// includes/auth.php
// Fonctions utilitaires pour l'authentification

// Démarrer la session si pas déjà fait
if (session_status() === PHP_SESSION_NONE) {
    // Paramètres de session sécurisés
    session_set_cookie_params([
        'lifetime' => 3600,      // 1 heure
        'path'     => '/',
        'secure'   => false,     // true en production (HTTPS)
        'httponly'  => true,     // inaccessible via JS (anti-XSS)
        'samesite' => 'Lax',    // protection CSRF basique
    ]);
    session_start();
}

/**
 * Vérifie si l'utilisateur est connecté.
 * Si non, redirige vers login.php et stoppe le script.
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        // On stocke l'URL demandée pour y revenir après login
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit;
    }
}

/**
 * Retourne true si l'utilisateur est connecté.
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Retourne l'ID de l'utilisateur connecté, ou null.
 */
function currentUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Retourne l'email de l'utilisateur connecté, ou null.
 */
function currentUserEmail(): ?string {
    return $_SESSION['user_email'] ?? null;
}