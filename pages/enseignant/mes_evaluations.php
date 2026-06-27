<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
redirigerSiRole('enseignant');

$page_title = 'Mes évaluations';
$userId = $_SESSION['utilisateur_id'];
$enseignant = getEnseignantByUserId($userId);
$conn = getConnexion();

$stmt = $conn->prepare("SELECT ev.*, p.titre as projet_titre, p.description FROM evaluations ev JOIN projets p ON ev.projet_id = p.id WHERE ev.enseignant_id = ? ORDER BY ev.date_modification DESC");
$stmt->bind_param("i", $enseignant['id']);
$stmt->execute();
$evaluations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <h3>Mes évaluations</h3>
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
            <h1>Mes évaluations</h1>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Liste de mes évaluations (<?= count($evaluations) ?>)</h3>
            </div>
            <div class="card-body" style="padding:0;">
                <table>
                    <thead>
                        <tr>
                            <th>Projet</th>
                            <th>Note générale</th>
                            <th>Final</th>
                            <th>Modifié le</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($evaluations as $ev):
                            $notes = getNotesByEvaluation($ev['id']);
                            $moyenne = calculerMoyenneEvaluation($ev['id']);
                        ?>
                        <tr>
                            <td><strong><?= nettoyer($ev['projet_titre']) ?></strong></td>
                            <td><strong><?= $ev['note_generale'] ?? $moyenne ?>/20</strong></td>
                            <td><?= $ev['est_final'] ? '<span class="badge badge-success">Oui</span>' : '<span class="badge badge-secondary">Non</span>' ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($ev['date_modification'])) ?></td>
                            <td class="actions-cell">
                                <a href="<?= BASE_URL ?>/pages/enseignant/evaluer.php?projet_id=<?= $ev['projet_id'] ?>" class="btn btn-info btn-sm">Modifier</a>
                                <button class="btn btn-sm btn-secondary" onclick='voirNotes(<?= json_encode($ev) ?>, <?= json_encode($notes) ?>)'>Détails</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($evaluations)): ?>
                        <tr><td colspan="5"><div class="empty-state"><p>Aucune évaluation pour le moment.</p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="modalNotes">
    <div class="modal">
        <div class="modal-header">
            <h3>Détail de l'évaluation</h3>
            <button class="modal-close" onclick="closeModal('modalNotes')">&times;</button>
        </div>
        <div class="modal-body" id="notesDetails">
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('modalNotes')">Fermer</button>
        </div>
    </div>
</div>

<script>
function voirNotes(ev, notes) {
    var html = '<p><strong>Projet:</strong> ' + ev.projet_titre + '</p>';
    html += '<p><strong>Note générale:</strong> ' + (ev.note_generale || '—') + '/20</p>';
    if (notes.length > 0) {
        html += '<table style="margin-top:10px;"><thead><tr><th>Critère</th><th>Note</th></tr></thead><tbody>';
        notes.forEach(function(n) {
            html += '<tr><td>' + n.critere_nom + '</td><td>' + n.note + '/' + n.note_maximale + '</td></tr>';
        });
        html += '</tbody></table>';
    }
    if (ev.commentaire_general) {
        html += '<div style="margin-top:10px;"><strong>Commentaire:</strong><p>' + ev.commentaire_general + '</p></div>';
    }
    document.getElementById('notesDetails').innerHTML = html;
    openModal('modalNotes');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
