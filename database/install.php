<?php
require_once __DIR__ . '/../config/config.php';

$host = DB_HOST;
$user = DB_USER;
$pass = DB_PASS;

$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Erreur de connexion MySQL : " . $conn->connect_error);
}

$sql = file_get_contents(__DIR__ . '/database.sql');

if ($conn->multi_query($sql)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->next_result());
    echo "Base de données installée avec succès !<br>";
    echo "Utilisateurs par défaut :<br>";
    echo "- Admin: admin@gradia.mr / admin123<br>";
    echo "- Enseignant: alpha@supnum.mr / admin123<br>";
    echo "- Étudiant: 25074@supnum.mr / admin123<br>";
} else {
    echo "Erreur lors de l'installation : " . $conn->error;
}

$conn->close();
