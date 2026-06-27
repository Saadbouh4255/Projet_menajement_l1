<?php
require_once __DIR__ . '/../config/config.php';

if (estConnecte()) {
    redirect(BASE_URL . '/pages/dashboard.php');
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = nettoyer($_POST['email'] ?? '');
    $password = $_POST['mot_de_passe'] ?? '';

    if (empty($email) || empty($password)) {
        $erreur = 'Veuillez remplir tous les champs.';
    } else {
        $conn = getConnexion();
        $stmt = $conn->prepare("SELECT id, nom_complet, mot_de_passe, role, est_actif FROM utilisateurs WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['mot_de_passe'])) {
            if (!$user['est_actif']) {
                $erreur = 'Votre compte est désactivé. Contactez l\'administrateur.';
            } else {
                $_SESSION['utilisateur_id'] = $user['id'];
                $_SESSION['nom_complet'] = $user['nom_complet'];
                $_SESSION['role'] = $user['role'];
                redirect(BASE_URL . '/pages/dashboard.php');
            }
        } else {
            $erreur = 'Email ou mot de passe incorrect.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Gradia</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-card">
        <div class="avatar-icon">🎓</div>
        <h2>Gradia</h2>
        <p class="welcome-text">Portail de gestion des évaluations de projets</p>

        <?php if ($erreur): ?>
            <div class="alert alert-danger"><?= nettoyer($erreur) ?></div>
        <?php endif; ?>

        <form method="POST" action="" onsubmit="return validateLoginForm(event)">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="Email universitaire" required>
                <small class="hint">Exemple: 25074@supnum.mr</small>
            </div>
            <div class="form-group">
                <label for="mot_de_passe">Mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control" placeholder="••••••••" required minlength="4">
            </div>
            <button type="submit" class="submit-btn">Se connecter</button>
        </form>

    </div>

    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
    <script>
    function validateLoginForm(event) {
        var email = document.getElementById('email').value;
        var password = document.getElementById('mot_de_passe').value;
        if (!email || !password) {
            alert('Veuillez remplir tous les champs.');
            return false;
        }
        return true;
    }
    </script>
</body>
</html>
