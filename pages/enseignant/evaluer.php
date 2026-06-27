<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
redirigerSiRole('enseignant');

$page_title = 'Évaluer un projet';
$message = '';
$error = '';
$userId = $_SESSION['utilisateur_id'];
$enseignant = getEnseignantByUserId($userId);
$conn = getConnexion();

$projet_id = intval($_GET['projet_id'] ?? 0);
$projet = getProjetById($projet_id);

if (!$projet) {
    redirect(BASE_URL . '/pages/enseignant/projets_assignes.php');
}

$stmt = $conn->prepare("SELECT id FROM assignments_projets WHERE projet_id = ? AND enseignant_id = ?");
$stmt->bind_param("ii", $projet_id, $enseignant['id']);
$stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) {
    redirect(BASE_URL . '/pages/enseignant/projets_assignes.php');
}

$criteres = $conn->query("SELECT * FROM criteres_evaluation WHERE est_actif = 1 ORDER BY note_maximale DESC")->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare("SELECT * FROM evaluations WHERE projet_id = ? AND enseignant_id = ?");
$stmt->bind_param("ii", $projet_id, $enseignant['id']);
$stmt->execute();
$evaluationExistante = $stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $commentaire = nettoyer($_POST['commentaire_general'] ?? '');
    $est_final = isset($_POST['est_final']) ? 1 : 0;

    if ($evaluationExistante) {
        $evalId = $evaluationExistante['id'];
        $stmt = $conn->prepare("UPDATE evaluations SET commentaire_general=?, est_final=?, date_modification=NOW() WHERE id=?");
        $stmt->bind_param("sii", $commentaire, $est_final, $evalId);
        $stmt->execute();
    } else {
        $stmt = $conn->prepare("INSERT INTO evaluations (projet_id, enseignant_id, commentaire_general, est_final, soumis_le) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("iisi", $projet_id, $enseignant['id'], $commentaire, $est_final);
        $stmt->execute();
        $evalId = $stmt->insert_id;
    }

    $totalNote = 0;

    foreach ($criteres as $critere) {
        $critereId = $critere['id'];
        $noteKey = 'note_' . $critereId;
        $note = isset($_POST[$noteKey]) ? floatval($_POST[$noteKey]) : 0;

        $note = min($note, $critere['note_maximale']);

        if ($evaluationExistante) {
            $stmt = $conn->prepare("INSERT INTO notes (evaluation_id, critere_id, note) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE note = VALUES(note)");
        } else {
            $stmt = $conn->prepare("INSERT INTO notes (evaluation_id, critere_id, note) VALUES (?, ?, ?)");
        }
        $stmt->bind_param("iid", $evalId, $critereId, $note);
        $stmt->execute();

        $totalNote += $note;
    }

    $moyenne = round($totalNote, 2);
    $stmt = $conn->prepare("UPDATE evaluations SET note_generale = ? WHERE id = ?");
    $stmt->bind_param("di", $moyenne, $evalId);
    $stmt->execute();

    $stmt = $conn->prepare("UPDATE projets SET statut = 'evalue' WHERE id = ? AND statut != 'termine'");
    $stmt->bind_param("i", $projet_id);
    $stmt->execute();

    $message = 'Évaluation enregistrée. Note générale: ' . $moyenne . '/20';

    $evaluationExistante = $conn->prepare("SELECT * FROM evaluations WHERE projet_id = ? AND enseignant_id = ?");
    $evaluationExistante->bind_param("ii", $projet_id, $enseignant['id']);
    $evaluationExistante->execute();
    $evaluationExistante = $evaluationExistante->get_result()->fetch_assoc();
}

$notesExistantes = [];
if ($evaluationExistante) {
    $stmt = $conn->prepare("SELECT critere_id, note FROM notes WHERE evaluation_id = ?");
    $stmt->bind_param("i", $evaluationExistante['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $notesExistantes[$row['critere_id']] = $row['note'];
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <h3>Évaluer un projet</h3>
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
            <h1>Évaluation : <?= nettoyer($projet['titre']) ?></h1>
            <a href="<?= BASE_URL ?>/pages/enseignant/projets_assignes.php" class="btn btn-secondary">← Retour</a>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?= nettoyer($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= nettoyer($error) ?></div><?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3>Détails du projet</h3>
            </div>
            <div class="card-body">
                <div class="detail-grid">
                    <div class="detail-item">
                        <label>Titre</label>
                        <span><?= nettoyer($projet['titre']) ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Statut</label>
                        <span><?= getStatutBadge($projet['statut']) ?></span>
                    </div>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <label>Description</label>
                        <span><?= nl2br(nettoyer($projet['description'] ?? 'Aucune description')) ?></span>
                    </div>
                    <?php if ($projet['lien_github']): ?>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <label>Lien GitHub</label>
                        <span><a href="<?= nettoyer($projet['lien_github']) ?>" target="_blank"><?= nettoyer($projet['lien_github']) ?></a></span>
                    </div>
                    <?php endif; ?>
                    <?php
                    $fichiers = getFichiersByProjet($projet['id']);
                    if ($fichiers):
                    ?>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <label>Fichiers</label>
                        <span>
                            <ul style="margin:0;padding-left:18px;">
                            <?php foreach ($fichiers as $f): ?>
                                <li><a href="<?= BASE_URL . '/' . $f['chemin_fichier'] ?>" target="_blank"><?= nettoyer($f['nom_fichier']) ?></a></li>
                            <?php endforeach; ?>
                            </ul>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <form method="POST">
            <div class="card">
                <div class="card-header">
                    <h3>Notes selon les critères</h3>
                </div>
                <div class="card-body">
                    <div class="notes-grid">
                        <?php foreach ($criteres as $critere):
                            $noteValue = $notesExistantes[$critere['id']] ?? '';
                        ?>
                        <div class="note-card">
                            <h4><?= nettoyer($critere['nom']) ?></h4>
                            <div style="margin:8px 0;">
                                <input type="number" name="note_<?= $critere['id'] ?>" class="form-control note-input" style="text-align:center;font-size:1.5rem;font-weight:bold;" step="0.25" min="0" max="<?= $critere['note_maximale'] ?>" value="<?= $noteValue ?>" required data-max="<?= $critere['note_maximale'] ?>">
                            </div>
                            <small>/ <?= $critere['note_maximale'] ?> pts</small>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Commentaire général</h3>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <textarea name="commentaire_general" class="form-control" rows="4" placeholder="Ajoutez un commentaire sur le projet..."><?= $evaluationExistante ? nettoyer($evaluationExistante['commentaire_general'] ?? '') : '' ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="est_final" <?= ($evaluationExistante && $evaluationExistante['est_final']) ? 'checked' : '' ?>>
                            Marquer comme évaluation finale
                        </label>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-lg">Enregistrer l'évaluation</button>
                <a href="<?= BASE_URL ?>/pages/enseignant/projets_assignes.php" class="btn btn-secondary btn-lg">Annuler</a>
            </div>
        </form>
    </div>
</div>
<script>
document.querySelectorAll('.note-input').forEach(function(input) {
    input.addEventListener('input', function() {
        var max = parseFloat(this.getAttribute('data-max'));
        var val = parseFloat(this.value);
        if (val > max) {
            this.style.borderColor = '#e74c3c';
            this.style.color = '#e74c3c';
        } else {
            this.style.borderColor = '';
            this.style.color = '';
        }
    });
    input.addEventListener('blur', function() {
        var max = parseFloat(this.getAttribute('data-max'));
        var val = parseFloat(this.value);
        if (val > max) {
            this.value = max;
            this.style.borderColor = '';
            this.style.color = '';
        }
    });
});
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
