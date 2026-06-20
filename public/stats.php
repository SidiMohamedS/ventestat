<?php
// public/stats.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

// ============================================
// 1. CA TOTAL
// ============================================
$caTotal = $pdo->query("
    SELECT COALESCE(SUM(p.prix * v.quantite), 0) AS ca_total
    FROM ventes v
    JOIN produits p ON p.id = v.produit_id
")->fetch()['ca_total'];

// ============================================
// 2. NOMBRE TOTAL DE VENTES
// ============================================
$nbVentes = $pdo->query("SELECT COUNT(*) AS total FROM ventes")->fetch()['total'];

// ============================================
// 3. PANIER MOYEN
// ============================================
$panierMoyen = $pdo->query("
    SELECT COALESCE(AVG(montant), 0) AS panier
    FROM (
        SELECT SUM(p.prix * v.quantite) AS montant
        FROM ventes v
        JOIN produits p ON p.id = v.produit_id
        GROUP BY v.id
    ) AS montants
")->fetch()['panier'];

// ============================================
// 4. CA PAR CATÉGORIE
// ============================================
$caParCategorie = $pdo->query("
    SELECT p.categorie,
           SUM(p.prix * v.quantite) AS ca,
           SUM(v.quantite) AS qte_vendue
    FROM ventes v
    JOIN produits p ON p.id = v.produit_id
    GROUP BY p.categorie
    ORDER BY ca DESC
")->fetchAll();

// ============================================
// 5. TOP 5 PRODUITS
// ============================================
$topProduits = $pdo->query("
    SELECT p.libelle,
           p.categorie,
           SUM(v.quantite) AS qte_vendue,
           SUM(p.prix * v.quantite) AS ca
    FROM ventes v
    JOIN produits p ON p.id = v.produit_id
    GROUP BY p.id, p.libelle, p.categorie
    ORDER BY qte_vendue DESC
    LIMIT 5
")->fetchAll();

// ============================================
// 6. CA PAR MOIS (pour le graphique)
// ============================================
$caParMois = $pdo->query("
    SELECT DATE_FORMAT(v.date_vente, '%Y-%m') AS mois,
           SUM(p.prix * v.quantite) AS ca
    FROM ventes v
    JOIN produits p ON p.id = v.produit_id
    GROUP BY mois
    ORDER BY mois ASC
")->fetchAll();

$pageTitle = "Statistiques";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid mt-4">
    <h1 class="mb-4">📊 Tableau de bord analytique</h1>

    <!-- =========================================
         CARTES DES INDICATEURS CLÉS
         ========================================= -->
    <div class="row g-4 mb-4">
        <!-- CA Total -->
        <div class="col-md-4">
            <div class="card border-primary h-100 shadow-sm">
                <div class="card-body text-center">
                    <div class="text-muted small text-uppercase">Chiffre d'affaires total</div>
                    <div class="display-5 fw-bold text-primary mt-2">
                        <?= number_format($caTotal, 2, ',', ' ') ?> €
                    </div>
                </div>
                <div class="card-footer bg-primary text-white text-center">
                    <i class="bi bi-cash-stack"></i> Cumul global
                </div>
            </div>
        </div>

        <!-- Nombre de ventes -->
        <div class="col-md-4">
            <div class="card border-success h-100 shadow-sm">
                <div class="card-body text-center">
                    <div class="text-muted small text-uppercase">Nombre de ventes</div>
                    <div class="display-5 fw-bold text-success mt-2">
                        <?= (int)$nbVentes ?>
                    </div>
                </div>
                <div class="card-footer bg-success text-white text-center">
                    <i class="bi bi-receipt"></i> Transactions
                </div>
            </div>
        </div>

        <!-- Panier moyen -->
        <div class="col-md-4">
            <div class="card border-warning h-100 shadow-sm">
                <div class="card-body text-center">
                    <div class="text-muted small text-uppercase">Panier moyen</div>
                    <div class="display-5 fw-bold text-warning mt-2">
                        <?= number_format($panierMoyen, 2, ',', ' ') ?> €
                    </div>
                </div>
                <div class="card-footer bg-warning text-dark text-center">
                    <i class="bi bi-cart-check"></i> Par transaction
                </div>
            </div>
        </div>
    </div>

    <!-- =========================================
         GRAPHIQUES
         ========================================= -->
    <div class="row g-4 mb-4">
        <!-- Graphique CA par mois (LIGNES) -->
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="bi bi-graph-up"></i> Évolution du CA mensuel
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="chartMois" height="100"></canvas>
                </div>
            </div>
        </div>

        <!-- Graphique CA par catégorie (DOUGHNUT) -->
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="bi bi-pie-chart"></i> Répartition par catégorie
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="chartCategorie"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- =========================================
         TABLEAUX DE DÉTAIL
         ========================================= -->
    <div class="row g-4">
        <!-- Top 5 produits -->
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="bi bi-trophy"></i> Top 5 des produits vendus
                    </h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Produit</th>
                                <th>Catégorie</th>
                                <th class="text-end">Qté</th>
                                <th class="text-end">CA</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topProduits as $i => $p): ?>
                                <tr>
                                    <td>
                                        <?php if ($i === 0): ?>
                                            <span class="badge bg-warning text-dark">🥇 1</span>
                                        <?php elseif ($i === 1): ?>
                                            <span class="badge bg-secondary">🥈 2</span>
                                        <?php elseif ($i === 2): ?>
                                            <span class="badge bg-danger">🥉 3</span>
                                        <?php else: ?>
                                            <span class="badge bg-light text-dark"><?= $i + 1 ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($p['libelle'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <span class="badge bg-info text-dark">
                                            <?= htmlspecialchars($p['categorie'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold"><?= (int)$p['qte_vendue'] ?></td>
                                    <td class="text-end">
                                        <?= number_format($p['ca'], 2, ',', ' ') ?> €
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- CA par catégorie (tableau) -->
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="bi bi-bar-chart"></i> CA par catégorie
                    </h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Catégorie</th>
                                <th class="text-end">Quantités</th>
                                <th class="text-end">CA</th>
                                <th class="text-end">Part</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($caParCategorie as $c): ?>
                                <?php
                                    $part = $caTotal > 0 ? ($c['ca'] / $caTotal) * 100 : 0;
                                ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-info text-dark">
                                            <?= htmlspecialchars($c['categorie'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="text-end"><?= (int)$c['qte_vendue'] ?></td>
                                    <td class="text-end fw-bold">
                                        <?= number_format($c['ca'], 2, ',', ' ') ?> €
                                    </td>
                                    <td class="text-end">
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar bg-info"
                                                 role="progressbar"
                                                 style="width: <?= $part ?>%"
                                                 aria-valuenow="<?= $part ?>"
                                                 aria-valuemin="0"
                                                 aria-valuemax="100">
                                                <?= number_format($part, 1) ?>%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================
     CHART.JS — Chargement de la librairie
     ============================================ -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {

    // =========================================
    // GRAPHIQUE 1 : Évolution du CA mensuel (LIGNES)
    // =========================================
    const dataMois = <?= json_encode($caParMois, JSON_NUMERIC_CHECK) ?>;

    new Chart(document.getElementById('chartMois'), {
        type: 'line',
        data: {
            labels: dataMois.map(d => d.mois),
            datasets: [{
                label: 'CA mensuel (€)',
                data: dataMois.map(d => parseFloat(d.ca)),
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.3,
                pointRadius: 5,
                pointHoverRadius: 8,
                pointBackgroundColor: '#0d6efd'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            return ctx.parsed.y.toLocaleString('fr-FR', {
                                style: 'currency',
                                currency: 'EUR'
                            });
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString('fr-FR') + ' €';
                        }
                    }
                }
            }
        }
    });

    // =========================================
    // GRAPHIQUE 2 : Répartition par catégorie (DOUGHNUT)
    // =========================================
    const dataCategorie = <?= json_encode($caParCategorie, JSON_NUMERIC_CHECK) ?>;
    const couleurs = ['#0d6efd', '#198754', '#ffc107', '#dc3545', '#6f42c1', '#0dcaf0'];

    new Chart(document.getElementById('chartCategorie'), {
        type: 'doughnut',
        data: {
            labels: dataCategorie.map(d => d.categorie),
            datasets: [{
                data: dataCategorie.map(d => parseFloat(d.ca)),
                backgroundColor: couleurs,
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { padding: 15 }
                },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                            const pct = ((ctx.parsed / total) * 100).toFixed(1);
                            return ctx.label + ': '
                                + ctx.parsed.toLocaleString('fr-FR', {
                                    style: 'currency',
                                    currency: 'EUR'
                                })
                                + ' (' + pct + '%)';
                        }
                    }
                }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>