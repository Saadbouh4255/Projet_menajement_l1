<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
redirigerSiRole('admin');

$page_title = 'Gestion des enseignants';
$conn = getConnexion();
$search = nettoyer($_GET['search'] ?? '');

$sql = "SELECT en.*, u.nom_complet, u.email, u.telephone, u.est_actif FROM enseignants en JOIN utilisateurs u ON en.utilisateur_id = u.id";
$params = [];
$types = '';
if ($search) {
    $sql .= " WHERE (u.nom_complet LIKE ? OR u.email LIKE ? OR en.specialite LIKE ?)";
    $p = "%$search%";
    $params = [$p, $p, $p];
    $types = 'sss';
}
$sql .= " ORDER BY u.nom_complet ASC";
$stmt = $conn->prepare($sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$enseignants = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <h3>Enseignants</h3>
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
            <h1>Gestion des enseignants</h1>
            <a href="<?= BASE_URL ?>/pages/admin/utilisateurs.php" class="btn btn-primary">+ Ajouter</a>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Liste des enseignants</h3>
                <div class="search-bar">
                    <input type="text" class="search-input" placeholder="Rechercher..." data-table="table-enseignants">
                </div>
            </div>
            <div class="card-body" style="padding:0;">
                <table class="searchable-table" id="table-enseignants">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Spécialité</th>
                            <th>Département</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enseignants as $en): ?>
                        <tr>
                            <td><?= nettoyer($en['nom_complet']) ?></td>
                            <td><?= nettoyer($en['email']) ?></td>
                            <td><?= nettoyer($en['specialite'] ?? '—') ?></td>
                            <td><?= nettoyer($en['departement'] ?? '—') ?></td>
                            <td><?= $en['est_actif'] ? '<span class="badge badge-success">Actif</span>' : '<span class="badge badge-danger">Inactif</span>' ?></td>
                            <td class="actions-cell">
                                <a href="<?= BASE_URL ?>/pages/admin/utilisateurs.php?search=<?= urlencode($en['nom_complet']) ?>" class="btn btn-info btn-sm">Modifier</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($enseignants)): ?>
                        <tr><td colspan="6"><div class="empty-state"><p>Aucun enseignant trouvé.</p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
