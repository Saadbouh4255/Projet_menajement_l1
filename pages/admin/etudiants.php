<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
redirigerSiRole('admin');

$page_title = 'Gestion des étudiants';
$conn = getConnexion();
$search = nettoyer($_GET['search'] ?? '');

$sql = "SELECT e.*, u.nom_complet, u.email, u.telephone, u.est_actif FROM etudiants e JOIN utilisateurs u ON e.utilisateur_id = u.id";
$params = [];
$types = '';
if ($search) {
    $sql .= " WHERE (u.nom_complet LIKE ? OR e.matricule LIKE ? OR u.email LIKE ?)";
    $p = "%$search%";
    $params = [$p, $p, $p];
    $types = 'sss';
}
$sql .= " ORDER BY u.nom_complet ASC";
$stmt = $conn->prepare($sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$etudiants = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <h3>Étudiants</h3>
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
            <h1>Gestion des étudiants</h1>
            <a href="<?= BASE_URL ?>/pages/admin/utilisateurs.php" class="btn btn-primary">+ Ajouter</a>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Liste des étudiants</h3>
                <div class="search-bar">
                    <input type="text" class="search-input" placeholder="Rechercher..." data-table="table-etudiants" value="<?= nettoyer($search) ?>">
                </div>
            </div>
            <div class="card-body" style="padding:0;">
                <table class="searchable-table" id="table-etudiants">
                    <thead>
                        <tr>
                            <th>Matricule</th>
                            <th>Nom complet</th>
                            <th>Email</th>
                            <th>Niveau</th>
                            <th>Filière</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($etudiants as $e): ?>
                        <tr>
                            <td><strong><?= nettoyer($e['matricule']) ?></strong></td>
                            <td><?= nettoyer($e['nom_complet']) ?></td>
                            <td><?= nettoyer($e['email']) ?></td>
                            <td><?= nettoyer($e['niveau'] ?? '—') ?></td>
                            <td><?= nettoyer($e['filiere'] ?? '—') ?></td>
                            <td><?= $e['est_actif'] ? '<span class="badge badge-success">Actif</span>' : '<span class="badge badge-danger">Inactif</span>' ?></td>
                            <td class="actions-cell">
                                <a href="<?= BASE_URL ?>/pages/admin/utilisateurs.php?search=<?= urlencode($e['nom_complet']) ?>" class="btn btn-info btn-sm">Modifier</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($etudiants)): ?>
                        <tr><td colspan="7"><div class="empty-state"><p>Aucun étudiant trouvé.</p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
