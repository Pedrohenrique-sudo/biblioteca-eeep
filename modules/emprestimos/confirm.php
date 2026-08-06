<?php
require_once '../../includes/config.php';
require_once '../../includes/Database.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../../index.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id) {
    $db = Database::getInstance();
    $sql = "UPDATE agendamentos SET status = 'confirmado' WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);
    $_SESSION['success'] = 'Empréstimo confirmado com sucesso!';
}

redirect('index.php');
?>
