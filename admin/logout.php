<?php
require_once '../includes/bootstrap.php';

$admin = new Admin();

// Perform logout
$admin->logout();

// Set success message
setFlashMessage('You have been successfully logged out.', 'success');

// Redirect to login page
redirect(url('admin/login.php'));
?>

