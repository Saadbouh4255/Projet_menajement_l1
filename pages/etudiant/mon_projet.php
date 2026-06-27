<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
redirigerSiRole('etudiant');

$page_title = 'Mes Projets';
$message = '';
$error = '';
$userId = $_SESSION['utilisateur_id'];
$etudiant = getEtudiantByUserId($userId);
$conn = getConnexion();

$groupes = getGroupesByEtudiantId($etudiant['id']);
$projets = getProjetsByEtudiant($etudiant['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $groupe_id = intval($_POST['groupe_id'] ?? 0);

    if (!$groupe_id) {
        $error = 'Veuillez sélectionner un groupe.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM groupes WHERE id = ?");
        $stmt->bind_param("i", $groupe_id);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) {
            $error = 'Groupe invalide.';
        }
    }

    if (!$error) {
        $stmt = $conn->prepare("SELECT p.* FROM projets p JOIN groupes g ON p.id = g.projet_id WHERE g.id = ?");
        $stmt->bind_param("i", $groupe_id);
        $stmt->execute();
        $projet = $stmt->get_result()->fetch_assoc();

        if ($_POST['action'] === 'creer') {
            if ($projet) {
                $error = 'Ce groupe a déjà un projet.';
            } else {
                $titre = nettoyer($_POST['titre'] ?? '');
                $description = nettoyer($_POST['description'] ?? '');
                $lien_github = nettoyer($_POST['lien_github'] ?? '');
                if (!$titre) {
                    $error = 'Le titre est requis.';
                } else {
                    $stmt = $conn->prepare("INSERT INTO projets (titre, description, lien_github) VALUES (?, ?, ?)");
                    $stmt->bind_param("sss", $titre, $description, $lien_github);
                    if ($stmt->execute()) {
                        $projetId = $stmt->insert_id;
                        $stmt = $conn->prepare("UPDATE groupes SET projet_id = ? WHERE id = ?");
                        $stmt->bind_param("ii", $projetId, $groupe_id);
                        $stmt->execute();

                        if (isset($_FILES['fichiers']) && !empty($_FILES['fichiers']['name'][0])) {
                            $nb = sauvegarderFichiers($projetId, $_FILES['fichiers']);
                            if ($nb > 0) $message = "$nb fichier(s) déposé(s).";
                        }
                        $message = 'Projet créé avec succès.';
                        $projets = getProjetsByEtudiant($etudiant['id']);
                    } else {
                        $error = 'Erreur lors de la création.';
                    }
                }
            }
        } elseif ($_POST['action'] === 'modifier' && $projet) {
            $titre = nettoyer($_POST['titre']);
            $description = nettoyer($_POST['description'] ?? '');
            $lien_github = nettoyer($_POST['lien_github'] ?? '');
            $stmt = $conn->prepare("UPDATE projets SET titre=?, description=?, lien_github=? WHERE id=?");
            $stmt->bind_param("sssi", $titre, $description, $lien_github, $projet['id']);
            $stmt->execute();
            $message = 'Projet mis à jour.';

            if (isset($_FILES['fichiers']) && !empty($_FILES['fichiers']['name'][0])) {
                $nb = sauvegarderFichiers($projet['id'], $_FILES['fichiers']);
                if ($nb > 0) $message .= " $nb fichier(s) déposé(s).";
            }

            if (isset($_POST['soumettre'])) {
                $stmt = $conn->prepare("UPDATE projets SET statut='soumis', date_soumission=NOW() WHERE id=? AND statut != 'termine'");
                $stmt->bind_param("i", $projet['id']);
                $stmt->execute();
                $message .= ' Projet soumis pour évaluation.';
            }
            $projets = getProjetsByEtudiant($etudiant['id']);
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <h3>Mes Projets</h3>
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
            <h1>Mes Projets</h1>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?= nettoyer($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= nettoyer($error) ?></div><?php endif; ?>

        <?php if (empty($groupes)): ?>
        <div class="card">
            <div class="card-body">
                <div class="empty-state">
                    <div class="icon">👥</div>
                    <h3>Vous n'êtes dans aucun groupe</h3>
                    <p>Contactez votre administrateur pour être assigné à un groupe.</p>
                </div>
            </div>
        </div>
        <?php else: ?>

        <?php foreach ($groupes as $groupe):
            $stmt = $conn->prepare("SELECT p.* FROM projets p WHERE p.id = ?");
            $stmt->bind_param("i", $groupe['projet_id']);
            $stmt->execute();
            $projet = $stmt->get_result()->fetch_assoc();
            $membres = getMembresGroupe($groupe['id']);
            $fichiers = $projet ? getFichiersByProjet($projet['id']) : [];
            $evaluations = $projet ? getEvaluationsByProjet($projet['id']) : [];
        ?>
        <div class="card">
            <div class="card-header">
                <h3>Groupe : <?= nettoyer($groupe['nom']) ?></h3>
                <span><?= count($membres) ?> membre(s)</span>
            </div>
            <div class="card-body">
                <?php if (!$projet): ?>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="creer">
                    <input type="hidden" name="groupe_id" value="<?= $groupe['id'] ?>">
                    <h4 style="margin-bottom:12px;">Créer un projet</h4>
                    <div class="form-group">
                        <label>Titre du projet</label>
                        <input type="text" name="titre" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="4"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Lien GitHub</label>
                        <input type="url" name="lien_github" class="form-control" placeholder="https://github.com/...">
                    </div>
                    <div class="form-group">
                        <label>Fichiers du projet</label>
                        <input type="file" name="fichiers[]" class="form-control" multiple>
                    </div>
                    <button type="submit" class="btn btn-primary">Créer le projet</button>
                </form>
                <?php else: ?>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="modifier">
                    <input type="hidden" name="groupe_id" value="<?= $groupe['id'] ?>">
                    <div class="detail-grid" style="margin-bottom:15px;">
                        <div class="detail-item">
                            <label>Titre</label>
                            <input type="text" name="titre" class="form-control" value="<?= nettoyer($projet['titre']) ?>" required>
                        </div>
                        <div class="detail-item">
                            <label>Statut</label>
                            <span><?= getStatutBadge($projet['statut']) ?></span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3"><?= nettoyer($projet['description'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Lien GitHub</label>
                        <input type="url" name="lien_github" class="form-control" value="<?= nettoyer($projet['lien_github'] ?? '') ?>" placeholder="https://github.com/...">
                    </div>

                    <?php if ($fichiers): ?>
                    <div class="form-group">
                        <label>Fichiers déposés :</label>
                        <ul style="margin:5px 0 0 18px;">
                        <?php foreach ($fichiers as $f): ?>
                            <li><a href="<?= BASE_URL . '/' . $f['chemin_fichier'] ?>" target="_blank"><?= nettoyer($f['nom_fichier']) ?></a></li>
                        <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Ajouter des fichiers</label>
                        <input type="file" name="fichiers[]" class="form-control" multiple>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                        <?php if ($projet['statut'] !== 'soumis' && $projet['statut'] !== 'termine'): ?>
                        <button type="submit" name="soumettre" class="btn btn-success" onclick="return confirm('Soumettre le projet pour évaluation ?')">Soumettre</button>
                        <?php endif; ?>
                    </div>
                </form>

                <?php if ($evaluations): ?>
                <h4 style="margin:15px 0 8px;">Évaluations</h4>
                <table>
                    <thead>
                        <tr><th>Évaluateur</th><th>Note</th><th>Commentaire</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($evaluations as $ev):
                            $moyenne = calculerMoyenneEvaluation($ev['id']);
                        ?>
                        <tr>
                            <td><?= nettoyer($ev['enseignant_nom']) ?></td>
                            <td><strong><?= $ev['note_generale'] ?? $moyenne ?>/20</strong></td>
                            <td><?= nettoyer(substr($ev['commentaire_general'] ?? '', 0, 80)) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
