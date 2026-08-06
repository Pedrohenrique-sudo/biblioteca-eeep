<?php
require_once '../../includes/config.php';
require_once '../../includes/Database.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../../index.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id && $id != $_SESSION['user_id']) {
    $db = Database::getInstance();
    $sql = "DELETE FROM usuarios WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);
    $_SESSION['success'] = 'Usuário excluído com sucesso';
}

redirect('index.php');
?>
