<?php
// Função para redirecionar
function redirect($url) {
    header("Location: " . SITE_URL . $url);
    exit();
}

// Função para verificar se usuário está logado
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Função para verificar se é administrador
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

// Função para sanitizar dados
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Função para log de atividades (simplificada)
function logActivity($user_id, $action, $details = null) {
    return true;
}

// Função para formatar data
function formatDate($date, $format = 'd/m/Y H:i') {
    if (!$date) return '';
    return date($format, strtotime($date));
}

// Função para obter dados do usuário
function getUserData($user_id) {
    try {
        $db = Database::getInstance();
        $sql = "SELECT * FROM usuarios WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$user_id]);
        return $stmt->fetch();
    } catch(Exception $e) {
        return null;
    }
}

// Função para verificar permissão
function checkPermission() {
    if (!isLoggedIn()) {
        redirect('modules/auth/login.php');
    }
}

// Função para verificar se é admin
function checkAdmin() {
    checkPermission();
    if (!isAdmin()) {
        redirect('index.php');
    }
}

// Função para upload de arquivos
function uploadFile($file, $target_dir) {
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($file_extension, $allowed)) {
        return ['error' => 'Tipo de arquivo não permitido'];
    }
    if ($file['size'] > 5242880) {
        return ['error' => 'Arquivo muito grande. Máximo: 5MB'];
    }
    $new_filename = uniqid() . '.' . $file_extension;
    $target_file = $target_dir . $new_filename;
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['success' => true, 'filename' => $new_filename];
    }
    return ['error' => 'Erro ao fazer upload do arquivo'];
}

// Função para verificar conflitos de agendamento
function checkAgendaConflict($recurso_id, $data, $hora_inicio, $hora_fim, $ignore_id = null) {
    try {
        $db = Database::getInstance();
        $sql = "SELECT * FROM agendamentos 
                WHERE recurso_id = ? AND data = ? AND status != 'cancelado'
                AND ((hora_inicio < ? AND hora_fim > ?) OR (hora_inicio < ? AND hora_fim > ?)
                OR (hora_inicio >= ? AND hora_inicio < ?))";
        if ($ignore_id) {
            $sql .= " AND id != ?";
        }
        $stmt = $db->prepare($sql);
        $params = [$recurso_id, $data, $hora_fim, $hora_inicio, $hora_inicio, $hora_fim, $hora_inicio, $hora_fim];
        if ($ignore_id) {
            $params[] = $ignore_id;
        }
        $stmt->execute($params);
        return $stmt->fetch();
    } catch(Exception $e) {
        return null;
    }
}

// Função para enviar email (simplificada)
function sendEmail($to, $subject, $message, $from = null) {
    return true;
}
?>
