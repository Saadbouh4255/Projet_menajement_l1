<?php
session_start();
ob_start();

define('DB_HOST', 'localhost');
define('DB_USER', 'gradia');
define('DB_PASS', 'gradia2024');
define('DB_NAME', 'gradia_db');

define('BASE_URL', 'http://localhost:8080');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024);

function getConnexion() {
    static $connexion = null;
    if ($connexion === null) {
        try {
            $connexion = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            if ($connexion->connect_error) {
                throw new Exception('Erreur de connexion: ' . $connexion->connect_error);
            }
            $connexion->set_charset('utf8mb4');
        } catch (Exception $e) {
            die('Erreur de base de données. Veuillez réessayer plus tard.');
        }
    }
    return $connexion;
}

function estConnecte() {
    return isset($_SESSION['utilisateur_id']);
}

function getRole() {
    return $_SESSION['role'] ?? null;
}

function redirigerSiNonConnecte() {
    if (!estConnecte()) {
        header('Location: ' . BASE_URL . '/pages/login.php');
        exit;
    }
}

function redirigerSiRole($roles) {
    redirigerSiNonConnecte();
    if (!in_array(getRole(), (array)$roles)) {
        header('Location: ' . BASE_URL . '/pages/erreur_403.php');
        exit;
    }
}

function nettoyer($valeur) {
    return htmlspecialchars(trim($valeur), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
