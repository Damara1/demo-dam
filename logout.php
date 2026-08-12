<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) {
    log_activity((int) current_user()['id'], 'logout', 'User logged out');
}
logout_user();
flash('success', 'You have been logged out.');
redirect('/login.php');
