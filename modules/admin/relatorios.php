<?php
require_once '../../includes/config.php';
require_once '../../includes/Database.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../../index.php');
}

$db = Database::getInstance();
$periodo = isset($_GET['periodo']) ? sanitize($_GET['periodo']) : '30';

$data_inicio = date('Y-m-d', strtotime("-$periodo days"));
$data_fim = date('Y-m-d');

// Totais do período
$sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'confirmado' THEN 1 ELSE 0 END) as confirmados,
            SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as pendentes,
            SUM(CASE WHEN status = 'cancelado' THEN 1 ELSE 0 END) as cancelados
        FROM agendamentos 
        WHERE data BETWEEN ? AND ?";
$stmt = $db->prepare($sql);
$stmt->execute([$data_inicio, $data_fim]);
$totais = $stmt->fetch();

// Agendamentos por dia
$sql = "SELECT DATE(data) as data, COUNT(*) as total 
        FROM agendamentos 
        WHERE data BETWEEN ? AND ? 
        GROUP BY DATE(data) 
        ORDER BY data";
$stmt = $db->prepare($sql);
$stmt->execute([$data_inicio, $data_fim]);
$agendamentos_dia = $stmt->fetchAll();

// Recursos mais usados
$sql = "SELECT r.nome, COUNT(a.id) as total 
        FROM recursos r 
        LEFT JOIN agendamentos a ON r.id = a.recurso_id 
            AND a.data BETWEEN ? AND ?
        GROUP BY r.id 
        ORDER BY total DESC";
$stmt = $db->prepare($sql);
$stmt->execute([$data_inicio, $data_fim]);
$recursos_uso = $stmt->fetchAll();

// Usuários mais ativos
$sql = "SELECT u.nome, u.email, COUNT(a.id) as total 
        FROM usuarios u 
        LEFT JOIN agendamentos a ON u.id = a.usuario_id 
            AND a.data BETWEEN ? AND ?
        GROUP BY u.id 
        ORDER BY total DESC LIMIT 10";
$stmt = $db->prepare($sql);
$stmt->execute([$data_inicio, $data_fim]);
$usuarios_ativos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <link href="../../assets/css/tema-eep-global.css" rel="stylesheet">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar { min-height: 100vh; background: linear-gradient(180deg, #2d3436 0%, #1a1a2e 100%); }
        .sidebar .nav-link { color: #dfe6e9; padding: 12px 20px; border-radius: 10px; margin: 4px 10px; transition: all 0.3s; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,0.1); color: #fff; transform: translateX(5px); }
        .sidebar .nav-link.active { background: linear-gradient(135deg, #1B7A3D 0%, #0F5A2A 100%); color: #fff; }
        .sidebar .nav-link i { width: 25px; }
        .stat-card { border: none; border-radius: 15px; transition: all 0.3s; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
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
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
                    <div>
                        <h1 class="h2"><i class="fas fa-chart-bar text-primary"></i> Relatórios</h1>
                        <small class="text-muted">Análise de dados do sistema</small>
                    </div>
                    <div>
                        <button onclick="window.print()" class="btn btn-secondary me-2">
                            <i class="fas fa-print"></i> Imprimir
                        </button>
                        <a href="?export=pdf" class="btn btn-danger me-2">
                            <i class="fas fa-file-pdf"></i> PDF
                        </a>
                        <a href="?export=excel" class="btn btn-success">
                            <i class="fas fa-file-excel"></i> Excel
                        </a>
                    </div>
                </div>

                <!-- Filtros -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Período</label>
                                <select class="form-control" name="periodo" onchange="this.form.submit()">
                                    <option value="7" <?php echo $periodo == '7' ? 'selected' : ''; ?>>Última semana</option>
                                    <option value="30" <?php echo $periodo == '30' ? 'selected' : ''; ?>>Último mês</option>
                                    <option value="90" <?php echo $periodo == '90' ? 'selected' : ''; ?>>Últimos 3 meses</option>
                                    <option value="180" <?php echo $periodo == '180' ? 'selected' : ''; ?>>Últimos 6 meses</option>
                                    <option value="365" <?php echo $periodo == '365' ? 'selected' : ''; ?>>Último ano</option>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <span class="text-muted">
                                    Período: <?php echo formatDate($data_inicio); ?> até <?php echo formatDate($data_fim); ?>
                                </span>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Cards de Totais -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <h6>Total Agendamentos</h6>
                                <h2><?php echo $totais['total']; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <h6>Confirmados</h6>
                                <h2><?php echo $totais['confirmados']; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-warning text-white">
                            <div class="card-body">
                                <h6>Pendentes</h6>
                                <h2><?php echo $totais['pendentes']; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-danger text-white">
                            <div class="card-body">
                                <h6>Cancelados</h6>
                                <h2><?php echo $totais['cancelados']; ?></h2>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabelas -->
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-cubes"></i> Recursos Mais Utilizados</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Recurso</th>
                                                <th>Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recursos_uso as $r): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($r['nome']); ?></td>
                                                <td><span class="badge bg-primary"><?php echo $r['total']; ?></span></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-users"></i> Usuários Mais Ativos</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Usuário</th>
                                                <th>Email</th>
                                                <th>Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($usuarios_ativos as $u): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($u['nome']); ?></td>
                                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                                <td><span class="badge bg-success"><?php echo $u['total']; ?></span></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Agendamentos por Dia -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-calendar-day"></i> Agendamentos por Dia</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Data</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($agendamentos_dia as $d): ?>
                                    <tr>
                                        <td><?php echo formatDate($d['data']); ?></td>
                                        <td><span class="badge bg-info"><?php echo $d['total']; ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/page-transition.js"></script>
</body>
</html>
