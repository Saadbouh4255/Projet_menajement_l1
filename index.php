<?php
require_once __DIR__ . '/config/config.php';

if (estConnecte()) {
    redirect(BASE_URL . '/pages/dashboard.php');
} else {
    redirect(BASE_URL . '/pages/login.php');
}
