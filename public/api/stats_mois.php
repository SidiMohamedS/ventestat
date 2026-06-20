<?php
// public/api/stats_mois.php
// API REST renvoyant le CA mensuel au format JSON

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';

requireLogin();

// Indiquer que la réponse est du JSON
header('Content-Type: application/json; charset=utf-8');

try {
    $stmt = $pdo->query("
        SELECT DATE_FORMAT(v.date_vente, '%Y-%m') AS mois,
               SUM(p.prix * v.quantite) AS ca,
               COUNT(DISTINCT v.id) AS nb_ventes
        FROM ventes v
        JOIN produits p ON p.id = v.produit_id
        GROUP BY mois
        ORDER BY mois ASC
    ");

    $data = $stmt->fetchAll();

    // Renvoyer le JSON
    echo json_encode([
        'success' => true,
        'data'    => $data,
        'count'   => count($data)
    ], JSON_NUMERIC_CHECK);

} catch (PDOException $e) {
    error_log('Erreur API stats_mois : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Erreur serveur'
    ]);
}