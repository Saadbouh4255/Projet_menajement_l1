<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
redirigerSiRole('admin');

$page_title = 'Gestion des groupes';
$message = '';
$error = '';
$conn = getConnexion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter' || $action === 'modifier') {
        $nom = nettoyer($_POST['nom']);
        $projet_id = !empty($_POST['projet_id']) ? intval($_POST['projet_id']) : null;
        $description = nettoyer($_POST['description'] ?? '');

        if ($action === 'ajouter') {
            $stmt = $conn->prepare("INSERT INTO groupes (nom, projet_id, description) VALUES (?, ?, ?)");
            $stmt->bind_param("sis", $nom, $projet_id, $description);
            $stmt->execute();
            $groupeId = $stmt->insert_id;
            $message = 'Groupe ajouté.';
        } else {
            $id = intval($_POST['id']);
            $stmt = $conn->prepare("UPDATE groupes SET nom=?, projet_id=?, description=? WHERE id=?");
            $stmt->bind_param("sisi", $nom, $projet_id, $description, $id);
            $stmt->execute();
            $groupeId = $id;
            $message = 'Groupe modifié.';
        }

        if (isset($_POST['etudiants']) && is_array($_POST['etudiants'])) {
            $conn->query("DELETE FROM membres_groupes WHERE groupe_id = $groupeId");
            $stmt = $conn->prepare("INSERT INTO membres_groupes (groupe_id, etudiant_id) VALUES (?, ?)");
            foreach ($_POST['etudiants'] as $etudiantId) {
                $stmt->bind_param("ii", $groupeId, $etudiantId);
                $stmt->execute();
            }
        }
    }

    if ($action === 'supprimer') {
        $id = intval($_POST['id']);
        $stmt2 = $conn->prepare("DELETE FROM groupes WHERE id=?");
        $stmt2->bind_param("i", $id);
        $stmt2->execute();
        $message = 'Groupe supprimé.';
    }
}

$search = nettoyer($_GET['search'] ?? '');
$sql = "SELECT g.*, p.titre as projet_titre FROM groupes g LEFT JOIN projets p ON g.projet_id = p.id";
if ($search) {
    $sql .= " WHERE g.nom LIKE ?";
    $p = "%$search%";
    $stmt = $conn->prepare($sql . " ORDER BY g.nom ASC");
    $stmt->bind_param("s", $p);
} else {
    $stmt = $conn->prepare($sql . " ORDER BY g.nom ASC");
}
$stmt->execute();
$groupes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$projets = $conn->query("SELECT id, titre FROM projets ORDER BY titre")->fetch_all(MYSQLI_ASSOC);
$etudiants = $conn->query("SELECT e.id, u.nom_complet, e.matricule FROM etudiants e JOIN utilisateurs u ON e.utilisateur_id = u.id WHERE u.est_actif=1 ORDER BY u.nom_complet")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <h3>Groupes</h3>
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
            <h1>Gestion des groupes</h1>
            <button class="btn btn-primary" onclick="openModal('modalGroupe')">+ Ajouter</button>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?= nettoyer($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= nettoyer($error) ?></div><?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3>Liste des groupes</h3>
                <div class="search-bar">
                    <input type="text" class="search-input" placeholder="Rechercher..." data-table="table-groupes">
                </div>
            </div>
            <div class="card-body" style="padding:0;">
                <table class="searchable-table" id="table-groupes">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Projet</th>
                            <th>Membres</th>
                            <th>Date création</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($groupes as $g):
                            $membres = getMembresGroupe($g['id']); ?>
                        <tr>
                            <td><strong><?= nettoyer($g['nom']) ?></strong></td>
                            <td><?= $g['projet_titre'] ? nettoyer($g['projet_titre']) : '<span class="badge badge-secondary">Aucun</span>' ?></td>
                            <td><?= count($membres) ?> membre(s)</td>
                            <td><?= date('d/m/Y', strtotime($g['date_creation'])) ?></td>
                            <td class="actions-cell">
                                <button class="btn btn-info btn-sm" onclick='editGroupe(<?= json_encode($g) ?>)'>Modifier</button>
                                <button class="btn btn-sm btn-secondary" onclick='voirMembres(<?= json_encode($membres) ?>)'>Membres</button>
                                <form method="POST" style="display:inline;" data-confirm="Supprimer ce groupe ?">
                                    <input type="hidden" name="action" value="supprimer">
                                    <input type="hidden" name="id" value="<?= $g['id'] ?>">
                                    <button class="btn btn-danger btn-sm btn-delete">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($groupes)): ?>
                        <tr><td colspan="5"><div class="empty-state"><p>Aucun groupe trouvé.</p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="modalGroupe">
    <div class="modal">
        <div class="modal-header">
            <h3 id="modalGroupeTitle">Ajouter un groupe</h3>
            <button class="modal-close" onclick="closeModal('modalGroupe')">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" id="formGroupeAction" value="ajouter">
                <input type="hidden" name="id" id="groupeId">
                <div class="form-group">
                    <label>Nom du groupe</label>
                    <input type="text" name="nom" id="gNom" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Projet associé</label>
                    <select name="projet_id" id="gProjet" class="form-control">
                        <option value="">Aucun projet</option>
                        <?php foreach ($projets as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= nettoyer($p['titre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="gDescription" class="form-control"></textarea>
                </div>
                <div class="form-group">
                    <label>Membres du groupe</label>
                    <div style="max-height:200px;overflow-y:auto;border:1px solid #e2e8f0;border-radius:8px;padding:10px;">
                        <?php foreach ($etudiants as $et): ?>
                        <label style="display:block;padding:4px 0;">
                            <input type="checkbox" name="etudiants[]" value="<?= $et['id'] ?>" class="member-checkbox">
                            <?= nettoyer($et['nom_complet']) ?> (<?= nettoyer($et['matricule']) ?>)
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalGroupe')">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalMembres">
    <div class="modal">
        <div class="modal-header">
            <h3>Membres du groupe</h3>
            <button class="modal-close" onclick="closeModal('modalMembres')">&times;</button>
        </div>
        <div class="modal-body" id="membresList">
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('modalMembres')">Fermer</button>
        </div>
    </div>
</div>

<script>
function editGroupe(g) {
    document.getElementById('modalGroupeTitle').textContent = 'Modifier un groupe';
    document.getElementById('formGroupeAction').value = 'modifier';
    document.getElementById('groupeId').value = g.id;
    document.getElementById('gNom').value = g.nom;
    document.getElementById('gProjet').value = g.projet_id || '';
    document.getElementById('gDescription').value = g.description || '';
    document.querySelectorAll('.member-checkbox').forEach(function(cb) { cb.checked = false; });
    openModal('modalGroupe');
}

function voirMembres(membres) {
    var html = '';
    if (membres.length === 0) {
        html = '<div class="empty-state"><p>Aucun membre dans ce groupe.</p></div>';
    } else {
        html = '<table><thead><tr><th>Nom</th><th>Matricule</th><th>Email</th></tr></thead><tbody>';
        membres.forEach(function(m) {
            html += '<tr><td>' + m.nom_complet + '</td><td>' + (m.matricule || '—') + '</td><td>' + m.email + '</td></tr>';
        });
        html += '</tbody></table>';
    }
    document.getElementById('membresList').innerHTML = html;
    openModal('modalMembres');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
