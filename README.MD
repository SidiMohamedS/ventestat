# VenteStat

Mini-plateforme de gestion et d'analyse des ventes pour PME.

## Installation

1. Cloner le dépôt
2. Importer `sql/schema.sql` puis `sql/seed.sql` dans MySQL
3. Adapter les identifiants dans `config/db.php`
4. Lancer un serveur PHP : `php -S localhost:8000 -t public`
5. Ouvrir http://localhost:8000

## Comptes de test
- Email : admin@ventestat.com
- Mot de passe : admin123

## Stack technique
- PHP 8 + PDO (requêtes préparées)
- MySQL 8 + InnoDB
- Bootstrap 5 (interface responsive)
- Chart.js (graphiques)