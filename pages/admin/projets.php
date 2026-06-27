<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
redirigerSiRole('admin');

$page_title = 'Gestion des projets';
$message = '';
$error = '';
$conn = getConnexion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter' || $action === 'modifier') {
        $titre = nettoyer($_POST['titre']);
        $description = nettoyer($_POST['description'] ?? '');
        $statut = $_POST['statut'] ?? 'en_attente';
        $date_limite = $_POST['date_limite'] ?? null;

        if ($action === 'ajouter') {
            $stmt = $conn->prepare("INSERT INTO projets (titre, description, statut, date_limite) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $titre, $description, $statut, $date_limite);
            if ($stmt->execute()) {
                $message = 'Projet ajouté.';
            } else {
                $error = 'Erreur: ' . $conn->error;
            }
        } else {
            $id = intval($_POST['id']);
            $stmt = $conn->prepare("UPDATE projets SET titre=?, description=?, statut=?, date_limite=? WHERE id=?");
            $stmt->bind_param("ssssi", $titre, $description, $statut, $date_limite, $id);
            $stmt->execute();
            $message = 'Projet modifié.';
        }
    }

    if ($action === 'supprimer') {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM projets WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $message = 'Projet supprimé.';
    }

    if ($action === 'assigner') {
        $projet_id = intval($_POST['projet_id']);
        $enseignant_id = intval($_POST['enseignant_id']);
        $stmt = $conn->prepare("INSERT IGNORE INTO assignments_projets (projet_id, enseignant_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $projet_id, $enseignant_id);
        $stmt->execute();
        $message = 'Enseignant assigné au projet.';
    }
}

$search = nettoyer($_GET['search'] ?? '');
$sql = "SELECT p.*, (SELECT COUNT(*) FROM assignments_projets WHERE projet_id = p.id) as nb_evaluateurs FROM projets p";
if ($search) {
    $sql .= " WHERE p.titre LIKE ?";
    $p = "%$search%";
    $stmt = $conn->prepare($sql . " ORDER BY p.date_creation DESC");
    $stmt->bind_param("s", $p);
} else {
    $stmt = $conn->prepare($sql . " ORDER BY p.date_creation DESC");
}
$stmt->execute();
$projets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$enseignants = $conn->query("SELECT en.id, u.nom_complet FROM enseignants en JOIN utilisateurs u ON en.utilisateur_id = u.id WHERE u.est_actif=1")->fetch_all(MYSQLI_ASSOC);
$groupes = $conn->query("SELECT g.id, g.nom FROM groupes g")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <h3>Projets</h3>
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
            <h1>Gestion des projets</h1>
            <button class="btn btn-primary" onclick="openModal('modalProjet')">+ Ajouter</button>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?= nettoyer($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= nettoyer($error) ?></div><?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3>Liste des projets</h3>
                <div class="search-bar">
                    <input type="text" class="search-input" placeholder="Rechercher..." data-table="table-projets">
                </div>
            </div>
            <div class="card-body" style="padding:0;">
                <table class="searchable-table" id="table-projets">
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Statut</th>
                            <th>Date limite</th>
                            <th>Évaluateurs</th>
                            <th>Créé le</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projets as $p): ?>
                        <tr>
                            <td><strong><?= nettoyer($p['titre']) ?></strong></td>
                            <td><?= getStatutBadge($p['statut']) ?></td>
                            <td><?= $p['date_limite'] ? date('d/m/Y', strtotime($p['date_limite'])) : '—' ?></td>
                            <td><?= $p['nb_evaluateurs'] ?> évaluateur(s)</td>
                            <td><?= date('d/m/Y', strtotime($p['date_creation'])) ?></td>
                            <td class="actions-cell">
                                <button class="btn btn-info btn-sm" onclick='editProjet(<?= json_encode($p) ?>)'>Modifier</button>
                                <button class="btn btn-success btn-sm" onclick='openAssign(<?= $p['id'] ?>, "<?= nettoyer($p['titre']) ?>")'>Assigner</button>
                                <form method="POST" style="display:inline;" data-confirm="Supprimer ce projet ?">
                                    <input type="hidden" name="action" value="supprimer">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button class="btn btn-danger btn-sm btn-delete" type="submit">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($projets)): ?>
                        <tr><td colspan="6"><div class="empty-state"><p>Aucun projet trouvé.</p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="modalProjet">
    <div class="modal">
        <div class="modal-header">
            <h3 id="modalProjetTitle">Ajouter un projet</h3>
            <button class="modal-close" onclick="closeModal('modalProjet')">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" id="formProjetAction" value="ajouter">
                <input type="hidden" name="id" id="projetId">
                <div class="form-group">
                    <label>Titre du projet</label>
                    <input type="text" name="titre" id="pTitre" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="pDescription" class="form-control" rows="4"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Statut</label>
                        <select name="statut" id="pStatut" class="form-control">
                            <option value="en_attente">En attente</option>
                            <option value="en_cours">En cours</option>
                            <option value="soumis">Soumis</option>
                            <option value="evalue">Évalué</option>
                            <option value="termine">Terminé</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date limite</label>
                        <input type="date" name="date_limite" id="pDate" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalProjet')">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalAssign">
    <div class="modal">
        <div class="modal-header">
            <h3>Assigner un évaluateur</h3>
            <button class="modal-close" onclick="closeModal('modalAssign')">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="assigner">
                <input type="hidden" name="projet_id" id="assignProjetId">
                <p>Assigner un évaluateur au projet : <strong id="assignProjetTitre"></strong></p>
                <div class="form-group" style="margin-top:15px;">
                    <label>Enseignant</label>
                    <select name="enseignant_id" class="form-control" required>
                        <option value="">Sélectionner...</option>
                        <?php foreach ($enseignants as $en): ?>
                        <option value="<?= $en['id'] ?>"><?= nettoyer($en['nom_complet']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalAssign')">Annuler</button>
                <button type="submit" class="btn btn-success">Assigner</button>
            </div>
        </form>
    </div>
</div>

<script>
function editProjet(p) {
    document.getElementById('modalProjetTitle').textContent = 'Modifier un projet';
    document.getElementById('formProjetAction').value = 'modifier';
    document.getElementById('projetId').value = p.id;
    document.getElementById('pTitre').value = p.titre;
    document.getElementById('pDescription').value = p.description || '';
    document.getElementById('pStatut').value = p.statut;
    document.getElementById('pDate').value = p.date_limite || '';
    openModal('modalProjet');
}

function openAssign(projetId, titre) {
    document.getElementById('assignProjetId').value = projetId;
    document.getElementById('assignProjetTitre').textContent = titre;
    openModal('modalAssign');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
