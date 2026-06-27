<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
redirigerSiRole('etudiant');

$page_title = 'Mes Groupes';
$userId = $_SESSION['utilisateur_id'];
$etudiant = getEtudiantByUserId($userId);

$groupes = getGroupesByEtudiantId($etudiant['id']);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <h3>Mes Groupes</h3>
        </div>
        <div class="topbar-right">
            <div class="topbar-user">
                <span><?= nettoyer($_SESSION['nom_complet']) ?></span>
                <div class="topbar-avatar"><?= strtoupper(substr($_SESSION['nom_complet'], 0, 1)) ?></div>
            </div>
        </div>
    </div>
    <div class="content-wrapper">
        <div class="page-header">
            <h1>Mes Groupes</h1>
        </div>

        <?php if (empty($groupes)): ?>
        <div class="card">
            <div class="card-body">
                <div class="empty-state">
                    <div class="icon">👥</div>
                    <h3>Vous n'êtes dans aucun groupe</h3>
                    <p>Contactez votre administrateur.</p>
                </div>
            </div>
        </div>
        <?php else: ?>
            <?php foreach ($groupes as $g):
                $membres = getMembresGroupe($g['id']);
            ?>
            <div class="card">
                <div class="card-header">
                    <h3><?= nettoyer($g['nom']) ?></h3>
                    <span><?= count($membres) ?> membre(s)</span>
                </div>
                <div class="card-body">
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label>Nom</label>
                            <span><?= nettoyer($g['nom']) ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Membres</label>
                            <span><?= count($membres) ?></span>
                        </div>
                        <div class="detail-item" style="grid-column:1/-1;">
                            <label>Description</label>
                            <span><?= nettoyer($g['description'] ?? 'Aucune') ?></span>
                        </div>
                    </div>
                    <h4 style="margin:12px 0 8px;">Membres</h4>
                    <table>
                        <thead><tr><th>Nom</th><th>Matricule</th><th>Email</th></tr></thead>
                        <tbody>
                            <?php foreach ($membres as $m): ?>
                            <tr>
                                <td><?= nettoyer($m['nom_complet']) ?></td>
                                <td><?= nettoyer($m['matricule'] ?? '—') ?></td>
                                <td><?= nettoyer($m['email']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
