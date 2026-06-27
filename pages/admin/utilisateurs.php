<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
redirigerSiRole('admin');

$page_title = 'Gestion des utilisateurs';
$message = '';
$error = '';

$conn = getConnexion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter' || $action === 'modifier') {
        $nom = nettoyer($_POST['nom_complet'] ?? '');
        $email = nettoyer($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'etudiant';
        $telephone = nettoyer($_POST['telephone'] ?? '');
        $est_actif = isset($_POST['est_actif']) ? 1 : 0;

        if ($action === 'ajouter') {
            $password = password_hash('admin123', PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO utilisateurs (nom_complet, email, mot_de_passe, role, telephone, est_actif) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssi", $nom, $email, $password, $role, $telephone, $est_actif);
            if ($stmt->execute()) {
                $userId = $stmt->insert_id;
                if ($role === 'etudiant') {
                    $matricule = nettoyer($_POST['matricule'] ?? '');
                    $niveau = nettoyer($_POST['niveau'] ?? '');
                    $filiere = nettoyer($_POST['filiere'] ?? '');
                    $stmt2 = $conn->prepare("INSERT INTO etudiants (utilisateur_id, matricule, niveau, filiere) VALUES (?, ?, ?, ?)");
                    $stmt2->bind_param("isss", $userId, $matricule, $niveau, $filiere);
                    $stmt2->execute();
                } elseif ($role === 'enseignant') {
                    $specialite = nettoyer($_POST['specialite'] ?? '');
                    $departement = nettoyer($_POST['departement'] ?? '');
                    $stmt2 = $conn->prepare("INSERT INTO enseignants (utilisateur_id, specialite, departement) VALUES (?, ?, ?)");
                    $stmt2->bind_param("iss", $userId, $specialite, $departement);
                    $stmt2->execute();
                }
                $message = 'Utilisateur ajouté avec succès.';
            } else {
                $error = 'Erreur: ' . $conn->error;
            }
        } else {
            $id = intval($_POST['id']);
            $stmt = $conn->prepare("UPDATE utilisateurs SET nom_complet=?, email=?, role=?, telephone=?, est_actif=? WHERE id=?");
            $stmt->bind_param("ssssii", $nom, $email, $role, $telephone, $est_actif, $id);
            if ($stmt->execute()) {
                if ($role === 'etudiant') {
                    $matricule = nettoyer($_POST['matricule'] ?? '');
                    $niveau = nettoyer($_POST['niveau'] ?? '');
                    $filiere = nettoyer($_POST['filiere'] ?? '');
                    $existing = $conn->prepare("SELECT id FROM etudiants WHERE utilisateur_id=?");
                    $existing->bind_param("i", $id);
                    $existing->execute();
                    if ($existing->get_result()->fetch_assoc()) {
                        $stmt2 = $conn->prepare("UPDATE etudiants SET matricule=?, niveau=?, filiere=? WHERE utilisateur_id=?");
                        $stmt2->bind_param("sssi", $matricule, $niveau, $filiere, $id);
                        $stmt2->execute();
                    } else {
                        $stmt2 = $conn->prepare("INSERT INTO etudiants (utilisateur_id, matricule, niveau, filiere) VALUES (?, ?, ?, ?)");
                        $stmt2->bind_param("isss", $id, $matricule, $niveau, $filiere);
                        $stmt2->execute();
                    }
                } elseif ($role === 'enseignant') {
                    $specialite = nettoyer($_POST['specialite'] ?? '');
                    $departement = nettoyer($_POST['departement'] ?? '');
                    $existing = $conn->prepare("SELECT id FROM enseignants WHERE utilisateur_id=?");
                    $existing->bind_param("i", $id);
                    $existing->execute();
                    if ($existing->get_result()->fetch_assoc()) {
                        $stmt2 = $conn->prepare("UPDATE enseignants SET specialite=?, departement=? WHERE utilisateur_id=?");
                        $stmt2->bind_param("ssi", $specialite, $departement, $id);
                        $stmt2->execute();
                    } else {
                        $stmt2 = $conn->prepare("INSERT INTO enseignants (utilisateur_id, specialite, departement) VALUES (?, ?, ?)");
                        $stmt2->bind_param("iss", $id, $specialite, $departement);
                        $stmt2->execute();
                    }
                }
                $message = 'Utilisateur modifié avec succès.';
            } else {
                $error = 'Erreur: ' . $conn->error;
            }
        }
    }

    if ($action === 'supprimer') {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM utilisateurs WHERE id=? AND role!='admin'");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = 'Utilisateur supprimé.';
        } else {
            $error = 'Erreur lors de la suppression.';
        }
    }

    if ($action === 'reset_password') {
        $id = intval($_POST['id']);
        $newPass = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE utilisateurs SET mot_de_passe=? WHERE id=?");
        $stmt->bind_param("si", $newPass, $id);
        $stmt->execute();
        $message = 'Mot de passe réinitialisé à: admin123';
    }
}

$search = nettoyer($_GET['search'] ?? '');
$roleFilter = $_GET['role'] ?? '';

$sql = "SELECT u.*, e.matricule, e.niveau, e.filiere, en.specialite, en.departement FROM utilisateurs u LEFT JOIN etudiants e ON u.id = e.utilisateur_id LEFT JOIN enseignants en ON u.id = en.utilisateur_id WHERE 1=1";
$params = [];
$types = '';

if ($search) {
    $sql .= " AND (u.nom_complet LIKE ? OR u.email LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'ss';
}
if ($roleFilter) {
    $sql .= " AND u.role = ?";
    $params[] = $roleFilter;
    $types .= 's';
}
$sql .= " ORDER BY u.date_creation DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$utilisateurs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <h3>Utilisateurs</h3>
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
            <h1>Gestion des utilisateurs</h1>
            <button class="btn btn-primary" onclick="resetModal(); openModal('modalUtilisateur')">+ Ajouter</button>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?= nettoyer($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= nettoyer($error) ?></div><?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3>Liste des utilisateurs</h3>
                <div class="search-bar">
                    <form method="GET" style="display:flex;gap:8px;">
                        <input type="text" name="search" class="search-input" placeholder="Rechercher..." value="<?= nettoyer($search) ?>" data-table="table-utilisateurs">
                        <select name="role" class="form-control" style="width:auto;" onchange="this.form.submit()">
                            <option value="">Tous les rôles</option>
                            <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="enseignant" <?= $roleFilter === 'enseignant' ? 'selected' : '' ?>>Enseignant</option>
                            <option value="etudiant" <?= $roleFilter === 'etudiant' ? 'selected' : '' ?>>Étudiant</option>
                        </select>
                        <?php if ($search || $roleFilter): ?>
                            <a href="<?= BASE_URL ?>/pages/admin/utilisateurs.php" class="btn btn-secondary btn-sm">Réinitialiser</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            <div class="card-body" style="padding:0;">
                <table class="searchable-table" id="table-utilisateurs">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Rôle</th>
                            <th>Détails</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($utilisateurs as $u): ?>
                        <tr>
                            <td><?= $u['id'] ?></td>
                            <td><?= nettoyer($u['nom_complet']) ?></td>
                            <td><?= nettoyer($u['email']) ?></td>
                            <td><span class="badge badge-info"><?= getRoleLabel($u['role']) ?></span></td>
                            <td>
                                <?php if ($u['role'] === 'etudiant'): ?>
                                    <small>Matricule: <?= nettoyer($u['matricule'] ?? '—') ?><br>Filière: <?= nettoyer($u['filiere'] ?? '—') ?></small>
                                <?php elseif ($u['role'] === 'enseignant'): ?>
                                    <small>Département: <?= nettoyer($u['departement'] ?? '—') ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= $u['est_actif'] ? '<span class="badge badge-success">Actif</span>' : '<span class="badge badge-danger">Inactif</span>' ?></td>
                            <td class="actions-cell">
                                <button class="btn btn-info btn-sm" onclick="editUtilisateur(<?= htmlspecialchars(json_encode($u), ENT_QUOTES, 'UTF-8') ?>)">Modifier</button>
                                <form method="POST" style="display:inline;" data-confirm="Réinitialiser le mot de passe de cet utilisateur ?">
                                    <input type="hidden" name="action" value="reset_password">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <button class="btn btn-warning btn-sm" type="submit">Reset MDP</button>
                                </form>
                                <?php if ($u['role'] !== 'admin'): ?>
                                <form method="POST" style="display:inline;" data-confirm="Supprimer cet utilisateur ?">
                                    <input type="hidden" name="action" value="supprimer">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <button class="btn btn-danger btn-sm btn-delete" type="submit">Supprimer</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($utilisateurs)): ?>
                        <tr><td colspan="7"><div class="empty-state"><p>Aucun utilisateur trouvé.</p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="modalUtilisateur">
    <div class="modal">
        <div class="modal-header">
            <h3 id="modalTitle">Ajouter un utilisateur</h3>
            <button class="modal-close" onclick="closeModal('modalUtilisateur')">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" id="formAction" value="ajouter">
                <input type="hidden" name="id" id="userId" value="">

                <div class="form-group">
                    <label>Nom complet</label>
                    <input type="text" name="nom_complet" id="uNom" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="uEmail" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Rôle</label>
                        <select name="role" id="uRole" class="form-control" onchange="toggleRoleFields()" required>
                            <option value="etudiant">Étudiant</option>
                            <option value="enseignant">Enseignant</option>
                            <option value="admin">Administrateur</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="text" name="telephone" id="uTel" class="form-control">
                    </div>
                </div>

                <div id="etudiantFields">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Matricule</label>
                            <input type="text" name="matricule" id="uMatricule" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Niveau</label>
                            <input type="text" name="niveau" id="uNiveau" class="form-control" placeholder="Ex: Licence 3">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Filière</label>
                        <input type="text" name="filiere" id="uFiliere" class="form-control" placeholder="Ex: Informatique">
                    </div>
                </div>

                <div id="enseignantFields" style="display:none;">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Spécialité</label>
                            <input type="text" name="specialite" id="uSpecialite" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Département</label>
                            <input type="text" name="departement" id="uDepartement" class="form-control">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>
                        <input type="checkbox" name="est_actif" id="uActif" value="1" checked> Compte actif
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalUtilisateur')">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function resetModal() {
    document.getElementById('modalTitle').textContent = 'Ajouter un utilisateur';
    document.getElementById('formAction').value = 'ajouter';
    document.getElementById('userId').value = '';
    document.getElementById('uNom').value = '';
    document.getElementById('uEmail').value = '';
    document.getElementById('uRole').value = 'etudiant';
    document.getElementById('uTel').value = '';
    document.getElementById('uMatricule').value = '';
    document.getElementById('uNiveau').value = '';
    document.getElementById('uFiliere').value = '';
    document.getElementById('uSpecialite').value = '';
    document.getElementById('uDepartement').value = '';
    document.getElementById('uActif').checked = true;
    toggleRoleFields();
}

function toggleRoleFields() {
    var role = document.getElementById('uRole').value;
    document.getElementById('etudiantFields').style.display = role === 'etudiant' ? '' : 'none';
    document.getElementById('enseignantFields').style.display = role === 'enseignant' ? '' : 'none';
}

function editUtilisateur(u) {
    document.getElementById('modalTitle').textContent = 'Modifier un utilisateur';
    document.getElementById('formAction').value = 'modifier';
    document.getElementById('userId').value = u.id;
    document.getElementById('uNom').value = u.nom_complet;
    document.getElementById('uEmail').value = u.email;
    document.getElementById('uRole').value = u.role;
    document.getElementById('uTel').value = u.telephone || '';
    document.getElementById('uMatricule').value = u.matricule || '';
    document.getElementById('uNiveau').value = u.niveau || '';
    document.getElementById('uFiliere').value = u.filiere || '';
    document.getElementById('uSpecialite').value = u.specialite || '';
    document.getElementById('uDepartement').value = u.departement || '';
    document.getElementById('uActif').checked = u.est_actif == 1;
    toggleRoleFields();
    openModal('modalUtilisateur');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
