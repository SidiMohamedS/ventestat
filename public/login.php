<?php
// public/login.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Si déjà connecté → rediriger vers l'accueil
if (isLoggedIn()) {
    header('Location: /index.php');
    exit;
}

$erreur = '';
$email  = '';

// Traitement du formulaire (méthode POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // 1. Validation basique côté serveur (ne jamais faire confiance au client)
    if ($email === '' || $password === '') {
        $erreur = 'Veuillez remplir tous les champs.';
    }
    // 2. Validation du format email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Adresse email invalide.';
    }
    else {
        try {
            // 3. REQUÊTE PRÉPARÉE — anti-injection SQL
            $stmt = $pdo->prepare(
                "SELECT id, email, mdp_hash FROM utilisateurs WHERE email = :email LIMIT 1"
            );
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            // 4. Vérification du mot de passe avec password_verify
            if ($user && password_verify($password, $user['mdp_hash'])) {
                // ✅ Authentification réussie

                // Régénérer l'ID de session (anti "session fixation")
                session_regenerate_id(true);

                // Stocker les infos en session
                $_SESSION['user_id']    = (int)$user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['login_time'] = time();

                // Rediriger vers la page demandée ou l'accueil
                $redirect = $_SESSION['redirect_after_login'] ?? '/index.php';
                unset($_SESSION['redirect_after_login']);
                header('Location: ' . $redirect);
                exit;
            } else {
                // ❌ Échec
                // ⚠️ Message volontairement vague :
                // on ne dit pas si c'est l'email ou le mdp qui est faux
                // (sinon on aide un attaquant à deviner les emails valides)
                $erreur = 'Email ou mot de passe incorrect.';

                // Bonne pratique : faire un hash factice pour éviter
                // les attaques par timing (sinon on sait si l'email existe
                // car password_verify est plus long quand il y a un hash)
                if (!$user) {
                    password_verify($password, '$2y$10$dummyhashvaluefordummytimingattack1234567890');
                }
            }
        } catch (PDOException $e) {
            error_log('Erreur login : ' . $e->getMessage());
            $erreur = 'Erreur technique. Réessayez plus tard.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — VenteStat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>
<body class="bg-light">

<div class="container">
    <div class="row justify-content-center mt-5">
        <div class="col-md-5 col-lg-4">
            <div class="card shadow">
                <div class="card-body p-4">
                    <h2 class="text-center mb-4">🔐 VenteStat</h2>

                    <?php if ($erreur): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="/login.php" novalidate>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email"
                                   class="form-control"
                                   id="email"
                                   name="email"
                                   value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                                   required
                                   autofocus>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Mot de passe</label>
                            <input type="password"
                                   class="form-control"
                                   id="password"
                                   name="password"
                                   required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            Se connecter
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>