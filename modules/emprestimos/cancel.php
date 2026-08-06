<?php
require_once '../../includes/config.php';
require_once '../../includes/Database.php';
require_once '../../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../../index.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];
$is_admin = isAdmin();

if ($id) {
    $db = Database::getInstance();
    
    // Verificar permissão
    $sql = "SELECT * FROM agendamentos WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);
    $emprestimo = $stmt->fetch();
    
    if ($emprestimo && ($is_admin || $emprestimo['usuario_id'] == $user_id)) {
        // Devolver quantidade do livro
        $stmt = $db->prepare("UPDATE livros SET quantidade = quantidade + 1 WHERE id = ?");
        $stmt->execute([$emprestimo['recurso_id']]);
        
        $sql = "UPDATE agendamentos SET status = 'cancelado' WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$id]);
        $_SESSION['success'] = 'Empréstimo cancelado com sucesso!';
    } else {
        $_SESSION['error'] = 'Empréstimo não encontrado ou sem permissão';
    }
}

redirect('index.php');
?>
