<?php
// Configurações do banco de dados
define('DB_HOST', 'localhost');
define('DB_NAME', 'biblioteca_db');
define('DB_USER', 'root');
define('DB_PASS', 'admin123');

// Configurações do sistema
define('SITE_NAME', 'Sistema de Gerenciamento de Biblioteca');
define('SITE_URL', 'http://localhost/biblioteca/');
define('ADMIN_EMAIL', 'admin@biblioteca.com');

// Configurações de sessão
define('SESSION_TIMEOUT', 3600);

// Configurações de upload
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/livros/');
define('MAX_FILE_SIZE', 5242880);
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif']);

// Iniciar sessão apenas se não estiver ativa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuração de timezone
date_default_timezone_set('America/Sao_Paulo');
?>
