<?php
// public/vente.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/messages.php';

requireLogin();

// ============================================
// RÉCUPÉRATION DES LISTES (pour les <select>)
// ============================================
$clients = $pdo->query(
    "SELECT id, nom, ville FROM clients ORDER BY nom"
)->fetchAll();

$produits = $pdo->query(
    "SELECT id, libelle, categorie, prix, stock
     FROM produits
     WHERE stock > 0
     ORDER BY categorie, libelle"
)->fetchAll();

$erreurs = [];
$valeurs = ['client_id' => '', 'produit_id' => '', 'quantite' => '1'];

// ============================================
// TRAITEMENT DU FORMULAIRE (POST)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_id  = (int)($_POST['client_id']  ?? 0);
    $produit_id = (int)($_POST['produit_id'] ?? 0);
    $quantite   = (int)($_POST['quantite']   ?? 0);

    // Sauvegarde des valeurs pour ré-affichage en cas d'erreur
    $valeurs = [
        'client_id'  => $client_id,
        'produit_id' => $produit_id,
        'quantite'   => $quantite,
    ];

    // 1. VALIDATION CÔTÉ SERVEUR
    if ($client_id <= 0)  $erreurs[] = "Veuillez sélectionner un client.";
    if ($produit_id <= 0) $erreurs[] = "Veuillez sélectionner un produit.";
    if ($quantite <= 0)   $erreurs[] = "La quantité doit être supérieure à 0.";

    // 2. VÉRIFICATIONS MÉTIER (si pas d'erreurs de validation)
    if (empty($erreurs)) {
        // Vérifier que le client existe
        $stmt = $pdo->prepare("SELECT id FROM clients WHERE id = :id");
        $stmt->execute(['id' => $client_id]);
        if (!$stmt->fetch()) {
            $erreurs[] = "Client inexistant.";
        }

        // ⚠️ VÉRIFICATION DU STOCK AVEC VERROU (FOR UPDATE)
        // C'est CRUCIAL pour éviter les race conditions !
        $stmt = $pdo->prepare(
            "SELECT id, libelle, prix, stock
             FROM produits
             WHERE id = :id
             FOR UPDATE"   // 🔒 Verrou exclusif sur la ligne
        );
        $stmt->execute(['id' => $produit_id]);
        $produit = $stmt->fetch();

        if (!$produit) {
            $erreurs[] = "Produit inexistant.";
        } elseif ($produit['stock'] < $quantite) {
            $erreurs[] = "Stock insuffisant pour « {$produit['libelle']} » "
                       . "(disponible : {$produit['stock']}, demandé : $quantite).";
        }
    }

    // 3. EXÉCUTION DE LA TRANSACTION (si aucune erreur)
    if (empty($erreurs)) {
        try {
            $pdo->beginTransaction();

            // 3a. Insérer la vente
            $stmt = $pdo->prepare(
                "INSERT INTO ventes (client_id, produit_id, quantite, date_vente)
                 VALUES (:client_id, :produit_id, :quantite, NOW())"
            );
            $stmt->execute([
                'client_id'  => $client_id,
                'produit_id' => $produit_id,
                'quantite'   => $quantite,
            ]);

            // 3b. Décrémenter le stock
            // ⚠️ On utilise "stock - :q" et non une valeur calculée en PHP
            // pour éviter les race conditions
            $stmt = $pdo->prepare(
                "UPDATE produits
                 SET stock = stock - :q1
                 WHERE id = :id AND stock >= :q2"
            );
            $stmt->execute([
                'q1' => $quantite,
                'q2' => $quantite,
                'id' => $produit_id,
            ]);

            // Double-check : si aucune ligne affectée, c'est que le stock
            // a changé entre-temps (autre vente simultanée)
            if ($stmt->rowCount() === 0) {
                throw new RuntimeException(
                    "Le stock a changé entre-temps. Veuillez réessayer."
                );
            }

            // ✅ Validation de la transaction
            $pdo->commit();

            // Message de succès
            setFlash(
                'success',
                "Vente enregistrée : {$quantite} × {$produit['libelle']} "
                . "pour un montant de "
                . number_format($quantite * $produit['prix'], 2, ',', ' ') . " €"
            );

            // Redirection (pattern Post/Redirect/Get)
            header('Location: /vente.php');
            exit;

        } catch (Exception $e) {
            // ❌ Annulation de la transaction
            $pdo->rollBack();
            error_log('Erreur transaction vente : ' . $e->getMessage());
            $erreurs[] = "Erreur technique : " . $e->getMessage();
        }
    }
}

$pageTitle = "Nouvelle vente";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container mt-4">
    <h1>🛒 Enregistrer une vente</h1>

    <?= renderFlash() ?>

    <?php if (!empty($erreurs)): ?>
        <div class="alert alert-danger">
            <strong>Erreur(s) :</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($erreurs as $err): ?>
                    <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0">
                        <i class="bi bi-cart-plus"></i> Nouvelle vente
                    </h4>
                </div>
                <div class="card-body">
                    <form method="POST" action="/vente.php" novalidate>

                        <!-- CLIENT -->
                        <div class="mb-3">
                            <label for="client_id" class="form-label">Client *</label>
                            <select class="form-select" id="client_id" name="client_id" required>
                                <option value="">-- Sélectionner un client --</option>
                                <?php foreach ($clients as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>"
                                        <?= $c['id'] == $valeurs['client_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['nom'], ENT_QUOTES, 'UTF-8') ?>
                                        (<?= htmlspecialchars($c['ville'] ?? '—', ENT_QUOTES, 'UTF-8') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- PRODUIT -->
                        <div class="mb-3">
                            <label for="produit_id" class="form-label">Produit *</label>
                            <select class="form-select" id="produit_id" name="produit_id" required>
                                <option value="">-- Sélectionner un produit --</option>
                                <?php foreach ($produits as $p): ?>
                                    <option value="<?= (int)$p['id'] ?>"
                                            data-prix="<?= (float)$p['prix'] ?>"
                                            data-stock="<?= (int)$p['stock'] ?>"
                                        <?= $p['id'] == $valeurs['produit_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['libelle'], ENT_QUOTES, 'UTF-8') ?>
                                        — <?= number_format($p['prix'], 2, ',', ' ') ?> €
                                        (stock : <?= (int)$p['stock'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (empty($produits)): ?>
                                <div class="alert alert-warning mt-2 mb-0">
                                    ⚠️ Aucun produit en stock.
                                    <a href="/produits.php">Gérer le catalogue</a>.
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- QUANTITÉ -->
                        <div class="mb-3">
                            <label for="quantite" class="form-label">Quantité *</label>
                            <input type="number"
                                   class="form-control"
                                   id="quantite"
                                   name="quantite"
                                   value="<?= htmlspecialchars($valeurs['quantite'], ENT_QUOTES, 'UTF-8') ?>"
                                   min="1"
                                   required>
                            <div class="form-text">
                                La quantité sera vérifiée par rapport au stock disponible.
                            </div>
                        </div>

                        <!-- MONTANT ESTIMÉ (calculé en JS) -->
                        <div class="mb-3 p-3 bg-light rounded">
                            <strong>Montant estimé :</strong>
                            <span id="montant-estime" class="fs-4 text-success fw-bold">0,00 €</span>
                        </div>

                        <!-- BOUTONS -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success flex-fill">
                                <i class="bi bi-check-lg"></i> Enregistrer la vente
                            </button>
                            <a href="/index.php" class="btn btn-outline-secondary">
                                Annuler
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================
     JAVASCRIPT : calcul dynamique du montant
     ============================================ -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const produitSelect = document.getElementById('produit_id');
    const quantiteInput = document.getElementById('quantite');
    const montantSpan   = document.getElementById('montant-estime');

    function updateMontant() {
        const option = produitSelect.options[produitSelect.selectedIndex];
        const prix   = parseFloat(option.dataset.prix || 0);
        const stock  = parseInt(option.dataset.stock || 0);
        const qte    = parseInt(quantiteInput.value || 0);

        // Mise à jour du montant
        const montant = prix * qte;
        montantSpan.textContent = montant.toLocaleString('fr-FR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + ' €';

        // Alerte si quantité > stock
        if (qte > stock && stock > 0) {
            quantiteInput.classList.add('is-invalid');
            quantiteInput.setAttribute('max', stock);
        } else {
            quantiteInput.classList.remove('is-invalid');
            quantiteInput.removeAttribute('max');
        }
    }

    produitSelect.addEventListener('change', updateMontant);
    quantiteInput.addEventListener('input', updateMontant);

    // Calcul initial
    updateMontant();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>