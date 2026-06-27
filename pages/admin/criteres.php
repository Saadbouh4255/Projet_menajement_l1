<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
redirigerSiRole('admin');

$page_title = 'Critères d\'évaluation';
$message = '';
$error = '';
$conn = getConnexion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter' || $action === 'modifier') {
        $nom = nettoyer($_POST['nom']);
        $description = nettoyer($_POST['description'] ?? '');
        $note_maximale = floatval($_POST['note_maximale']);
        $est_actif = isset($_POST['est_actif']) ? 1 : 0;

        if ($action === 'ajouter') {
            $stmt = $conn->prepare("INSERT INTO criteres_evaluation (nom, description, note_maximale, est_actif) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssdi", $nom, $description, $note_maximale, $est_actif);
            $stmt->execute();
            $message = 'Critère ajouté.';
        } else {
            $id = intval($_POST['id']);
            $stmt = $conn->prepare("UPDATE criteres_evaluation SET nom=?, description=?, note_maximale=?, est_actif=? WHERE id=?");
            $stmt->bind_param("ssdii", $nom, $description, $note_maximale, $est_actif, $id);
            $stmt->execute();
            $message = 'Critère modifié.';
        }
    }

    if ($action === 'supprimer') {
        $id = intval($_POST['id']);
        $stmt2 = $conn->prepare("DELETE FROM criteres_evaluation WHERE id=?");
        $stmt2->bind_param("i", $id);
        $stmt2->execute();
        $message = 'Critère supprimé.';
    }
}

$criteres = $conn->query("SELECT * FROM criteres_evaluation ORDER BY note_maximale DESC")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <h3>Critères</h3>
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
            <h1>Critères d'évaluation</h1>
            <button class="btn btn-primary" onclick="openModal('modalCritere')">+ Ajouter</button>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?= nettoyer($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= nettoyer($error) ?></div><?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3>Liste des critères</h3>
            </div>
            <div class="card-body" style="padding:0;">
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Points sur 20</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($criteres as $c): ?>
                        <tr>
                            <td><strong><?= nettoyer($c['nom']) ?></strong></td>
                            <td><?= $c['note_maximale'] ?> pts</td>
                            <td><?= $c['est_actif'] ? '<span class="badge badge-success">Actif</span>' : '<span class="badge badge-danger">Inactif</span>' ?></td>
                            <td class="actions-cell">
                                <button class="btn btn-info btn-sm" onclick='editCritere(<?= json_encode($c) ?>)'>Modifier</button>
                                <form method="POST" style="display:inline;" data-confirm="Supprimer ce critère ?">
                                    <input type="hidden" name="action" value="supprimer">
                                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                    <button class="btn btn-danger btn-sm btn-delete">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($criteres)): ?>
                        <tr><td colspan="5"><div class="empty-state"><p>Aucun critère trouvé.</p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="modalCritere">
    <div class="modal">
        <div class="modal-header">
            <h3 id="modalCritereTitle">Ajouter un critère</h3>
            <button class="modal-close" onclick="closeModal('modalCritere')">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" id="formCritereAction" value="ajouter">
                <input type="hidden" name="id" id="critereId">
                <div class="form-group">
                    <label>Nom du critère</label>
                    <input type="text" name="nom" id="cNom" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="cDescription" class="form-control"></textarea>
                </div>
                <div class="form-group">
                    <label>Points sur 20</label>
                    <input type="number" name="note_maximale" id="cNoteMax" class="form-control" step="0.25" min="0.25" max="20" value="4" required>
                    <small class="hint">Part de la note totale sur 20 attribuée à ce critère. La somme de tous les critères doit être égale à 20.</small>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="est_actif" checked> Critère actif</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalCritere')">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function editCritere(c) {
    document.getElementById('modalCritereTitle').textContent = 'Modifier un critère';
    document.getElementById('formCritereAction').value = 'modifier';
    document.getElementById('critereId').value = c.id;
    document.getElementById('cNom').value = c.nom;
    document.getElementById('cDescription').value = c.description || '';
    document.getElementById('cNoteMax').value = c.note_maximale;
    openModal('modalCritere');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
