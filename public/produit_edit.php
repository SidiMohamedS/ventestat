<?php
// public/produit_edit.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/messages.php';

requireLogin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    setFlash('danger', "ID de produit invalide.");
    header('Location: /produits.php');
    exit;
}

// Récupération du produit
$stmt = $pdo->prepare("SELECT * FROM produits WHERE id = :id");
$stmt->execute(['id' => $id]);
$produit = $stmt->fetch();

if (!$produit) {
    setFlash('danger', "Produit introuvable.");
    header('Location: /produits.php');
    exit;
}

$erreurs = [];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $libelle   = trim($_POST['libelle']   ?? '');
    $categorie = trim($_POST['categorie'] ?? '');
    $prix      = $_POST['prix']           ?? '';
    $stock     = $_POST['stock']           ?? '';

    if ($libelle === '')                 $erreurs[] = "Le libellé est obligatoire.";
    if ($categorie === '')               $erreurs[] = "La catégorie est obligatoire.";
    if (!is_numeric($prix) || $prix < 0) $erreurs[] = "Prix invalide.";
    if (!ctype_digit($stock) || $stock < 0) $erreurs[] = "Stock invalide.";

    if (empty($erreurs)) {
        try {
            $stmt = $pdo->prepare(
                "UPDATE produits
                 SET libelle = :libelle, categorie = :categorie,
                     prix = :prix, stock = :stock
                 WHERE id = :id"
            );
            $stmt->execute([
                'libelle'   => $libelle,
                'categorie' => $categorie,
                'prix'      => (float)$prix,
                'stock'     => (int)$stock,
                'id'        => $id,
            ]);
            setFlash('success', "Produit « " . $libelle . " » modifié.");
            header('Location: /produits.php');
            exit;
        } catch (PDOException $e) {
            error_log('Erreur modif produit : ' . $e->getMessage());
            $erreurs[] = "Erreur technique.";
        }
    }

    // En cas d'erreur, on met à jour $produit avec les valeurs saisies
    $produit = array_merge($produit, $_POST);
}

$pageTitle = "Modifier un produit";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container mt-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/produits.php">Produits</a></li>
            <li class="breadcrumb-item active">Modifier</li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="bi bi-pencil-square"></i>
                        Modifier le produit
                    </h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($erreurs)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($erreurs as $err): ?>
                                    <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" novalidate>
                        <div class="mb-3">
                            <label for="libelle" class="form-label">Libellé *</label>
                            <input type="text" class="form-control" id="libelle" name="libelle"
                                   value="<?= htmlspecialchars($produit['libelle'], ENT_QUOTES, 'UTF-8') ?>"
                                   required maxlength="150">
                        </div>

                        <div class="mb-3">
                            <label for="categorie" class="form-label">Catégorie *</label>
                            <input type="text" class="form-control" id="categorie" name="categorie"
                                   value="<?= htmlspecialchars($produit['categorie'], ENT_QUOTES, 'UTF-8') ?>"
                                   required maxlength="80">
                        </div>

                        <div class="row g-2">
                            <div class="col-6">
                                <label for="prix" class="form-label">Prix (€) *</label>
                                <input type="number" class="form-control" id="prix" name="prix"
                                       value="<?= htmlspecialchars($produit['prix'], ENT_QUOTES, 'UTF-8') ?>"
                                       step="0.01" min="0" required>
                            </div>
                            <div class="col-6">
                                <label for="stock" class="form-label">Stock *</label>
                                <input type="number" class="form-control" id="stock" name="stock"
                                       value="<?= htmlspecialchars($produit['stock'], ENT_QUOTES, 'UTF-8') ?>"
                                       min="0" required>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-primary flex-fill">
                                <i class="bi bi-check-lg"></i> Enregistrer
                            </button>
                            <a href="/produits.php" class="btn btn-outline-secondary">
                                Annuler
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>