<?php
require_once '../../includes/config.php';
require_once '../../includes/Database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

if (isLoggedIn()) {
    redirect('../../index.php');
}

$error = '';
$success = '';
$auth = new Auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nome' => sanitize($_POST['nome'] ?? ''),
        'email' => sanitize($_POST['email'] ?? ''),
        'senha' => $_POST['senha'] ?? '',
        'telefone' => sanitize($_POST['telefone'] ?? ''),
        'tipo' => 'usuario'
    ];
    
    if (empty($data['nome']) || empty($data['email']) || empty($data['senha'])) {
        $error = 'Preencha todos os campos obrigatórios';
    } elseif (strlen($data['senha']) < 6) {
        $error = 'A senha deve ter pelo menos 6 caracteres';
    } else {
        $result = $auth->register($data);
        if ($result['success']) {
            $success = $result['message'];
            // Redirecionar para login após 2 segundos
            echo "<meta http-equiv='refresh' content='2;url=login.php'>";
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <link href="../../assets/css/tema-eep-global.css" rel="stylesheet">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1B7A3D 0%, #0F5A2A 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .register-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            padding: 40px;
            width: 100%;
            max-width: 450px;
        }
        .register-card .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .register-card .logo i {
            font-size: 48px;
            color: #1B7A3D;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
        }
        .btn-register {
            background: linear-gradient(135deg, #1B7A3D 0%, #0F5A2A 100%);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            color: white;
            width: 100%;
            transition: all 0.3s;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
    </style>
</head>
<body>
    <div class="register-card animate__animated animate__fadeInUp">
        <div class="logo">
            <i class="fas fa-user-plus"></i>
            <h3>Criar Conta</h3>
            <p class="text-muted">Preencha os dados para se cadastrar</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <br><small>Redirecionando para o login...</small>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label for="nome" class="form-label">Nome Completo</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                    <input type="text" class="form-control" id="nome" name="nome" 
                           placeholder="Seu nome" required>
                </div>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="email" class="form-control" id="email" name="email" 
                           placeholder="seu@email.com" required>
                </div>
            </div>
            <div class="mb-3">
                <label for="telefone" class="form-label">Telefone</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-phone"></i></span>
                    <input type="tel" class="form-control" id="telefone" name="telefone" 
                           placeholder="(00) 00000-0000">
                </div>
            </div>
            <div class="mb-3">
                <label for="senha" class="form-label">Senha</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="senha" name="senha" 
                           placeholder="Mínimo 6 caracteres" required>
                </div>
            </div>
            <button type="submit" class="btn-register">
                <i class="fas fa-user-plus"></i> Cadastrar
            </button>
        </form>

        <div class="text-center mt-3">
            <p class="text-muted">Já tem conta? <a href="login.php" class="text-primary">Faça login</a></p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/page-transition.js"></script>
</body>
</html>
