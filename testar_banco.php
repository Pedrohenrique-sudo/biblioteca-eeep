<?php
require_once 'includes/config.php';
require_once 'includes/Database.php';

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    echo "✅ Conexão com o banco bem sucedida!\n\n";
    
    // Verificar tabelas
    $stmt = $conn->query("SHOW TABLES");
    echo "📋 Tabelas encontradas:\n";
    while ($row = $stmt->fetch()) {
        echo "  - " . $row['Tables_in_biblioteca_db'] . "\n";
    }
    
    // Verificar usuários
    $stmt = $conn->query("SELECT id, nome, email, tipo FROM usuarios");
    echo "\n👤 Usuários cadastrados:\n";
    while ($row = $stmt->fetch()) {
        echo "  - ID: {$row['id']} | {$row['nome']} | {$row['email']} | Tipo: {$row['tipo']}\n";
    }
    
    echo "\n✅ Sistema pronto para uso!\n";
    echo "🔗 Acesse: http://localhost:8000\n";
    echo "📧 Email: admin@biblioteca.com\n";
    echo "🔑 Senha: admin123\n";
    
} catch(PDOException $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
    echo "\nVerifique:\n";
    echo "1. Se o MySQL está rodando\n";
    echo "2. Se a senha em includes/config.php está correta\n";
    echo "3. Se o banco biblioteca_db existe\n";
}
?>
