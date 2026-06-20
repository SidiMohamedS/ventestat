<?php
// config/db.php - Connexion PDO centralisée

// On masque les erreurs PHP pour ne pas exposer d'infos sensibles
// (en dev, tu peux mettre E_ALL)
error_reporting(E_ALL);
ini_set('display_errors', 0);

$DB_HOST = 'localhost';
$DB_NAME = 'ventestat';
$DB_USER = 'root';          // à adapter
$DB_PASS = 'B@k00223';              // à adapter

$dsn = "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4";

$options = [
    // 1. Mode erreur = exceptions (on peut faire try/catch)
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    // 2. Fetch par défaut en tableau associatif (moins de boilerplate)
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // 3. Vraies requêtes préparées (pas émulées) → meilleure sécurité
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    // On log l'erreur réelle, mais on affiche un message générique
    error_log('Erreur BDD : ' . $e->getMessage());
    die('Erreur de connexion à la base de données.');
}