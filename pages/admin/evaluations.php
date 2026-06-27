<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
redirigerSiRole('admin');

$page_title = 'Gestion des évaluations';
$conn = getConnexion();

$search = nettoyer($_GET['search'] ?? '');
$sql = "SELECT ev.*, p.titre as projet_titre, u.nom_complet as enseignant_nom FROM evaluations ev JOIN projets p ON ev.projet_id = p.id JOIN enseignants e ON ev.enseignant_id = e.id JOIN utilisateurs u ON e.utilisateur_id = u.id";
if ($search) {
    $sql .= " WHERE p.titre LIKE ? OR u.nom_complet LIKE ?";
    $s = "%$search%";
    $stmt = $conn->prepare($sql . " ORDER BY ev.date_creation DESC");
    $stmt->bind_param("ss", $s, $s);
} else {
    $stmt = $conn->prepare($sql . " ORDER BY ev.date_creation DESC");
}
$stmt->execute();
$evaluations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <h3>Évaluations</h3>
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
            <h1>Gestion des évaluations</h1>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Liste des évaluations</h3>
                <div class="search-bar">
                    <input type="text" class="search-input" placeholder="Rechercher..." data-table="table-evaluations">
                </div>
            </div>
            <div class="card-body" style="padding:0;">
                <table class="searchable-table" id="table-evaluations">
                    <thead>
                        <tr>
                            <th>Projet</th>
                            <th>Évaluateur</th>
                            <th>Note générale</th>
                            <th>Soumis le</th>
                            <th>Final</th>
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
                            <td><?= nettoyer($ev['enseignant_nom']) ?></td>
                            <td><strong><?= $ev['note_generale'] ?? $moyenne ?>/20</strong></td>
                            <td><?= $ev['soumis_le'] ? date('d/m/Y H:i', strtotime($ev['soumis_le'])) : '—' ?></td>
                            <td><?= $ev['est_final'] ? '<span class="badge badge-success">Oui</span>' : '<span class="badge badge-secondary">Non</span>' ?></td>
                            <td class="actions-cell">
                                <button class="btn btn-info btn-sm" onclick='voirEvaluation(<?= json_encode($ev) ?>, <?= json_encode($notes) ?>)'>Détails</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($evaluations)): ?>
                        <tr><td colspan="6"><div class="empty-state"><p>Aucune évaluation trouvée.</p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="modalEvaluation">
    <div class="modal">
        <div class="modal-header">
            <h3>Détails de l'évaluation</h3>
            <button class="modal-close" onclick="closeModal('modalEvaluation')">&times;</button>
        </div>
        <div class="modal-body" id="evaluationDetails">
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('modalEvaluation')">Fermer</button>
        </div>
    </div>
</div>

<script>
function voirEvaluation(ev, notes) {
    var html = '<div class="detail-grid">';
    html += '<div class="detail-item"><label>Projet</label><span>' + ev.projet_titre + '</span></div>';
    html += '<div class="detail-item"><label>Évaluateur</label><span>' + ev.enseignant_nom + '</span></div>';
    html += '<div class="detail-item"><label>Note générale</label><span>' + (ev.note_generale || '—') + '/20</span></div>';
    html += '<div class="detail-item"><label>Soumis le</label><span>' + (ev.soumis_le || '—') + '</span></div>';
    html += '</div>';

    if (notes.length > 0) {
        html += '<h4 style="margin:15px 0 10px;">Détail des notes</h4>';
        html += '<table><thead><tr><th>Critère</th><th>Note</th></tr></thead><tbody>';
        notes.forEach(function(n) {
            html += '<tr><td>' + n.critere_nom + '</td><td>' + n.note + '/' + n.note_maximale + '</td></tr>';
        });
        html += '</tbody></table>';
    }

    if (ev.commentaire_general) {
        html += '<div style="margin-top:15px;"><strong>Commentaire général:</strong><p>' + ev.commentaire_general + '</p></div>';
    }

    document.getElementById('evaluationDetails').innerHTML = html;
    openModal('modalEvaluation');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
