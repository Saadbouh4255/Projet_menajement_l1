<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
redirigerSiNonConnecte();

$page_title = 'Mon Profil';
$message = '';
$error = '';
$userId = $_SESSION['utilisateur_id'];
$conn = getConnexion();

$stmt = $conn->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = nettoyer($_POST['nom_complet']);
    $telephone = nettoyer($_POST['telephone'] ?? '');

    $stmt = $conn->prepare("UPDATE utilisateurs SET nom_complet=?, telephone=? WHERE id=?");
    $stmt->bind_param("ssi", $nom, $telephone, $userId);
    $stmt->execute();

    if (!empty($_POST['mot_de_passe_nouveau'])) {
        $ancien = $_POST['mot_de_passe_actuel'] ?? '';
        $nouveau = $_POST['mot_de_passe_nouveau'];

        if (password_verify($ancien, $user['mot_de_passe'])) {
            $hash = password_hash($nouveau, PASSWORD_DEFAULT);
            $stmt2 = $conn->prepare("UPDATE utilisateurs SET mot_de_passe=? WHERE id=?");
            $stmt2->bind_param("si", $hash, $userId);
            $stmt2->execute();
            $message = 'Mot de passe mis à jour.';
        } else {
            $error = 'Mot de passe actuel incorrect.';
        }
    }

    if (!$error) {
        $message = 'Profil mis à jour.';
        $_SESSION['nom_complet'] = $nom;
        $user['nom_complet'] = $nom;
        $user['telephone'] = $telephone;
    }
}

$etudiant = null;
$enseignant = null;
if ($user['role'] === 'etudiant') {
    $etudiant = getEtudiantByUserId($userId);
} elseif ($user['role'] === 'enseignant') {
    $enseignant = getEnseignantByUserId($userId);
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <h3>Profil</h3>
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
            <h1>Mon Profil</h1>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?= nettoyer($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= nettoyer($error) ?></div><?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3>Informations personnelles</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-group">
                        <label>Nom complet</label>
                        <input type="text" name="nom_complet" class="form-control" value="<?= nettoyer($user['nom_complet']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" class="form-control" value="<?= nettoyer($user['email']) ?>" disabled>
                        <small style="color:var(--gray);">L'email ne peut pas être modifié.</small>
                    </div>
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="text" name="telephone" class="form-control" value="<?= nettoyer($user['telephone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Rôle</label>
                        <input type="text" class="form-control" value="<?= getRoleLabel($user['role']) ?>" disabled>
                    </div>

                    <?php if ($etudiant): ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Matricule</label>
                            <input type="text" class="form-control" value="<?= nettoyer($etudiant['matricule']) ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label>Niveau</label>
                            <input type="text" class="form-control" value="<?= nettoyer($etudiant['niveau'] ?? '—') ?>" disabled>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Filière</label>
                        <input type="text" class="form-control" value="<?= nettoyer($etudiant['filiere'] ?? '—') ?>" disabled>
                    </div>
                    <?php endif; ?>

                    <?php if ($enseignant): ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Spécialité</label>
                            <input type="text" class="form-control" value="<?= nettoyer($enseignant['specialite'] ?? '—') ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label>Département</label>
                            <input type="text" class="form-control" value="<?= nettoyer($enseignant['departement'] ?? '—') ?>" disabled>
                        </div>
                    </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Changer le mot de passe</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Mot de passe actuel</label>
                            <input type="password" name="mot_de_passe_actuel" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Nouveau mot de passe</label>
                            <input type="password" name="mot_de_passe_nouveau" class="form-control" minlength="4">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-warning">Changer le mot de passe</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
