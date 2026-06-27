<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
redirigerSiRole('etudiant');

$page_title = 'Mes Évaluations';
$userId = $_SESSION['utilisateur_id'];
$etudiant = getEtudiantByUserId($userId);

$projets = getProjetsByEtudiant($etudiant['id']);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <h3>Mes Évaluations</h3>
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
            <h1>Mes Évaluations</h1>
        </div>

        <?php if (empty($projets)): ?>
        <div class="card">
            <div class="card-body">
                <div class="empty-state">
                    <div class="icon">📁</div>
                    <h3>Aucun projet</h3>
                    <p>Vous n'avez pas encore de projet.</p>
                </div>
            </div>
        </div>
        <?php else: ?>
            <?php foreach ($projets as $projet):
                $evaluations = getEvaluationsByProjet($projet['id']);
            ?>
            <div class="card">
                <div class="card-header">
                    <h3><?= nettoyer($projet['titre']) ?> <small style="font-weight:normal;color:var(--gray);">(Groupe: <?= nettoyer($projet['groupe_nom']) ?>)</small></h3>
                    <span><?= getStatutBadge($projet['statut']) ?></span>
                </div>
                <div class="card-body">
                    <?php if (empty($evaluations)): ?>
                    <p style="color:var(--gray);">Aucune évaluation reçue pour ce projet.</p>
                    <?php else: ?>
                        <?php foreach ($evaluations as $ev):
                            $notes = getNotesByEvaluation($ev['id']);
                            $moyenne = calculerMoyenneEvaluation($ev['id']);
                        ?>
                        <div style="margin-bottom:15px;padding:12px;background:var(--bg);border-radius:8px;">
                            <p><strong>Évaluateur :</strong> <?= nettoyer($ev['enseignant_nom']) ?> &mdash; <strong>Note : <?= $ev['note_generale'] ?? $moyenne ?>/20</strong></p>
                            <?php if ($notes): ?>
                            <table style="margin-top:8px;">
                                <thead><tr><th>Critère</th><th>Note</th></tr></thead>
                                <tbody>
                                    <?php foreach ($notes as $n): ?>
                                    <tr>
                                        <td><?= nettoyer($n['critere_nom']) ?></td>
                                        <td><?= $n['note'] ?>/<?= $n['note_maximale'] ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php endif; ?>
                            <?php if ($ev['commentaire_general']): ?>
                            <p style="margin-top:8px;"><strong>Commentaire :</strong> <?= nl2br(nettoyer($ev['commentaire_general'])) ?></p>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
