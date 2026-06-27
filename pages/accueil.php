<?php
require_once __DIR__ . '/../config/config.php';

$page_title = 'Accueil';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gradia - Gestion des Évaluations</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        .hero {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 40px 20px;
            color: white;
        }
        .hero h1 { font-size: 3rem; margin-bottom: 15px; }
        .hero p { font-size: 1.2rem; max-width: 600px; margin-bottom: 30px; opacity: 0.9; }
        .hero .btn { font-size: 1.1rem; padding: 15px 35px; }
        .hero .btn-white { background: white; color: #11998e; }
        .hero .btn-white:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            max-width: 1000px;
            margin: 50px auto 0;
        }
        .feature-card {
            background: rgba(255,255,255,0.15);
            border-radius: 15px;
            padding: 30px 20px;
            backdrop-filter: blur(5px);
        }
        .feature-card .icon { font-size: 2.5rem; margin-bottom: 10px; }
        .feature-card h3 { margin-bottom: 8px; }
        .feature-card p { font-size: 0.95rem; opacity: 0.85; }
        .accounts-info {
            margin-top: 50px;
            background: rgba(255,255,255,0.1);
            border-radius: 15px;
            padding: 25px;
            text-align: left;
            max-width: 500px;
        }
        .accounts-info h3 { margin-bottom: 10px; text-align: center; }
        .accounts-info code { display: block; padding: 3px 0; font-size: 0.9rem; }
        @media (max-width: 600px) {
            .hero h1 { font-size: 2rem; }
        }
    </style>
</head>
<body>
    <div class="hero">
        <h1>🎓 Gradia</h1>
        <p>Plateforme de gestion des évaluations de projets étudiants</p>
        <a href="<?= BASE_URL ?>/pages/login.php" class="btn btn-white">Se connecter</a>

        <div class="features">
            <div class="feature-card">
                <div class="icon">📊</div>
                <h3>Dashboard</h3>
                <p>Suivez l'avancement des projets et des évaluations en temps réel.</p>
            </div>
            <div class="feature-card">
                <div class="icon">⭐</div>
                <h3>Évaluations</h3>
                <p>Évaluez les projets selon des critères personnalisables sur 20 points.</p>
            </div>
            <div class="feature-card">
                <div class="icon">👥</div>
                <h3>Groupes</h3>
                <p>Gérez les groupes d'étudiants et l'assignation des projets.</p>
            </div>
        </div>


    </div>
</body>
</html>
