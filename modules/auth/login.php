<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/Database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

if (isLoggedIn()) {
    header('Location: http://localhost/biblioteca/index.php');
    exit();
}

$error = '';
$auth = new Auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? sanitize($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    if (empty($email) || empty($password)) {
        $error = 'Preencha todos os campos';
    } else {
        $result = $auth->login($email, $password);
        if ($result['success']) {
            header('Location: http://localhost/biblioteca/index.php');
            exit();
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
    <title>Login - EEP Venceslau Vieira Batista</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/tema-eep.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #B5B1A7 !important;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 50px rgba(0,0,0,0.15);
            padding: 50px 40px;
            width: 100%;
            max-width: 420px;
            animation: fadeInUp 0.6s ease;
            border-top: 5px solid #F5B81B;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .login-card .logo { text-align: center; margin-bottom: 35px; }
        .login-card .logo img {
            width: 130px;
            height: auto;
            margin-bottom: 15px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        .login-card .logo h3 {
            color: #1B7A3D;
            margin-top: 10px;
            font-weight: 700;
            font-size: 20px;
        }
        .login-card .logo p {
            color: #636e72;
            font-size: 14px;
            margin-top: 5px;
        }
        .form-control {
            border-radius: 12px;
            padding: 14px 18px;
            border: 2px solid #e9ecef;
            font-size: 15px;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: #1B7A3D;
            box-shadow: 0 0 0 4px rgba(27, 122, 61, 0.15);
        }
        .input-group-text {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-right: none;
            border-radius: 12px 0 0 12px;
            color: #636e72;
        }
        .input-group .form-control {
            border-left: none;
            border-radius: 0 12px 12px 0;
        }
        .btn-login {
            background: linear-gradient(135deg, #1B7A3D 0%, #0F5A2A 100%);
            border: none;
            border-radius: 12px;
            padding: 14px;
            font-weight: 600;
            font-size: 16px;
            color: white;
            width: 100%;
            transition: all 0.3s;
            margin-top: 10px;
        }
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(27, 122, 61, 0.4);
            color: white;
        }
        .btn-login i { color: #F5B81B; margin-right: 8px; }
        .forgot-link { color: #1B7A3D; text-decoration: none; font-size: 14px; }
        .forgot-link:hover { color: #0F5A2A; text-decoration: underline; }
        .form-check-label { font-size: 14px; color: #636e72; }
        .alert { border-radius: 12px; border: none; padding: 12px 18px; font-size: 14px; }
        .alert-danger { background: #fee2e2; color: #dc2626; }
        .text-muted a { color: #1B7A3D; text-decoration: none; font-weight: 600; }
        .text-muted a:hover { color: #0F5A2A; text-decoration: underline; }
        .divider { text-align: center; margin: 20px 0; position: relative; }
        .divider::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            width: 100%;
            height: 1px;
            background: #e9ecef;
        }
        .divider span {
            background: white;
            padding: 0 15px;
            position: relative;
            color: #636e72;
            font-size: 13px;
        }
        @media (max-width: 480px) {
            .login-card { padding: 30px 20px; }
            .login-card .logo img { width: 100px; }
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="logo">
            <img src="/biblioteca/assets/img/brasao-eep.jpg" alt="Brasão EEP Venceslau Vieira Batista">
            <h3>EEP Venceslau Vieira Batista</h3>
            <p>Sistema de Biblioteca</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="email" class="form-control" id="email" name="email" 
                           placeholder="seu@email.com" value="admin@biblioteca.com" required autofocus>
                </div>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Senha</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" 
                           placeholder="Digite sua senha" value="admin123" required>
                </div>
            </div>
            <div class="mb-3 d-flex justify-content-between align-items-center">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remember">
                    <label class="form-check-label" for="remember">Lembrar-me</label>
                </div>
                <a href="forgot-password.php" class="forgot-link">Esqueceu a senha?</a>
            </div>
            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Entrar
            </button>
        </form>

        <div class="divider"><span>ou</span></div>

        <div class="text-center mt-3">
            <p class="text-muted">Não tem conta? <a href="register.php">Cadastre-se</a></p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
