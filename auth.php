<?php
require_once 'db.php';

function require_owner_login() {
    if (empty($_SESSION['owner_id'])) {
        header('Location: login.php');
        exit;
    }
}
