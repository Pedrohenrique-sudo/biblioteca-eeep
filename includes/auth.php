<?php
require_once 'config.php';
require_once 'Database.php';
require_once 'functions.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function login($email, $password) {
        try {
            $sql = "SELECT * FROM usuarios WHERE email = ? AND status = 'ativo'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if (!$user) {
                return ['success' => false, 'message' => 'Email ou senha inválidos'];
            }
            
            if (!password_verify($password, $user['senha'])) {
                return ['success' => false, 'message' => 'Email ou senha inválidos'];
            }
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['nome'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_type'] = $user['tipo'];
            
            return ['success' => true, 'user' => $user];
            
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Erro no banco: ' . $e->getMessage()];
        }
    }
    
    public function logout() {
        session_destroy();
        return ['success' => true];
    }
    
    public function register($data) {
        try {
            // Verificar se email já existe
            $sql = "SELECT id FROM usuarios WHERE email = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$data['email']]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Email já cadastrado'];
            }
            
            // Inserir usuário
            $sql = "INSERT INTO usuarios (nome, email, senha, telefone, tipo, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, 'ativo', NOW())";
            $stmt = $this->db->prepare($sql);
            $hashed_password = password_hash($data['senha'], PASSWORD_DEFAULT);
            $result = $stmt->execute([
                $data['nome'],
                $data['email'],
                $hashed_password,
                $data['telefone'] ?? '',
                $data['tipo'] ?? 'usuario'
            ]);
            
            if ($result) {
                $user_id = $this->db->lastInsertId();
                return ['success' => true, 'message' => 'Usuário cadastrado com sucesso!', 'id' => $user_id];
            }
            
            return ['success' => false, 'message' => 'Erro ao cadastrar usuário'];
            
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Erro: ' . $e->getMessage()];
        }
    }
}
?>
