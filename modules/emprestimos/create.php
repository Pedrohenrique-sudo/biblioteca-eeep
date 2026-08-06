<?php
require_once '../../includes/config.php';
require_once '../../includes/Database.php';
require_once '../../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../../modules/auth/login.php');
}

$db = Database::getInstance();
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Buscar livros disponíveis em ORDEM ALFABÉTICA
$livros = $db->query("SELECT * FROM livros WHERE status = 'disponivel' AND quantidade > 0 ORDER BY nome ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $livro_id = (int)$_POST['livro_id'];
    $data = sanitize($_POST['data']);
    $data_devolucao = sanitize($_POST['data_devolucao']);
    $observacao = sanitize($_POST['observacao'] ?? '');
    
    if (!$livro_id || !$data || !$data_devolucao) {
        $error = 'Preencha todos os campos obrigatórios';
    } elseif ($data_devolucao <= $data) {
        $error = 'A data de devolução deve ser maior que a data do empréstimo';
    } else {
        $stmt = $db->prepare("SELECT quantidade FROM livros WHERE id = ?");
        $stmt->execute([$livro_id]);
        $livro = $stmt->fetch();
        
        if ($livro && $livro['quantidade'] > 0) {
            $sql = "INSERT INTO agendamentos (recurso_id, usuario_id, data, data_devolucao, hora_inicio, hora_fim, observacao, status, created_at) 
                    VALUES (?, ?, ?, ?, '00:00:00', '23:59:59', ?, 'pendente', NOW())";
            $stmt = $db->prepare($sql);
            $result = $stmt->execute([$livro_id, $user_id, $data, $data_devolucao, $observacao]);
            
            if ($result) {
                $stmt = $db->prepare("UPDATE livros SET quantidade = quantidade - 1 WHERE id = ?");
                $stmt->execute([$livro_id]);
                
                $success = '✅ Empréstimo solicitado com sucesso! Aguarde a confirmação.';
                echo '<meta http-equiv="refresh" content="2;url=index.php">';
            } else {
                $error = '❌ Erro ao solicitar empréstimo';
            }
        } else {
            $error = 'Este livro não está disponível para empréstimo';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Empréstimo - EEP Venceslau Vieira Batista</title>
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
        
        body.dark-mode .dashboard-area { background: #1a1a1a !important; }
        body.dark-mode .content-card { background: #2d2d2d; border: 1px solid #3d3d3d; }
        body.dark-mode .content-card .card-header { border-bottom-color: #3d3d3d; color: #e0e0e0; }
        body.dark-mode .form-control { background: #0d1117; border-color: #3d3d3d; color: #e0e0e0; }
        body.dark-mode .form-control:focus { border-color: #1B7A3D; box-shadow: 0 0 0 0.2rem rgba(27,122,61,0.25); }
        body.dark-mode .text-muted { color: #8b949e !important; }
        body.dark-mode .form-label { color: #8b949e; }
        
        .page-content { animation: fadeInPage 0.5s ease forwards; }
        @keyframes fadeInPage {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Estilo para o select com scroll */
        select.form-control {
            max-height: 200px;
            overflow-y: auto;
        }
        select.form-control option {
            padding: 8px 12px;
        }
        select.form-control option:hover {
            background: #1B7A3D;
            color: #fff;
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
                            <h2><i class="fas fa-hand-holding text-primary"></i> Novo Empréstimo</h2>
                            <small class="text-muted">Solicite um empréstimo de livro</small>
                        </div>
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Voltar
                        </a>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <div class="content-card">
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Livro *</label>
                                        <select class="form-control" name="livro_id" required>
                                            <option value="">-- Selecione um livro --</option>
                                            <?php foreach ($livros as $livro): ?>
                                                <option value="<?php echo $livro['id']; ?>">
                                                    <?php echo htmlspecialchars($livro['nome']); ?> 
                                                    (<?php echo $livro['quantidade']; ?> disponíveis)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="text-muted">Livros em ordem alfabética</small>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Data do Empréstimo *</label>
                                        <input type="date" class="form-control" name="data" 
                                               value="<?php echo date('Y-m-d'); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Data de Devolução *</label>
                                        <input type="date" class="form-control" name="data_devolucao" 
                                               value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" required>
                                        <small class="text-muted">Prazo padrão: 7 dias</small>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Observação</label>
                                        <textarea class="form-control" name="observacao" rows="3" placeholder="Informações adicionais sobre o empréstimo..."></textarea>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-gradient">
                                    <i class="fas fa-save"></i> Solicitar Empréstimo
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
