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
    
    // Verificar se há empréstimos ativos
    $sql_check = "SELECT COUNT(*) as total FROM agendamentos WHERE recurso_id = ? AND status != 'concluido'";
    $stmt_check = $db->prepare($sql_check);
    $stmt_check->execute([$id]);
    $total = $stmt_check->fetch()['total'];
    
    if ($total > 0) {
        $_SESSION['error'] = 'Não é possível excluir um livro com empréstimos ativos';
    } else {
        $sql = "DELETE FROM livros WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$id]);
        $_SESSION['success'] = 'Livro excluído com sucesso';
    }
}

redirect('index.php');
?>
