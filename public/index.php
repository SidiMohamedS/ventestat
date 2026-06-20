<?php
// public/index.php
require_once __DIR__ . '/../includes/auth.php';

// Protection : redirige vers login si pas connecté
requireLogin();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <h1>Bienvenue sur VenteStat 👋</h1>
            <p class="lead">
                Connecté en tant que
                <strong><?= htmlspecialchars(currentUserEmail(), ENT_QUOTES, 'UTF-8') ?></strong>
            </p>
        </div>
    </div>

    <!-- Cartes d'accès rapide -->
    <div class="row g-4 mt-2">
        <div class="col-md-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body text-center">
                    <h3>📦</h3>
                    <h5 class="card-title">Produits</h5>
                    <p class="card-text">Gérer le catalogue</p>
                    <a href="/produits.php" class="btn btn-primary">Voir</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h--100 shadow-sm">
                <div class="card-body text-center">
                    <h3>🛒</h3>
                    <h5 class="card-title">Ventes</h5>
                    <p class="card-text">Enregistrer une vente</p>
                    <a href="/vente.php" class="btn btn-success">Nouvelle vente</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body text-center">
                    <h3>📊</h3>
                    <h5 class="card-title">Statistiques</h5>
                    <p class="card-text">Tableau de bord analytique</p>
                    <a href="/stats.php" class="btn btn-info">Voir</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>