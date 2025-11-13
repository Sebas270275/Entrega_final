<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isLoggedIn() && $_SESSION['user_role'] === 'admin';
}

function isEntrenador() {
    return isLoggedIn() && $_SESSION['user_role'] === 'entrenador';
}

function isUsuario() {
    return isLoggedIn() && $_SESSION['user_role'] === 'usuario';
}

function isSoporte() {
    return isLoggedIn() && $_SESSION['user_role'] === 'soporte';
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header('Location: ../auth/login.php');
        exit();
    }
}

function redirectBasedOnRole() {
    if (isLoggedIn()) {
        switch($_SESSION['user_role']) {
            case 'admin':
                header('Location: ../admin/dashboard.php');
                break;
            case 'entrenador':
                header('Location: ../entrenador/dashboard.php');
                break;
            case 'usuario':
                header('Location: ../usuario/dashboard.php');
                break;
            case 'soporte':
                header('Location: ../soporte/tickets.php');
                break;
            default:
                header('Location: ../index.php');
        }
        exit();
    }
}

function requireRole($role) {
    redirectIfNotLoggedIn();
    
    $hasAccess = false;
    switch($role) {
        case 'admin':
            $hasAccess = isAdmin();
            break;
        case 'entrenador':
            $hasAccess = isEntrenador();
            break;
        case 'usuario':
            $hasAccess = isUsuario();
            break;
        case 'soporte':
            $hasAccess = isSoporte();
            break;
    }
    
    if (!$hasAccess) {
        header('Location: ../index.php?error=unauthorized');
        exit();
    }
}
?>