<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
redirigerSiNonConnecte();

$page_title = 'Dashboard';
$role = getRole();
$userId = $_SESSION['utilisateur_id'];

if ($role === 'admin') {
    $totalEtudiants = compter('etudiants');
    $totalEnseignants = compter('enseignants');
    $totalProjets = compter('projets');
    $totalEvaluations = compter('evaluations');
    $totalGroupes = compter('groupes');
} elseif ($role === 'enseignant') {
    $enseignant = getEnseignantByUserId($userId);
    $conn = getConnexion();
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM assignments_projets WHERE enseignant_id = ?");
    $stmt->bind_param("i", $enseignant['id']);
    $stmt->execute();
    $projetsAssignes = $stmt->get_result()->fetch_assoc()['total'];

    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM evaluations WHERE enseignant_id = ?");
    $stmt->bind_param("i", $enseignant['id']);
    $stmt->execute();
    $mesEvaluations = $stmt->get_result()->fetch_assoc()['total'];
} elseif ($role === 'etudiant') {
    $etudiant = getEtudiantByUserId($userId);
    $groupes = getGroupesByEtudiantId($etudiant['id']);
    $projets = getProjetsByEtudiant($etudiant['id']);
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <h3>Dashboard</h3>
        </div>
        <div class="topbar-right">
            <div class="topbar-user">
                <span><?= nettoyer($_SESSION['nom_complet']) ?></span>
                <div class="topbar-avatar"><?= strtoupper(substr($_SESSION['nom_complet'], 0, 1)) ?></div>
            </div>
        </div>
    </div>
    <div class="content-wrapper">

<?php if ($role === 'admin'): ?>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">🎓</div>
                <div class="stat-info">
                    <h4><?= $totalEtudiants ?></h4>
                    <p>Étudiants</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">👨‍🏫</div>
                <div class="stat-info">
                    <h4><?= $totalEnseignants ?></h4>
                    <p>Enseignants</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">📁</div>
                <div class="stat-info">
                    <h4><?= $totalProjets ?></h4>
                    <p>Projets</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple">👥</div>
                <div class="stat-info">
                    <h4><?= $totalGroupes ?></h4>
                    <p>Groupes</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red">⭐</div>
                <div class="stat-info">
                    <h4><?= $totalEvaluations ?></h4>
                    <p>Évaluations</p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Actions rapides</h3>
            </div>
            <div class="card-body" style="display:flex;gap:12px;flex-wrap:wrap;">
                <a href="<?= BASE_URL ?>/pages/admin/utilisateurs.php" class="btn btn-primary">Gérer les utilisateurs</a>
                <a href="<?= BASE_URL ?>/pages/admin/projets.php" class="btn btn-info">Gérer les projets</a>
                <a href="<?= BASE_URL ?>/pages/admin/groupes.php" class="btn btn-warning">Gérer les groupes</a>
                <a href="<?= BASE_URL ?>/pages/admin/criteres.php" class="btn btn-success">Gérer les critères</a>
            </div>
        </div>

<?php elseif ($role === 'enseignant'): ?>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">📋</div>
                <div class="stat-info">
                    <h4><?= $projetsAssignes ?? 0 ?></h4>
                    <p>Projets assignés</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">⭐</div>
                <div class="stat-info">
                    <h4><?= $mesEvaluations ?? 0 ?></h4>
                    <p>Mes évaluations</p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Actions rapides</h3>
            </div>
            <div class="card-body" style="display:flex;gap:12px;flex-wrap:wrap;">
                <a href="<?= BASE_URL ?>/pages/enseignant/projets_assignes.php" class="btn btn-primary">Voir les projets assignés</a>
                <a href="<?= BASE_URL ?>/pages/enseignant/mes_evaluations.php" class="btn btn-success">Mes évaluations</a>
            </div>
        </div>

<?php elseif ($role === 'etudiant'): ?>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">📁</div>
                <div class="stat-info">
                    <h4><?= count($projets) ?></h4>
                    <p>Mes projets</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">👥</div>
                <div class="stat-info">
                    <h4><?= count($groupes) ?></h4>
                    <p>Mes groupes</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">⭐</div>
                <div class="stat-info">
                    <h4><?= array_sum(array_map(function($p) { return count(getEvaluationsByProjet($p['id'])); }, $projets)) ?></h4>
                    <p>Évaluations reçues</p>
                </div>
            </div>
        </div>

        <?php if ($projets): ?>
            <?php foreach ($projets as $projet): ?>
            <div class="card" style="margin-bottom:12px;">
                <div class="card-header">
                    <h3><?= nettoyer($projet['titre']) ?> <small style="font-weight:normal;color:var(--gray);">(Groupe: <?= nettoyer($projet['groupe_nom']) ?>)</small></h3>
                    <span><?= getStatutBadge($projet['statut']) ?></span>
                </div>
                <div class="card-body">
                    <p><?= nl2br(nettoyer(substr($projet['description'] ?? '', 0, 200))) ?></p>
                    <div style="margin-top:10px;">
                        <a href="<?= BASE_URL ?>/pages/etudiant/mon_projet.php" class="btn btn-primary btn-sm">Voir détails</a>
                        <a href="<?= BASE_URL ?>/pages/etudiant/mes_evaluations.php" class="btn btn-success btn-sm">Voir évaluations</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
        <div class="card">
            <div class="card-body">
                <div class="empty-state">
                    <div class="icon">📁</div>
                    <h3>Aucun projet</h3>
                    <p>Vous n'êtes pas encore assigné à un groupe ou n'avez pas créé de projet.</p>
                </div>
            </div>
        </div>
        <?php endif; ?>
<?php endif; ?>

    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
