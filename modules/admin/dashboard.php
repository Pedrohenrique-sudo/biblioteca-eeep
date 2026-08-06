<?php
require_once '../../includes/config.php';
require_once '../../includes/Database.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../../index.php');
}

$db = Database::getInstance();
$db->getConnection();

// Estatísticas
$stats = [
    'usuarios' => $db->query("SELECT COUNT(*) as total FROM usuarios")->fetch()['total'],
    'livros' => $db->query("SELECT COUNT(*) as total FROM livros")->fetch()['total'],
    'categorias' => $db->query("SELECT COUNT(*) as total FROM categorias")->fetch()['total'],
    'emprestimos' => $db->query("SELECT COUNT(*) as total FROM agendamentos")->fetch()['total'],
    'pendentes' => $db->query("SELECT COUNT(*) as total FROM agendamentos WHERE status = 'pendente'")->fetch()['total'],
    'ativos' => $db->query("SELECT COUNT(*) as total FROM agendamentos WHERE status = 'confirmado'")->fetch()['total'],
    'devolvidos' => $db->query("SELECT COUNT(*) as total FROM agendamentos WHERE status = 'concluido'")->fetch()['total'],
];

// Últimos empréstimos
$sql = "SELECT a.*, l.nome as livro_nome, u.nome as usuario_nome 
        FROM agendamentos a 
        JOIN livros l ON a.recurso_id = l.id 
        JOIN usuarios u ON a.usuario_id = u.id 
        ORDER BY a.created_at DESC LIMIT 10";
$ultimos_emprestimos = $db->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <link href="../../assets/css/tema-eep-global.css" rel="stylesheet">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administração - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dark-theme.css" rel="stylesheet">
    <link href="../../assets/css/tema-eep.css" rel="stylesheet">
    <style>
        .sidebar { min-height: 100vh; background: linear-gradient(180deg, #0d1117 0%, #161b22 100%) !important; }
        .sidebar .nav-link { color: #8b949e; padding: 12px 20px; border-radius: 10px; margin: 4px 10px; transition: all 0.3s; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,0.05); color: #fff; }
        .sidebar .nav-link.active { background: linear-gradient(135deg, #1B7A3D 0%, #0F5A2A 100%); color: #fff; }
        .sidebar .nav-link i { width: 25px; }
        .stat-card { border: none; border-radius: 15px; transition: all 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .profile-avatar { width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #1B7A3D 0%, #0F5A2A 100%); display: flex; align-items: center; justify-content: center; margin: 0 auto; }
        .profile-avatar i { font-size: 40px; color: #fff; }
        .btn-gradient { background: linear-gradient(135deg, #1B7A3D 0%, #0F5A2A 100%); color: #fff; border: none; border-radius: 10px; padding: 10px 25px; transition: all 0.3s; }
        .btn-gradient:hover { color: #fff; transform: translateY(-2px); box-shadow: 0 5px 20px rgba(102,126,234,0.4); }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../../includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <h2><i class="fas fa-cog text-primary"></i> Administração</h2>
                
                <div class="row mt-4">
                    <div class="col-md-3">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <h6>Usuários</h6>
                                <h2><?php echo $stats['usuarios']; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <h6>Livros</h6>
                                <h2><?php echo $stats['livros']; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <h6>Categorias</h6>
                                <h2><?php echo $stats['categorias']; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-warning text-white">
                            <div class="card-body">
                                <h6>Empréstimos</h6>
                                <h2><?php echo $stats['emprestimos']; ?></h2>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-md-4">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <h6>Ativos</h6>
                                <h2><?php echo $stats['ativos']; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card bg-warning text-white">
                            <div class="card-body">
                                <h6>Pendentes</h6>
                                <h2><?php echo $stats['pendentes']; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <h6>Devolvidos</h6>
                                <h2><?php echo $stats['devolvidos']; ?></h2>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header">
                        <h5>Últimos Empréstimos</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Livro</th>
                                    <th>Usuário</th>
                                    <th>Data</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ultimos_emprestimos as $e): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($e['livro_nome']); ?></td>
                                    <td><?php echo htmlspecialchars($e['usuario_nome']); ?></td>
                                    <td><?php echo formatDate($e['data']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $e['status'] == 'confirmado' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($e['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/page-transition.js"></script>
</body>
</html>
