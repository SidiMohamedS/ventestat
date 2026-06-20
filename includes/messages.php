<?php
// includes/messages.php

/**
 * Stocke un message flash en session.
 * @param string $type 'success', 'danger', 'warning', 'info'
 * @param string $text Le message à afficher
 */
function setFlash(string $type, string $text): void {
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}

/**
 * Récupère et supprime le message flash (à appeler une seule fois).
 */
function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Affiche le message flash sous forme d'alerte Bootstrap.
 */
function renderFlash(): void {
    $flash = getFlash();
    if ($flash) {
        $type = htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8');
        $text = htmlspecialchars($flash['text'], ENT_QUOTES, 'UTF-8');
        echo "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>";
        echo $text;
        echo "<button type='button' class='btn-close' data-bs-dismiss='alert'></button>";
        echo "</div>";
    }
}