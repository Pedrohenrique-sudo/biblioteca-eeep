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
    
    // Verificar se há livros usando esta categoria
    $sql_check = "SELECT COUNT(*) as total FROM livros WHERE categoria_id = ?";
    $stmt_check = $db->prepare($sql_check);
    $stmt_check->execute([$id]);
    $total = $stmt_check->fetch()['total'];
    
    if ($total > 0) {
        $_SESSION['error'] = 'Não é possível excluir uma categoria com livros vinculados';
    } else {
        $sql = "DELETE FROM categorias WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$id]);
        $_SESSION['success'] = 'Categoria excluída com sucesso';
    }
}

redirect('index.php');
?>
