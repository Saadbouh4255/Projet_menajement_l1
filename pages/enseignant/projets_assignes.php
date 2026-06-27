<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
redirigerSiRole('enseignant');

$page_title = 'Projets assignés';
$userId = $_SESSION['utilisateur_id'];
$enseignant = getEnseignantByUserId($userId);
$conn = getConnexion();

$stmt = $conn->prepare("SELECT p.*, ap.date_assignment, (SELECT COUNT(*) FROM evaluations WHERE projet_id = p.id AND enseignant_id = ?) as deja_evalue FROM projets p JOIN assignments_projets ap ON p.id = ap.projet_id WHERE ap.enseignant_id = ? ORDER BY p.date_creation DESC");
$stmt->bind_param("ii", $enseignant['id'], $enseignant['id']);
$stmt->execute();
$projets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <h3>Projets assignés</h3>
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
            <h1>Projets qui me sont assignés</h1>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Liste des projets (<?= count($projets) ?>)</h3>
            </div>
            <div class="card-body" style="padding:0;">
                <table>
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Statut</th>
                            <th>Date limite</th>
                            <th>Assigné le</th>
                            <th>Statut évaluation</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projets as $p): ?>
                        <tr>
                            <td><strong><?= nettoyer($p['titre']) ?></strong></td>
                            <td><?= getStatutBadge($p['statut']) ?></td>
                            <td><?= $p['date_limite'] ? date('d/m/Y', strtotime($p['date_limite'])) : '—' ?></td>
                            <td><?= date('d/m/Y', strtotime($p['date_assignment'])) ?></td>
                            <td><?= $p['deja_evalue'] ? '<span class="badge badge-success">Évalué</span>' : '<span class="badge badge-warning">En attente</span>' ?></td>
                            <td class="actions-cell">
                                <?php if ($p['deja_evalue']): ?>
                                    <a href="<?= BASE_URL ?>/pages/enseignant/mes_evaluations.php" class="btn btn-info btn-sm">Voir évaluation</a>
                                <?php else: ?>
                                    <a href="<?= BASE_URL ?>/pages/enseignant/evaluer.php?projet_id=<?= $p['id'] ?>" class="btn btn-primary btn-sm">Évaluer</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($projets)): ?>
                        <tr><td colspan="6"><div class="empty-state"><p>Aucun projet assigné pour le moment.</p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
