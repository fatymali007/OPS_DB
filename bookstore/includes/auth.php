<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();}

function logged_in($rel_path = '') {
    if (!isset($_SESSION['role'])) {
        header("Location: {$rel_path}login.php");
        exit;
        }
}

function auth_role($role, $rel_path = '') {
    logged_in($rel_path);
    if ($_SESSION['role'] !== $role) {
        header("Location: {$rel_path}index.php");
        exit;
        }
}