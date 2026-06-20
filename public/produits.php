<?php
// public/produits.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/messages.php';

requireLogin();

// ============================================
// TRAITEMENT DU FORMULAIRE D'AJOUT (POST)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $libelle   = trim($_POST['libelle']   ?? '');
    $categorie = trim($_POST['categorie'] ?? '');
    $prix      = $_POST['prix']           ?? '';
    $stock     = $_POST['stock']           ?? '';

    // Validation serveur
    $erreurs = [];
    if ($libelle === '')                $erreurs[] = "Le libellé est obligatoire.";
    if ($categorie === '')              $erreurs[] = "La catégorie est obligatoire.";
    if (!is_numeric($prix) || $prix < 0) $erreurs[] = "Le prix doit être un nombre positif.";
    if (!ctype_digit($stock) || $stock < 0) $erreurs[] = "Le stock doit être un entier positif.";

    if (empty($erreurs)) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO produits (libelle, categorie, prix, stock)
                 VALUES (:libelle, :categorie, :prix, :stock)"
            );
            $stmt->execute([
                'libelle'   => $libelle,
                'categorie' => $categorie,
                'prix'      => (float)$prix,
                'stock'     => (int)$stock,
            ]);
            setFlash('success', "Produit « " . $libelle . " » ajouté avec succès.");
            header('Location: /produits.php');
            exit;
        } catch (PDOException $e) {
            error_log('Erreur ajout produit : ' . $e->getMessage());
            $erreurs[] = "Erreur technique lors de l'ajout.";
        }
    }
}

// ============================================
// RÉCUPÉRATION DE LA LISTE AVEC PAGINATION (GET)
// ============================================
$recherche  = trim($_GET['recherche']  ?? '');
$filtreCat  = trim($_GET['categorie']  ?? '');
$page       = max(1, (int)($_GET['page'] ?? 1));  // page minimum = 1
$parPage    = 10;  // nombre de produits par page

// Construction de la requête de base
$sql = "SELECT * FROM produits WHERE 1=1";
$params = [];

if ($recherche !== '') {
    $sql .= " AND libelle LIKE :recherche";
    $params['recherche'] = "%$recherche%";
}
if ($filtreCat !== '') {
    $sql .= " AND categorie = :cat";
    $params['cat'] = $filtreCat;
}

// Compter le nombre TOTAL de produits (pour la pagination)
$sqlCount = "SELECT COUNT(*) as total FROM produits WHERE 1=1";
$paramsCount = [];
if ($recherche !== '') {
    $sqlCount .= " AND libelle LIKE :recherche";
    $paramsCount['recherche'] = "%$recherche%";
}
if ($filtreCat !== '') {
    $sqlCount .= " AND categorie = :cat";
    $paramsCount['cat'] = $filtreCat;
}

$stmtCount = $pdo->prepare($sqlCount);
$stmtCount->execute($paramsCount);
$total = (int)$stmtCount->fetch()['total'];

// Calcul du nombre de pages
$nbPages = max(1, (int)ceil($total / $parPage));

// Sécurité : si la page demandée dépasse le nombre de pages, on prend la dernière
if ($page > $nbPages) {
    $page = $nbPages;
}

// Calcul de l'offset
$offset = ($page - 1) * $parPage;

// Ajout de ORDER BY, LIMIT et OFFSET
$sql .= " ORDER BY categorie, libelle LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);

// Bind des paramètres (attention : limit et offset doivent être des entiers)
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue('limit', $parPage, PDO::PARAM_INT);
$stmt->bindValue('offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$produits = $stmt->fetchAll();

// Récupération des catégories distinctes pour le filtre
$categories = $pdo->query(
    "SELECT DISTINCT categorie FROM produits ORDER BY categorie"
)->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = "Produits";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container mt-4">
    <h1>📦 Gestion des produits</h1>

    <?= renderFlash() ?>

    <?php if (!empty($erreurs)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($erreurs as $err): ?>
                    <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- =========================================
         FORMULAIRE DE RECHERCHE
         ========================================= -->
    <div class="card mb-4">
        <div class="card-body">
              <form method="GET" class="row g-2 align-items-end">
                <!-- On remet page=1 à chaque recherche -->
                <input type="hidden" name="page" value="1">

                <div class="col-md-5">
                    <label class="form-label">Recherche</label>
                    <input type="text" name="recherche" class="form-control"
                           value="<?= htmlspecialchars($recherche, ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="Nom du produit...">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Catégorie</label>
                    <select name="categorie" class="form-select">
                        <option value="">-- Toutes --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>"
                                <?= $cat === $filtreCat ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">
                        <i class="bi bi-search"></i> Filtrer
                    </button>
                    <a href="/produits.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-4">
        <!-- =========================================
             COLONNE GAUCHE : LISTE DES PRODUITS
             ========================================= -->
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        Catalogue
                        <span class="badge bg-secondary"><?= count($produits) ?></span>
                    </h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Libellé</th>
                                <th>Catégorie</th>
                                <th class="text-end">Prix</th>
                                <th class="text-end">Stock</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($produits)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">
                                    Aucun produit trouvé.
                                </td></tr>
                            <?php else: ?>
                                <?php foreach ($produits as $p): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($p['libelle'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <span class="badge bg-info text-dark">
                                                <?= htmlspecialchars($p['categorie'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <?= number_format($p['prix'], 2, ',', ' ') ?> €
                                        </td>
                                        <td class="text-end">
                                            <?php if ($p['stock'] < 5): ?>
                                                <span class="badge bg-danger"><?= (int)$p['stock'] ?></span>
                                            <?php else: ?>
                                                <?= (int)$p['stock'] ?>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="/produit_edit.php?id=<?= (int)$p['id'] ?>"
                                               class="btn btn-sm btn-outline-primary" title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="/produit_delete.php?id=<?= (int)$p['id'] ?>"
                                               class="btn btn-sm btn-outline-danger" title="Supprimer">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                                    </div>

                <!-- =========================================
                     PAGINATION
                     ========================================= -->
                <?php if ($nbPages > 1): ?>
                    <div class="card-footer bg-white">
                        <nav aria-label="Pagination des produits">
                            <ul class="pagination justify-content-center mb-0">
                                <!-- Page précédente -->
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                        <i class="bi bi-chevron-left"></i> Précédent
                                    </a>
                                </li>

                                <!-- Numéros de pages -->
                                <?php
                                // Afficher au max 5 pages autour de la page courante
                                $start = max(1, $page - 2);
                                $end   = min($nbPages, $page + 2);

                                if ($start > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>">1</a>
                                    </li>
                                    <?php if ($start > 2): ?>
                                        <li class="page-item disabled"><span class="page-link">…</span></li>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php for ($i = $start; $i <= $end; $i++): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($end < $nbPages): ?>
                                    <?php if ($end < $nbPages - 1): ?>
                                        <li class="page-item disabled"><span class="page-link">…</span></li>
                                    <?php endif; ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $nbPages])) ?>">
                                            <?= $nbPages ?>
                                        </a>
                                    </li>
                                <?php endif; ?>

                                <!-- Page suivante -->
                                <li class="page-item <?= $page >= $nbPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                        Suivant <i class="bi bi-chevron-right"></i>
                                    </a>
                                </li>
                            </ul>
                        </nav>

                        <!-- Info : affichage "Page X sur Y (Z produits)" -->
                        <div class="text-center text-muted small mt-2">
                            Page <?= $page ?> sur <?= $nbPages ?>
                            — <?= $total ?> produit<?= $total > 1 ? 's' : '' ?> au total
                            — Affichage de <?= $offset + 1 ?> à <?= min($offset + $parPage, $total) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- =========================================
             COLONNE DROITE : FORMULAIRE D'AJOUT
             ========================================= -->
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Ajouter un produit</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="/produits.php" novalidate>
                        <div class="mb-3">
                            <label for="libelle" class="form-label">Libellé *</label>
                            <input type="text" class="form-control" id="libelle" name="libelle"
                                   value="<?= htmlspecialchars($_POST['libelle'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                   required maxlength="150">
                        </div>

                        <div class="mb-3">
                            <label for="categorie" class="form-label">Catégorie *</label>
                            <input type="text" class="form-control" id="categorie" name="categorie"
                                   value="<?= htmlspecialchars($_POST['categorie'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                   required maxlength="80"
                                   list="liste-categories">
                            <datalist id="liste-categories">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>

                        <div class="row g-2">
                            <div class="col-6">
                                <label for="prix" class="form-label">Prix (€) *</label>
                                <input type="number" class="form-control" id="prix" name="prix"
                                       value="<?= htmlspecialchars($_POST['prix'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                       step="0.01" min="0" required>
                            </div>
                            <div class="col-6">
                                <label for="stock" class="form-label">Stock *</label>
                                <input type="number" class="form-control" id="stock" name="stock"
                                       value="<?= htmlspecialchars($_POST['stock'] ?? '0', ENT_QUOTES, 'UTF-8') ?>"
                                       min="0" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100 mt-3">
                            <i class="bi bi-check-lg"></i> Ajouter
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>