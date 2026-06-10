<?php
require_once __DIR__ . '/config/database.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        redirect(APP_URL . '/admin/index.php');
    } else {
        redirect(APP_URL . '/user/index.php');
    }
} else {
    redirect(APP_URL . '/login.php');
}
