<?php
http_response_code(404);
require_once __DIR__ . '/../config/config.php';
$page_title = 'Page non trouvée';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Gradia</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-card">
        <div class="avatar-icon">🔍</div>
        <h2>404</h2>
        <p class="welcome-text">Page non trouvée</p>
        <p>La page que vous recherchez n'existe pas ou a été déplacée.</p>
        <a href="<?= BASE_URL ?>/pages/dashboard.php" class="btn btn-primary" style="margin-top:20px;">Retour au dashboard</a>
    </div>
</body>
</html>
