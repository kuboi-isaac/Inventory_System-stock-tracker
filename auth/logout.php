<?php
/**
 * Logout
 */
require_once __DIR__ . '/../config.php';

if (current_user() !== null) {
    audit_log('logout', 'User logged out');
}
logout_user();
redirect(BASE_URL . '/auth/login.php');
