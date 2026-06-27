<?php
function getEtudiantByUserId($userId) {
    $conn = getConnexion();
    $stmt = $conn->prepare("SELECT e.*, u.nom_complet, u.email, u.telephone FROM etudiants e JOIN utilisateurs u ON e.utilisateur_id = u.id WHERE e.utilisateur_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getEnseignantByUserId($userId) {
    $conn = getConnexion();
    $stmt = $conn->prepare("SELECT e.*, u.nom_complet, u.email, u.telephone FROM enseignants e JOIN utilisateurs u ON e.utilisateur_id = u.id WHERE e.utilisateur_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getProjetById($id) {
    $conn = getConnexion();
    $stmt = $conn->prepare("SELECT * FROM projets WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getGroupesByEtudiantId($etudiantId) {
    $conn = getConnexion();
    $stmt = $conn->prepare("SELECT g.* FROM groupes g JOIN membres_groupes mg ON g.id = mg.groupe_id WHERE mg.etudiant_id = ? ORDER BY g.nom");
    $stmt->bind_param("i", $etudiantId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getProjetsByEtudiant($etudiantId) {
    $conn = getConnexion();
    $stmt = $conn->prepare("SELECT p.*, g.nom as groupe_nom, g.id as groupe_id FROM projets p JOIN groupes g ON p.id = g.projet_id JOIN membres_groupes mg ON g.id = mg.groupe_id WHERE mg.etudiant_id = ? ORDER BY p.date_creation DESC");
    $stmt->bind_param("i", $etudiantId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getMembresGroupe($groupeId) {
    $conn = getConnexion();
    $stmt = $conn->prepare("SELECT mg.*, u.nom_complet, u.email, e.matricule FROM membres_groupes mg JOIN etudiants e ON mg.etudiant_id = e.id JOIN utilisateurs u ON e.utilisateur_id = u.id WHERE mg.groupe_id = ?");
    $stmt->bind_param("i", $groupeId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getEvaluationsByProjet($projetId) {
    $conn = getConnexion();
    $stmt = $conn->prepare("SELECT ev.*, u.nom_complet as enseignant_nom, e.specialite FROM evaluations ev JOIN enseignants e ON ev.enseignant_id = e.id JOIN utilisateurs u ON e.utilisateur_id = u.id WHERE ev.projet_id = ?");
    $stmt->bind_param("i", $projetId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getNotesByEvaluation($evaluationId) {
    $conn = getConnexion();
    $stmt = $conn->prepare("SELECT n.*, c.nom as critere_nom, c.note_maximale FROM notes n JOIN criteres_evaluation c ON n.critere_id = c.id WHERE n.evaluation_id = ?");
    $stmt->bind_param("i", $evaluationId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function compter($table, $condition = "") {
    $conn = getConnexion();
    $sql = "SELECT COUNT(*) as total FROM $table $condition";
    $result = $conn->query($sql);
    return $result ? $result->fetch_assoc()['total'] : 0;
}

function ajouterNotification($utilisateurId, $titre, $message, $lien = null) {
    $conn = getConnexion();
    $stmt = $conn->prepare("INSERT INTO notifications (utilisateur_id, titre, message, lien) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $utilisateurId, $titre, $message, $lien);
    $stmt->execute();
}

function calculerMoyenneEvaluation($evaluationId) {
    $notes = getNotesByEvaluation($evaluationId);
    if (empty($notes)) return 0;

    $total = 0;
    foreach ($notes as $note) {
        $total += $note['note'];
    }
    return round($total, 2);
}

function getRoleLabel($role) {
    $labels = [
        'admin' => 'Administrateur',
        'enseignant' => 'Enseignant',
        'etudiant' => 'Étudiant'
    ];
    return $labels[$role] ?? $role;
}

function getStatutBadge($statut) {
    $classes = [
        'en_attente' => 'badge-secondary',
        'en_cours' => 'badge-info',
        'soumis' => 'badge-warning',
        'evalue' => 'badge-success',
        'termine' => 'badge-success'
    ];
    $labels = [
        'en_attente' => 'En attente',
        'en_cours' => 'En cours',
        'soumis' => 'Soumis',
        'evalue' => 'Évalué',
        'termine' => 'Terminé'
    ];
    $class = $classes[$statut] ?? 'badge-secondary';
    $label = $labels[$statut] ?? $statut;
    return "<span class='badge $class'>$label</span>";
}

function getFichiersByProjet($projetId) {
    $conn = getConnexion();
    $stmt = $conn->prepare("SELECT * FROM fichiers_projet WHERE projet_id = ? ORDER BY date_upload DESC");
    $stmt->bind_param("i", $projetId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function uploadFichier($file, $destinationDir = null) {
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    $allowed = ['pdf', 'doc', 'docx', 'zip', 'rar', 'jpg', 'png', 'pptx', 'ppt'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return null;

    $dir = $destinationDir ?: __DIR__ . '/../uploads/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $filename = uniqid() . '_' . basename($file['name']);
    $path = $dir . $filename;
    if (move_uploaded_file($file['tmp_name'], $path)) {
        return ['chemin' => 'uploads/' . $filename, 'nom' => basename($file['name'])];
    }
    return null;
}

function sauvegarderFichiers($projetId, $files) {
    $conn = getConnexion();
    $stmt = $conn->prepare("INSERT INTO fichiers_projet (projet_id, nom_fichier, chemin_fichier, type_fichier) VALUES (?, ?, ?, ?)");
    $count = 0;
    foreach ($files['tmp_name'] as $i => $tmp) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
        $file = ['tmp_name' => $tmp, 'name' => $files['name'][$i], 'error' => $files['error'][$i]];
        $result = uploadFichier($file);
        if ($result) {
            $ext = strtolower(pathinfo($result['nom'], PATHINFO_EXTENSION));
            $stmt->bind_param("isss", $projetId, $result['nom'], $result['chemin'], $ext);
            $stmt->execute();
            $count++;
        }
    }
    return $count;
}
