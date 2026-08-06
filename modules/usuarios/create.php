<?php
require_once '../../includes/config.php';
require_once '../../includes/Database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

// Verificar se está logado e é admin
if (!isLoggedIn() || !isAdmin()) {
    header('Location: http://localhost/biblioteca/index.php');
    exit();
}

$error = '';
$success = '';
$auth = new Auth();
$db = Database::getInstance();

// Buscar usuários existentes para validação em tempo real
$stmt = $db->query("SELECT email FROM usuarios");
$emails_existentes = $stmt->fetchAll(PDO::FETCH_COLUMN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $tipo = $_POST['tipo'] ?? 'usuario';
    
    // ===== VALIDAÇÕES DETALHADAS =====
    $erros = [];
    
    // 1. Validar Nome
    if (empty($nome)) {
        $erros['nome'] = 'O nome é obrigatório';
    } elseif (strlen($nome) < 3) {
        $erros['nome'] = 'O nome deve ter pelo menos 3 caracteres';
    }
    
    // 2. Validar Email
    if (empty($email)) {
        $erros['email'] = 'O email é obrigatório';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros['email'] = 'Digite um email válido (exemplo: usuario@email.com)';
    } elseif (in_array($email, $emails_existentes)) {
        $erros['email'] = 'Este email já está cadastrado no sistema. Tente outro.';
    }
    
    // 3. Validar Senha
    if (empty($senha)) {
        $erros['senha'] = 'A senha é obrigatória';
    } elseif (strlen($senha) < 6) {
        $erros['senha'] = 'A senha deve ter pelo menos 6 caracteres';
    } elseif (!preg_match('/[a-z]/', $senha)) {
        $erros['senha'] = 'A senha deve conter pelo menos uma letra minúscula';
    } elseif (!preg_match('/[A-Z]/', $senha)) {
        $erros['senha'] = 'A senha deve conter pelo menos uma letra maiúscula';
    } elseif (!preg_match('/[0-9]/', $senha)) {
        $erros['senha'] = 'A senha deve conter pelo menos um número';
    }
    
    // 4. Validar Telefone (opcional)
    if (!empty($telefone) && !preg_match('/^\(?[0-9]{2}\)? ?[0-9]{4,5}-?[0-9]{4}$/', $telefone)) {
        $erros['telefone'] = 'Digite um telefone válido (exemplo: (85) 99999-9999)';
    }
    
    // Se não houver erros, cadastrar
    if (empty($erros)) {
        $data = [
            'nome' => $nome,
            'email' => $email,
            'senha' => $senha,
            'telefone' => $telefone,
            'tipo' => $tipo
        ];
        
        $result = $auth->register($data);
        if ($result['success']) {
            $success = '✅ Usuário cadastrado com sucesso!';
            echo '<meta http-equiv="refresh" content="2;url=index.php">';
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Usuário - EEP Venceslau Vieira Batista</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/tema-eep.css" rel="stylesheet">
    <style>
        .sidebar { min-height: 100vh; background: linear-gradient(180deg, #0d1117 0%, #161b22 100%) !important; border-right: 2px solid #1B7A3D; }
        .sidebar .nav-link { color: #8b949e; padding: 12px 20px; border-radius: 10px; margin: 4px 10px; transition: all 0.3s; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,0.05); color: #fff; }
        .sidebar .nav-link.active { background: linear-gradient(135deg, #1B7A3D 0%, #0F5A2A 100%); color: #fff; }
        .sidebar .nav-link i { width: 25px; }
        
        .profile-avatar { width: 80px; height: 80px; border-radius: 50%; border: 3px solid #1B7A3D; margin: 0 auto; overflow: hidden; }
        .profile-avatar img { width: 100%; height: 100%; object-fit: cover; }
        
        .dashboard-area { background: #B5B1A7 !important; min-height: 100vh; padding: 20px; border-radius: 20px 0 0 20px; }
        .btn-gradient { background: linear-gradient(135deg, #1B7A3D 0%, #0F5A2A 100%); color: #fff; border: none; border-radius: 10px; padding: 10px 25px; transition: all 0.3s; }
        .btn-gradient:hover { color: #fff; transform: translateY(-2px); box-shadow: 0 5px 20px rgba(27,122,61,0.4); }
        .content-card { border: none; border-radius: 16px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); background: #fff; }
        .content-card .card-header { background: transparent; border-bottom: 2px solid #f0f2f5; padding: 18px 24px; font-weight: 600; }
        .content-card .card-body { padding: 20px 24px; }
        
        /* Estilos para validação */
        .is-invalid {
            border-color: #dc3545 !important;
        }
        .invalid-feedback {
            display: block !important;
            color: #dc3545;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        .is-valid {
            border-color: #198754 !important;
        }
        .valid-feedback {
            display: block !important;
            color: #198754;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        .alert-danger {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
            border-radius: 10px;
            padding: 15px 20px;
        }
        .alert-danger ul {
            margin: 0;
            padding-left: 20px;
        }
        .alert-danger li {
            list-style: none;
        }
        .alert-danger li::before {
            content: "• ";
            font-weight: bold;
        }
        
        body.dark-mode .dashboard-area { background: #1a1a1a !important; }
        body.dark-mode .content-card { background: #2d2d2d; border: 1px solid #3d3d3d; }
        body.dark-mode .content-card .card-header { border-bottom-color: #3d3d3d; color: #e0e0e0; }
        body.dark-mode .form-control { background: #0d1117; border-color: #3d3d3d; color: #e0e0e0; }
        body.dark-mode .form-control:focus { border-color: #1B7A3D; box-shadow: 0 0 0 0.2rem rgba(27,122,61,0.25); }
        body.dark-mode .text-muted { color: #8b949e !important; }
        body.dark-mode .form-label { color: #8b949e; }
        body.dark-mode .alert-danger { background: #2d1b1b; border-color: #dc3545; color: #f8d7da; }
        
        .page-content { animation: fadeInPage 0.5s ease forwards; }
        @keyframes fadeInPage {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../../includes/sidebar.php'; ?>
            
            <div class="col-md-9 ms-sm-auto col-lg-10 px-0">
                <div class="dashboard-area page-content">
                    <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom px-3">
                        <div>
                            <h2><i class="fas fa-user-plus text-primary"></i> Novo Usuário</h2>
                            <small class="text-muted">Preencha os dados para cadastrar um novo usuário</small>
                        </div>
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Voltar
                        </a>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($erros)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i> <strong>Por favor, corrija os seguintes erros:</strong>
                            <ul>
                                <?php foreach ($erros as $campo => $mensagem): ?>
                                    <li><?php echo $mensagem; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="content-card">
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nome Completo *</label>
                                        <input type="text" 
                                               class="form-control <?php echo isset($erros['nome']) ? 'is-invalid' : ''; ?>" 
                                               name="nome" 
                                               value="<?php echo htmlspecialchars($nome ?? ''); ?>"
                                               required>
                                        <?php if (isset($erros['nome'])): ?>
                                            <div class="invalid-feedback"><?php echo $erros['nome']; ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email *</label>
                                        <input type="email" 
                                               class="form-control <?php echo isset($erros['email']) ? 'is-invalid' : ''; ?>" 
                                               name="email" 
                                               value="<?php echo htmlspecialchars($email ?? ''); ?>"
                                               required>
                                        <?php if (isset($erros['email'])): ?>
                                            <div class="invalid-feedback"><?php echo $erros['email']; ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Senha *</label>
                                        <input type="password" 
                                               class="form-control <?php echo isset($erros['senha']) ? 'is-invalid' : ''; ?>" 
                                               name="senha" 
                                               required>
                                        <?php if (isset($erros['senha'])): ?>
                                            <div class="invalid-feedback"><?php echo $erros['senha']; ?></div>
                                        <?php endif; ?>
                                        <small class="text-muted">Mínimo 6 caracteres, com letras maiúsculas, minúsculas e números</small>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Telefone</label>
                                        <input type="tel" 
                                               class="form-control <?php echo isset($erros['telefone']) ? 'is-invalid' : ''; ?>" 
                                               name="telefone" 
                                               value="<?php echo htmlspecialchars($telefone ?? ''); ?>"
                                               placeholder="(85) 99999-9999">
                                        <?php if (isset($erros['telefone'])): ?>
                                            <div class="invalid-feedback"><?php echo $erros['telefone']; ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Tipo</label>
                                        <select class="form-control" name="tipo">
                                            <option value="usuario" <?php echo ($tipo ?? '') == 'usuario' ? 'selected' : ''; ?>>Usuário Comum</option>
                                            <option value="admin" <?php echo ($tipo ?? '') == 'admin' ? 'selected' : ''; ?>>Administrador</option>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-gradient">
                                    <i class="fas fa-save"></i> Salvar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
