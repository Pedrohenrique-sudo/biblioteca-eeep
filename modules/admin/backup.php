<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

checkAdmin();

$backup_file = backupDatabase();

if ($backup_file) {
    $_SESSION['success'] = 'Backup realizado com sucesso! Arquivo: ' . basename($backup_file);
} else {
    $_SESSION['error'] = 'Erro ao realizar backup';
}

redirect('dashboard.php');
?>
