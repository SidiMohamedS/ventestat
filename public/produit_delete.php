<?php
// public/produit_delete.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/messages.php';

requireLogin();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    setFlash('danger', "ID invalide.");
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

// ============================================
// CONFIRMATION DE SUPPRESSION (POST)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $pdo->prepare("DELETE FROM produits WHERE id = :id");
        $stmt->execute(['id' => $id]);
        setFlash('success', "Produit « " . $produit['libelle'] . " » supprimé.");
    } catch (PDOException $e) {
        error_log('Erreur suppression : ' . $e->getMessage());
        // En cas d'erreur de contrainte FK
        if ($e->getCode() === '23000') {
            setFlash('warning',
                "Impossible de supprimer : le produit est utilisé dans des ventes.");
        } else {
            setFlash('danger', "Erreur technique lors de la suppression.");
        }
    }
    header('Location: /produits.php');
    exit;
}

// ============================================
// AFFICHAGE DE LA CONFIRMATION (GET)
// ============================================
$pageTitle = "Supprimer un produit";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm border-danger">
                <div class="card-header bg-danger text-white">
                    <h4 class="mb-0">
                        <i class="bi bi-exclamation-triangle"></i>
                        Confirmer la suppression
                    </h4>
                </div>
                <div class="card-body text-center">
                    <p class="fs-5">
                        Voulez-vous vraiment supprimer le produit :
                    </p>
                    <p class="fw-bold text-danger fs-4">
                        « <?= htmlspecialchars($produit['libelle'], ENT_QUOTES, 'UTF-8') ?> »
                    </p>
                    <p class="text-muted small">
                        Catégorie : <?= htmlspecialchars($produit['categorie'], ENT_QUOTES, 'UTF-8') ?>
                        — Prix : <?= number_format($produit['prix'], 2, ',', ' ') ?> €
                        — Stock : <?= (int)$produit['stock'] ?>
                    </p>

                    <div class="d-flex gap-2 justify-content-center mt-4">
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="id" value="<?= (int)$produit['id'] ?>">
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-trash"></i> Oui, supprimer
                            </button>
                        </form>
                        <a href="/produits.php" class="btn btn-outline-secondary">
                            Annuler
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>