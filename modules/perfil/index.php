<?php
require_once '../../includes/config.php';
require_once '../../includes/Database.php';
require_once '../../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../../modules/auth/login.php');
}

$db = Database::getInstance();
$user_id = $_SESSION['user_id'];
$user = getUserData($user_id);

// Estatísticas do usuário
$stmt = $db->prepare("SELECT COUNT(*) as total FROM agendamentos WHERE usuario_id = ?");
$stmt->execute([$user_id]);
$total_emprestimos = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM agendamentos WHERE usuario_id = ? AND status = 'confirmado'");
$stmt->execute([$user_id]);
$emprestimos_ativos = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM agendamentos WHERE usuario_id = ? AND status = 'pendente'");
$stmt->execute([$user_id]);
$emprestimos_pendentes = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM agendamentos WHERE usuario_id = ? AND status = 'concluido'");
$stmt->execute([$user_id]);
$emprestimos_devolvidos = $stmt->fetch()['total'];

// Últimos empréstimos do usuário
$stmt = $db->prepare("SELECT a.*, l.nome as livro_nome 
                       FROM agendamentos a 
                       JOIN livros l ON a.recurso_id = l.id 
                       WHERE a.usuario_id = ? 
                       ORDER BY a.created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$ultimos_emprestimos = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'export_pdf') {
        try {
            require_once '../../vendor/autoload.php';
            
            if (!class_exists('Dompdf\Dompdf')) {
                throw new Exception('DomPDF não encontrado');
            }
            
            $dompdf = new Dompdf\Dompdf();
            $options = new Dompdf\Options();
            $options->set('defaultFont', 'Arial');
            $dompdf->setOptions($options);
            
            $html = '
            <html>
            <head>
                <meta charset="UTF-8">
                <style>
                    body { font-family: Arial, sans-serif; padding: 20px; }
                    h1 { color: #1B7A3D; text-align: center; border-bottom: 2px solid #1B7A3D; padding-bottom: 10px; }
                    .info-row { display: flex; padding: 6px 0; border-bottom: 1px solid #eee; }
                    .label { font-weight: bold; width: 120px; color: #1B7A3D; }
                    .value { flex: 1; }
                    .stat-box { display: inline-block; width: 22%; margin: 1%; padding: 12px; background: #f5f5f5; border-radius: 8px; text-align: center; }
                    .stat-number { font-size: 20px; font-weight: bold; color: #1B7A3D; }
                    .stat-label { font-size: 11px; color: #666; }
                    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                    th { background: #1B7A3D; color: #fff; padding: 8px; text-align: left; }
                    td { padding: 8px; border-bottom: 1px solid #eee; }
                    .footer { margin-top: 30px; text-align: center; font-size: 10px; color: #999; border-top: 1px solid #eee; padding-top: 10px; }
                </style>
            </head>
            <body>
                <h1>Perfil do Usuário</h1>
                <h2>Dados Pessoais</h2>
                <div class="info-row"><span class="label">Nome:</span><span class="value">'.htmlspecialchars($user['nome']).'</span></div>
                <div class="info-row"><span class="label">Email:</span><span class="value">'.htmlspecialchars($user['email']).'</span></div>
                <div class="info-row"><span class="label">Telefone:</span><span class="value">'.htmlspecialchars($user['telefone'] ?? 'Não informado').'</span></div>
                <div class="info-row"><span class="label">Tipo:</span><span class="value">'.ucfirst($user['tipo']).'</span></div>
                <div class="info-row"><span class="label">Status:</span><span class="value">'.ucfirst($user['status']).'</span></div>
                <div class="info-row"><span class="label">Cadastro:</span><span class="value">'.formatDate($user['created_at']).'</span></div>
                
                <h2>Estatísticas</h2>
                <div>
                    <div class="stat-box"><div class="stat-number">'.$total_emprestimos.'</div><div class="stat-label">Total</div></div>
                    <div class="stat-box"><div class="stat-number">'.$emprestimos_ativos.'</div><div class="stat-label">Ativos</div></div>
                    <div class="stat-box"><div class="stat-number">'.$emprestimos_pendentes.'</div><div class="stat-label">Pendentes</div></div>
                    <div class="stat-box"><div class="stat-number">'.$emprestimos_devolvidos.'</div><div class="stat-label">Devolvidos</div></div>
                </div>
                
                <h2>Últimos Empréstimos</h2>
                <table>
                    <thead><tr><th>Livro</th><th>Data</th><th>Status</th></tr></thead>
                    <tbody>';
            foreach ($ultimos_emprestimos as $e) {
                $status = ucfirst($e['status']);
                $html .= '<tr>
                            <td>'.htmlspecialchars($e['livro_nome']).'</td>
                            <td>'.formatDate($e['data']).'</td>
                            <td>'.$status.'</td>
                        </tr>';
            }
            $html .= '
                    </tbody>
                </table>
                <div class="footer">EEP Venceslau Vieira Batista - '.date('d/m/Y H:i:s').'</div>
            </body>
            </html>';
            
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $dompdf->stream('perfil_'.date('Y-m-d').'.pdf');
            exit();
        } catch(Exception $e) {
            echo "Erro ao gerar PDF: " . $e->getMessage();
            exit();
        }
    }
    
    // Atualizar perfil
    $nome = sanitize($_POST['nome']);
    $telefone = sanitize($_POST['telefone']);
    $senha = $_POST['senha'] ?? '';
    
    if (!empty($senha)) {
        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
        $sql = "UPDATE usuarios SET nome = ?, telefone = ?, senha = ? WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$nome, $telefone, $senha_hash, $user_id]);
    } else {
        $sql = "UPDATE usuarios SET nome = ?, telefone = ? WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$nome, $telefone, $user_id]);
    }
    
    $_SESSION['user_name'] = $nome;
    $user = getUserData($user_id);
    $success = "✅ Perfil atualizado com sucesso!";
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - EEP Venceslau Vieira Batista</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/tema-eep.css" rel="stylesheet">
    <style>
        .sidebar { min-height: 100vh; background: linear-gradient(180deg, #0d1117 0%, #161b22 100%) !important; border-right: 2px solid #1B7A3D; }
        .sidebar .nav-link { color: #8b949e; padding: 12px 20px; border-radius: 10px; margin: 4px 10px; transition: all 0.3s; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,0.05); color: #fff; }
        .sidebar .nav-link.active { background: linear-gradient(135deg, #1B7A3D 0%, #0F5A2A 100%); color: #fff; }
        .sidebar .nav-link i { width: 25px; }
        
        .profile-avatar { width: 120px; height: 120px; border-radius: 50%; border: 4px solid #F5B81B; margin: 0 auto; overflow: hidden; }
        .profile-avatar img { width: 100%; height: 100%; object-fit: cover; }
        
        .dashboard-area { background: #B5B1A7 !important; min-height: 100vh; padding: 20px; border-radius: 20px 0 0 20px; }
        .btn-gradient { background: linear-gradient(135deg, #1B7A3D 0%, #0F5A2A 100%); color: #fff; border: none; border-radius: 10px; padding: 10px 25px; transition: all 0.3s; }
        .btn-gradient:hover { color: #fff; transform: translateY(-2px); box-shadow: 0 5px 20px rgba(27,122,61,0.4); }
        .btn-pdf { background: #dc3545; color: #fff; border: none; border-radius: 10px; padding: 10px 25px; transition: all 0.3s; }
        .btn-pdf:hover { color: #fff; transform: translateY(-2px); box-shadow: 0 5px 20px rgba(220,53,69,0.4); }
        
        .profile-card { border: none; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); padding: 30px; background: #fff; border-top: 4px solid #F5B81B; }
        .stat-mini { background: #f8f9fa; border-radius: 12px; padding: 15px; text-align: center; }
        .stat-mini .number { font-size: 2rem; font-weight: 700; color: #1B7A3D; }
        .stat-mini .label { font-size: 0.85rem; color: #6c757d; }
        
        .info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f0f2f5; }
        .info-label { font-weight: 600; color: #1B7A3D; width: 120px; }
        .info-value { flex: 1; color: #2d3436; }
        
        body.dark-mode .dashboard-area { background: #1a1a1a !important; }
        body.dark-mode .profile-card { background: #2d2d2d; border-color: #3d3d3d; }
        body.dark-mode .info-row { border-bottom-color: #3d3d3d; }
        body.dark-mode .info-value { color: #e0e0e0; }
        body.dark-mode .info-label { color: #58a6ff; }
        body.dark-mode .stat-mini { background: #1a1a1a; }
        body.dark-mode .stat-mini .label { color: #8b949e; }
        body.dark-mode .stat-mini .number { color: #58a6ff; }
        body.dark-mode .form-control { background: #0d1117; border-color: #3d3d3d; color: #e0e0e0; }
        body.dark-mode .form-control:focus { border-color: #1B7A3D; box-shadow: 0 0 0 0.2rem rgba(27,122,61,0.25); }
        body.dark-mode .text-muted { color: #8b949e !important; }
        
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
                    <div class="d-flex justify-content-between align-items-center mb-4 px-3">
                        <div>
                            <h2><i class="fas fa-user text-primary"></i> Meu Perfil</h2>
                            <small class="text-muted">Gerencie suas informações pessoais</small>
                        </div>
                        <div class="d-flex gap-2">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="export_pdf">
                                <button type="submit" class="btn-pdf">
                                    <i class="fas fa-file-pdf"></i> Salvar em PDF
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-4">
                            <div class="profile-card text-center">
                                <div class="profile-avatar">
                                    <img src="/biblioteca/assets/img/brasao-eep.jpg" alt="EEP Venceslau Vieira Batista">
                                </div>
                                <h4 class="mt-3" style="color: #1B7A3D;"><?php echo htmlspecialchars($user['nome']); ?></h4>
                                <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                                <span class="badge bg-<?php echo $user['tipo'] == 'admin' ? 'danger' : 'info'; ?>">
                                    <?php echo ucfirst($user['tipo']); ?>
                                </span>
                                <span class="badge bg-<?php echo $user['status'] == 'ativo' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                                <div class="mt-3">
                                    <small class="text-muted">
                                        <i class="fas fa-calendar-alt"></i> Membro desde: <?php echo formatDate($user['created_at']); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-8">
                            <div class="profile-card">
                                <?php if (isset($success)): ?>
                                    <div class="alert alert-success"><?php echo $success; ?></div>
                                <?php endif; ?>
                                
                                <h5><i class="fas fa-info-circle text-primary"></i> Informações Pessoais</h5>
                                <div class="info-row">
                                    <span class="info-label">Nome:</span>
                                    <span class="info-value"><?php echo htmlspecialchars($user['nome']); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Email:</span>
                                    <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Telefone:</span>
                                    <span class="info-value"><?php echo htmlspecialchars($user['telefone'] ?? 'Não informado'); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Cadastro:</span>
                                    <span class="info-value"><?php echo formatDate($user['created_at']); ?></span>
                                </div>
                                
                                <hr>
                                
                                <h5><i class="fas fa-chart-bar text-success"></i> Minhas Estatísticas</h5>
                                <div class="row g-3 mb-3">
                                    <div class="col-3">
                                        <div class="stat-mini">
                                            <div class="number"><?php echo $total_emprestimos; ?></div>
                                            <div class="label">Total</div>
                                        </div>
                                    </div>
                                    <div class="col-3">
                                        <div class="stat-mini">
                                            <div class="number"><?php echo $emprestimos_ativos; ?></div>
                                            <div class="label">Em andamento</div>
                                        </div>
                                    </div>
                                    <div class="col-3">
                                        <div class="stat-mini">
                                            <div class="number"><?php echo $emprestimos_pendentes; ?></div>
                                            <div class="label">Pendentes</div>
                                        </div>
                                    </div>
                                    <div class="col-3">
                                        <div class="stat-mini">
                                            <div class="number"><?php echo $emprestimos_devolvidos; ?></div>
                                            <div class="label">Devolvidos</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if (count($ultimos_emprestimos) > 0): ?>
                                <h5><i class="fas fa-history text-warning"></i> Últimos Empréstimos</h5>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Livro</th>
                                                <th>Data</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($ultimos_emprestimos as $e): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($e['livro_nome']); ?></td>
                                                <td><?php echo formatDate($e['data']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $e['status'] == 'confirmado' ? 'success' : 
                                                            ($e['status'] == 'pendente' ? 'warning' : 
                                                            ($e['status'] == 'concluido' ? 'info' : 'danger')); 
                                                    ?>">
                                                        <?php echo ucfirst($e['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php endif; ?>
                                
                                <hr>
                                
                                <h5><i class="fas fa-edit text-primary"></i> Editar Perfil</h5>
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Nome Completo</label>
                                        <input type="text" class="form-control" name="nome" 
                                               value="<?php echo htmlspecialchars($user['nome']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Telefone</label>
                                        <input type="text" class="form-control" name="telefone" 
                                               value="<?php echo htmlspecialchars($user['telefone'] ?? ''); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Nova Senha</label>
                                        <input type="password" class="form-control" name="senha" 
                                               placeholder="Deixe em branco para manter a atual">
                                    </div>
                                    <button type="submit" class="btn btn-gradient">
                                        <i class="fas fa-save"></i> Salvar Alterações
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
