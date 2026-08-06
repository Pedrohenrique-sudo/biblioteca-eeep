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
    
    // Buscar o empréstimo
    $sql = "SELECT * FROM agendamentos WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);
    $emprestimo = $stmt->fetch();
    
    if ($emprestimo) {
        // Devolver quantidade do livro
        $stmt = $db->prepare("UPDATE livros SET quantidade = quantidade + 1 WHERE id = ?");
        $stmt->execute([$emprestimo['recurso_id']]);
        
        $sql = "UPDATE agendamentos SET status = 'concluido' WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$id]);
        $_SESSION['success'] = 'Livro devolvido com sucesso!';
    } else {
        $_SESSION['error'] = 'Empréstimo não encontrado';
    }
}

redirect('index.php');
?>
