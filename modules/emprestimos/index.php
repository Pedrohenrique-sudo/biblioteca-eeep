<?php
require_once '../../includes/config.php';
require_once '../../includes/Database.php';
require_once '../../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../../modules/auth/login.php');
}

$db = Database::getInstance();
$user_id = $_SESSION['user_id'];
$is_admin = isAdmin();

// Buscar empréstimos com mais informações
$sql = "SELECT e.*, 
        l.nome as livro_nome, 
        l.autor, 
        l.editora,
        u.nome as usuario_nome, 
        u.email as usuario_email,
        DATE_FORMAT(e.data, '%d/%m/%Y') as data_formatada,
        DATE_FORMAT(e.data_devolucao, '%d/%m/%Y') as data_devolucao_formatada,
        DATEDIFF(e.data_devolucao, CURDATE()) as dias_restantes
        FROM agendamentos e 
        JOIN livros l ON e.recurso_id = l.id 
        JOIN usuarios u ON e.usuario_id = u.id 
        WHERE 1=1";

if (!$is_admin) {
    $sql .= " AND e.usuario_id = $user_id";
}

$sql .= " ORDER BY e.created_at DESC";
$stmt = $db->query($sql);
$emprestimos = $stmt->fetchAll();

// Estatísticas
$stats_sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'confirmado' THEN 1 ELSE 0 END) as ativos,
                SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as pendentes,
                SUM(CASE WHEN status = 'concluido' THEN 1 ELSE 0 END) as devolvidos,
                SUM(CASE WHEN status = 'cancelado' THEN 1 ELSE 0 END) as cancelados
              FROM agendamentos";
if (!$is_admin) {
    $stats_sql .= " WHERE usuario_id = $user_id";
}
$stats = $db->query($stats_sql)->fetch();

// Buscar usuários para o filtro (apenas admin)
$usuarios = [];
if ($is_admin) {
    $usuarios = $db->query("SELECT id, nome FROM usuarios ORDER BY nome")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Empréstimos - EEP Venceslau Vieira Batista</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/tema-eep.css" rel="stylesheet">
    <link href="../../assets/css/transitions.css" rel="stylesheet">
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
        
        .badge-status { padding: 5px 12px; border-radius: 20px; font-weight: 500; font-size: 0.75rem; }
        .badge-ativo { background: #1B7A3D; color: #fff; }
        .badge-pendente { background: #f39c12; color: #fff; }
        .badge-devolvido { background: #3498db; color: #fff; }
        .badge-cancelado { background: #e74c3c; color: #fff; }
        .badge-atrasado { background: #e74c3c; color: #fff; animation: blink 1s infinite; }
        
        @keyframes blink {
            50% { opacity: 0.5; }
        }
        
        .info-label { font-weight: 600; color: #1B7A3D; font-size: 0.85rem; }
        .info-value { color: #2d3436; font-size: 0.9rem; }
        
        .detalhe-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            margin-top: 5px;
            border-left: 4px solid #1B7A3D;
        }
        .detalhe-card .info-row {
            display: flex;
            padding: 4px 0;
            border-bottom: 1px solid #e9ecef;
        }
        .detalhe-card .info-row:last-child {
            border-bottom: none;
        }
        .detalhe-card .info-label {
            width: 150px;
            font-weight: 600;
            color: #1B7A3D;
        }
        .detalhe-card .info-value {
            flex: 1;
            color: #2d3436;
        }
        
        body.dark-mode .dashboard-area { background: #1a1a1a !important; }
        body.dark-mode .content-card { background: #2d2d2d; border: 1px solid #3d3d3d; }
        body.dark-mode .content-card .card-header { border-bottom-color: #3d3d3d; color: #e0e0e0; }
        body.dark-mode .table { color: #e0e0e0; }
        body.dark-mode .table td, body.dark-mode .table th { border-bottom-color: #3d3d3d; }
        body.dark-mode .detalhe-card { background: #1a1a1a; border-left-color: #58a6ff; }
        body.dark-mode .detalhe-card .info-row { border-bottom-color: #3d3d3d; }
        body.dark-mode .detalhe-card .info-label { color: #58a6ff; }
        body.dark-mode .detalhe-card .info-value { color: #e0e0e0; }
        body.dark-mode .stat-card { border: 1px solid #3d3d3d; }
        body.dark-mode .text-muted { color: #8b949e !important; }
        
        .page-content { animation: fadeInPage 0.5s ease forwards; }
        @keyframes fadeInPage {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .emprestimo-detalhe { cursor: pointer; transition: all 0.3s; }
        .emprestimo-detalhe:hover { background: rgba(27,122,61,0.05); }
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
                            <h2><i class="fas fa-hand-holding text-primary"></i> Empréstimos</h2>
                            <small class="text-muted">Gerencie os empréstimos de livros</small>
                        </div>
                        <a href="create.php" class="btn btn-gradient">
                            <i class="fas fa-plus"></i> Novo Empréstimo
                        </a>
                    </div>

                    <!-- Cards de Estatísticas -->
                    <div class="row g-4 mb-4 px-3">
                        <div class="col-md-2">
                            <div class="card text-white bg-primary">
                                <div class="card-body">
                                    <h6>Total</h6>
                                    <h3><?php echo $stats['total']; ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card text-white bg-success">
                                <div class="card-body">
                                    <h6>Ativos</h6>
                                    <h3><?php echo $stats['ativos']; ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card text-white bg-warning">
                                <div class="card-body">
                                    <h6>Pendentes</h6>
                                    <h3><?php echo $stats['pendentes']; ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card text-white bg-info">
                                <div class="card-body">
                                    <h6>Devolvidos</h6>
                                    <h3><?php echo $stats['devolvidos']; ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card text-white bg-danger">
                                <div class="card-body">
                                    <h6>Cancelados</h6>
                                    <h3><?php echo $stats['cancelados']; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Lista de Empréstimos -->
                    <div class="content-card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Livro / Usuário</th>
                                            <th>Datas</th>
                                            <th>Status</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($emprestimos) > 0): ?>
                                            <?php foreach ($emprestimos as $e): ?>
                                            <tr class="emprestimo-detalhe" onclick="toggleDetalhe(<?php echo $e['id']; ?>)">
                                                <td><?php echo $e['id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($e['livro_nome']); ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($e['usuario_nome']); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <small>
                                                        <strong>Empréstimo:</strong> <?php echo $e['data_formatada']; ?><br>
                                                        <strong>Devolução:</strong> <?php echo $e['data_devolucao_formatada']; ?>
                                                        <?php if ($e['status'] == 'confirmado'): ?>
                                                            <?php if ($e['dias_restantes'] < 0): ?>
                                                                <span class="badge badge-atrasado">ATRASADO!</span>
                                                            <?php elseif ($e['dias_restantes'] <= 3): ?>
                                                                <span class="badge badge-warning"><?php echo $e['dias_restantes']; ?> dias</span>
                                                            <?php else: ?>
                                                                <span class="badge badge-success"><?php echo $e['dias_restantes']; ?> dias</span>
                                                            <?php endif; ?>
                                                        <?php endif; ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <span class="badge badge-status 
                                                        <?php echo $e['status'] == 'confirmado' ? 'badge-ativo' : 
                                                            ($e['status'] == 'pendente' ? 'badge-pendente' : 
                                                            ($e['status'] == 'concluido' ? 'badge-devolvido' : 'badge-cancelado')); ?>">
                                                        <?php echo ucfirst($e['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($e['status'] == 'pendente'): ?>
                                                        <?php if ($is_admin): ?>
                                                        <a href="confirm.php?id=<?php echo $e['id']; ?>" class="btn btn-sm btn-success">
                                                            <i class="fas fa-check"></i>
                                                        </a>
                                                        <?php endif; ?>
                                                        <a href="cancel.php?id=<?php echo $e['id']; ?>" class="btn btn-sm btn-danger">
                                                            <i class="fas fa-times"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if ($is_admin && $e['status'] == 'confirmado'): ?>
                                                    <a href="devolver.php?id=<?php echo $e['id']; ?>" class="btn btn-sm btn-info">
                                                        <i class="fas fa-undo"></i>
                                                    </a>
                                                    <?php endif; ?>
                                                    <button class="btn btn-sm btn-outline-primary" onclick="toggleDetalhe(<?php echo $e['id']; ?>)">
                                                        <i class="fas fa-info-circle"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <tr id="detalhe-<?php echo $e['id']; ?>" style="display: none;">
                                                <td colspan="5">
                                                    <div class="detalhe-card">
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <h6 class="text-primary"><i class="fas fa-book"></i> Detalhes do Livro</h6>
                                                                <div class="info-row">
                                                                    <span class="info-label">Título:</span>
                                                                    <span class="info-value"><?php echo htmlspecialchars($e['livro_nome']); ?></span>
                                                                </div>
                                                                <div class="info-row">
                                                                    <span class="info-label">Autor:</span>
                                                                    <span class="info-value"><?php echo htmlspecialchars($e['autor']); ?></span>
                                                                </div>
                                                                <div class="info-row">
                                                                    <span class="info-label">Editora:</span>
                                                                    <span class="info-value"><?php echo htmlspecialchars($e['editora'] ?? 'N/A'); ?></span>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <h6 class="text-success"><i class="fas fa-user"></i> Detalhes do Usuário</h6>
                                                                <div class="info-row">
                                                                    <span class="info-label">Nome:</span>
                                                                    <span class="info-value"><?php echo htmlspecialchars($e['usuario_nome']); ?></span>
                                                                </div>
                                                                <div class="info-row">
                                                                    <span class="info-label">Email:</span>
                                                                    <span class="info-value"><?php echo htmlspecialchars($e['usuario_email']); ?></span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <hr>
                                                        <div class="row">
                                                            <div class="col-12">
                                                                <h6 class="text-info"><i class="fas fa-calendar-alt"></i> Detalhes do Empréstimo</h6>
                                                                <div class="info-row">
                                                                    <span class="info-label">Data do Empréstimo:</span>
                                                                    <span class="info-value"><?php echo $e['data_formatada']; ?></span>
                                                                </div>
                                                                <div class="info-row">
                                                                    <span class="info-label">Data de Devolução:</span>
                                                                    <span class="info-value"><?php echo $e['data_devolucao_formatada']; ?></span>
                                                                </div>
                                                                <?php if ($e['observacao']): ?>
                                                                <div class="info-row">
                                                                    <span class="info-label">Observação:</span>
                                                                    <span class="info-value"><?php echo htmlspecialchars($e['observacao']); ?></span>
                                                                </div>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-4">
                                                    <i class="fas fa-hand-holding fa-2x text-muted d-block mb-2"></i>
                                                    <p class="text-muted">Nenhum empréstimo encontrado</p>
                                                    <a href="create.php" class="btn btn-gradient btn-sm">
                                                        <i class="fas fa-plus"></i> Fazer primeiro empréstimo
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleDetalhe(id) {
            var detalhe = document.getElementById('detalhe-' + id);
            if (detalhe.style.display === 'none') {
                detalhe.style.display = 'table-row';
            } else {
                detalhe.style.display = 'none';
            }
        }
    </script>
</body>
</html>
