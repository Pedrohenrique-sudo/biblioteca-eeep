<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/config.php';
require_once 'includes/Database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (!isLoggedIn()) {
    header('Location: http://localhost/biblioteca/modules/auth/login.php');
    exit();
}

$db = Database::getInstance();
$user_name = $_SESSION['user_name'];
$is_admin = isAdmin();

// ===== ESTATÍSTICAS PRINCIPAIS =====
$stmt = $db->query("SELECT COUNT(*) as total FROM usuarios");
$total_usuarios = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM livros");
$total_livros = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM categorias");
$total_categorias = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM agendamentos");
$total_emprestimos = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM agendamentos WHERE status = 'confirmado'");
$emprestimos_ativos = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM agendamentos WHERE status = 'pendente'");
$emprestimos_pendentes = $stmt->fetch()['total'];

// ===== ÚLTIMOS LIVROS ADICIONADOS =====
$stmt = $db->query("SELECT * FROM livros ORDER BY id DESC LIMIT 5");
$ultimos_livros = $stmt->fetchAll();

// ===== ÚLTIMOS EMPRÉSTIMOS =====
$stmt = $db->query("SELECT a.*, l.nome as livro_nome, u.nome as usuario_nome 
                    FROM agendamentos a 
                    JOIN livros l ON a.recurso_id = l.id 
                    JOIN usuarios u ON a.usuario_id = u.id 
                    ORDER BY a.created_at DESC LIMIT 5");
$ultimos_emprestimos = $stmt->fetchAll();

// ===== LIVROS POR CATEGORIA =====
$stmt = $db->query("SELECT c.nome, COUNT(l.id) as total 
                    FROM categorias c 
                    LEFT JOIN livros l ON c.id = l.categoria_id 
                    GROUP BY c.id 
                    ORDER BY total DESC LIMIT 5");
$livros_categoria = $stmt->fetchAll();

// ===== MÊS ATUAL =====
$stmt = $db->query("SELECT COUNT(*) as total FROM agendamentos WHERE MONTH(data) = MONTH(CURDATE()) AND YEAR(data) = YEAR(CURDATE())");
$emprestimos_mes = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - EEP Venceslau Vieira Batista</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="assets/css/tema-eep.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            background: #1B7A3D !important;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }
        
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #0d1117 0%, #161b22 100%) !important;
            border-right: 2px solid #1B7A3D;
        }
        .sidebar .nav-link {
            color: #8b949e;
            padding: 12px 20px;
            border-radius: 10px;
            margin: 4px 10px;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.05);
            color: #fff;
        }
        .sidebar .nav-link.active {
            background: linear-gradient(135deg, #1B7A3D 0%, #0F5A2A 100%);
            color: #fff;
        }
        .sidebar .nav-link.i { width: 25px; }
        
        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 3px solid #1B7A3D;
            margin: 0 auto;
            overflow: hidden;
        }
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .dashboard-area {
            background: #B5B1A7 !important;
            border-radius: 20px 0 0 20px;
            min-height: 100vh;
            padding: 20px;
            margin: 0;
        }
        
        .stat-card {
            border: none;
            border-radius: 20px;
            padding: 25px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        .stat-card .icon {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 3rem;
            opacity: 0.15;
        }
        .stat-card .number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .stat-card .label {
            font-size: 0.85rem;
            opacity: 0.85;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .stat-card .trend {
            font-size: 0.75rem;
            margin-top: 5px;
            display: inline-block;
            padding: 2px 10px;
            border-radius: 20px;
            background: rgba(255,255,255,0.2);
        }
        
        .stat-card.bg-primary { background: linear-gradient(135deg, #1B7A3D 0%, #0F5A2A 100%) !important; }
        .stat-card.bg-success { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%) !important; }
        .stat-card.bg-warning { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%) !important; }
        .stat-card.bg-info { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%) !important; }
        .stat-card.bg-danger { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%) !important; }
        .stat-card.bg-dark { background: linear-gradient(135deg, #2d3436 0%, #1a1a2e 100%) !important; }
        
        .content-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.06);
            transition: all 0.3s ease;
            background: #fff;
        }
        .content-card:hover { box-shadow: 0 5px 25px rgba(0,0,0,0.1); }
        .content-card .card-header {
            background: transparent;
            border-bottom: 2px solid #f0f2f5;
            padding: 18px 24px;
            font-weight: 600;
        }
        .content-card .card-body { padding: 20px 24px; }
        
        .welcome-text {
            color: #1B7A3D !important;
            font-weight: 700;
        }
        
        .badge-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.75rem;
        }
        
        .hover-lift { transition: all 0.3s ease; }
        .hover-lift:hover { transform: translateY(-3px); }
        
        .border-bottom {
            border-bottom-color: rgba(27, 122, 61, 0.15) !important;
        }
        
        body.dark-mode {
            background: #0a0e17 !important;
        }
        body.dark-mode .dashboard-area {
            background: #0a0e17 !important;
        }
        body.dark-mode .content-card {
            background: #161b22;
            border: 1px solid #30363d;
        }
        body.dark-mode .content-card .card-header {
            border-bottom-color: #30363d;
            color: #e0e0e0;
        }
        body.dark-mode .stat-card {
            border: 1px solid #30363d;
        }
        body.dark-mode .welcome-text {
            color: #e0e0e0 !important;
        }
        body.dark-mode .text-muted {
            color: #8b949e !important;
        }
        body.dark-mode .table {
            color: #e0e0e0;
        }
        body.dark-mode .table td, body.dark-mode .table th {
            border-bottom-color: #30363d;
        }
        body.dark-mode .list-group-item {
            background: transparent !important;
            border-color: #30363d !important;
            color: #e0e0e0;
        }
        
        .page-content {
            animation: fadeInPage 0.5s ease forwards;
        }
        @keyframes fadeInPage {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @media (max-width: 768px) {
            .stat-card .number { font-size: 2rem; }
            .stat-card .icon { font-size: 2rem; }
            .dashboard-area { border-radius: 0 !important; }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            
            <div class="col-md-9 ms-sm-auto col-lg-10 px-0">
                <div class="dashboard-area page-content">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom px-4 pt-2">
                        <div>
                            <h1 class="h2 welcome-text">📊 Dashboard</h1>
                            <small class="text-muted">
                                <i class="fas fa-calendar-alt"></i> 
                                <?php echo date('d/m/Y H:i'); ?> | 
                                <i class="fas fa-user"></i> <?php echo $user_name; ?>
                            </small>
                        </div>
                        <div>
                            <span class="badge bg-success p-2 text-white">
                                <i class="fas fa-circle text-white me-1" style="font-size: 8px;"></i> Online
                            </span>
                            <button class="btn btn-sm btn-outline-secondary ms-2" onclick="location.reload()">
                                <i class="fas fa-sync"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Cards de Estatísticas -->
                    <div class="row g-4 mb-4 px-4">
                        <div class="col-xl-3 col-lg-6 col-md-6">
                            <div class="stat-card bg-primary text-white hover-lift">
                                <i class="fas fa-users icon"></i>
                                <div class="number"><?php echo $total_usuarios; ?></div>
                                <div class="label">Total de Usuários</div>
                                <span class="trend"><i class="fas fa-arrow-up"></i> Ativos</span>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-lg-6 col-md-6">
                            <div class="stat-card bg-success text-white hover-lift">
                                <i class="fas fa-book icon"></i>
                                <div class="number"><?php echo $total_livros; ?></div>
                                <div class="label">Total de Livros</div>
                                <span class="trend"><i class="fas fa-arrow-up"></i> Acervo</span>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-lg-6 col-md-6">
                            <div class="stat-card bg-warning text-white hover-lift">
                                <i class="fas fa-tags icon"></i>
                                <div class="number"><?php echo $total_categorias; ?></div>
                                <div class="label">Total de Categorias</div>
                                <span class="trend"><i class="fas fa-arrow-up"></i> Organização</span>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-lg-6 col-md-6">
                            <div class="stat-card bg-info text-white hover-lift">
                                <i class="fas fa-hand-holding icon"></i>
                                <div class="number"><?php echo $total_emprestimos; ?></div>
                                <div class="label">Total de Empréstimos</div>
                                <span class="trend"><i class="fas fa-arrow-up"></i> <?php echo $emprestimos_mes; ?> este mês</span>
                            </div>
                        </div>
                    </div>

                    <!-- Cards Secundários -->
                    <div class="row g-4 mb-4 px-4">
                        <div class="col-xl-3 col-lg-6 col-md-6">
                            <div class="stat-card bg-success text-white hover-lift">
                                <i class="fas fa-check-circle icon"></i>
                                <div class="number"><?php echo $emprestimos_ativos; ?></div>
                                <div class="label">Empréstimos Ativos</div>
                                <span class="trend"><i class="fas fa-book-open"></i> Em andamento</span>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-lg-6 col-md-6">
                            <div class="stat-card bg-danger text-white hover-lift">
                                <i class="fas fa-clock icon"></i>
                                <div class="number"><?php echo $emprestimos_pendentes; ?></div>
                                <div class="label">Empréstimos Pendentes</div>
                                <span class="trend"><i class="fas fa-hourglass"></i> Aguardando</span>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-lg-6 col-md-6">
                            <div class="stat-card bg-dark text-white hover-lift">
                                <i class="fas fa-calendar-alt icon"></i>
                                <div class="number"><?php echo date('d'); ?></div>
                                <div class="label">Dia de Hoje</div>
                                <span class="trend"><?php echo date('F, Y'); ?></span>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-lg-6 col-md-6">
                            <div class="stat-card bg-primary text-white hover-lift">
                                <i class="fas fa-percent icon"></i>
                                <div class="number"><?php echo $total_emprestimos > 0 ? round(($emprestimos_ativos / $total_emprestimos) * 100) : 0; ?>%</div>
                                <div class="label">Taxa de Atividade</div>
                                <span class="trend"><i class="fas fa-chart-line"></i> Empréstimos ativos</span>
                            </div>
                        </div>
                    </div>

                    <!-- Últimos Livros e Empréstimos -->
                    <div class="row g-4 px-4">
                        <!-- Últimos Livros -->
                        <div class="col-lg-6">
                            <div class="content-card">
                                <div class="card-header">
                                    <i class="fas fa-book text-primary me-2"></i> Últimos Livros Adicionados
                                </div>
                                <div class="card-body">
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($ultimos_livros as $livro): ?>
                                        <div class="list-group-item d-flex justify-content-between align-items-center" style="background: transparent; border-color: #f0f2f5;">
                                            <div>
                                                <strong><?php echo htmlspecialchars($livro['nome']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($livro['autor'] ?? 'Autor desconhecido'); ?></small>
                                            </div>
                                            <span class="badge bg-primary"><?php echo htmlspecialchars($livro['status']); ?></span>
                                        </div>
                                        <?php endforeach; ?>
                                        <?php if (count($ultimos_livros) == 0): ?>
                                        <div class="text-center py-3 text-muted">
                                            <i class="fas fa-book fa-2x d-block mb-2"></i>
                                            Nenhum livro cadastrado
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Últimos Empréstimos -->
                        <div class="col-lg-6">
                            <div class="content-card">
                                <div class="card-header">
                                    <i class="fas fa-hand-holding text-success me-2"></i> Últimos Empréstimos
                                </div>
                                <div class="card-body">
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($ultimos_emprestimos as $e): ?>
                                        <div class="list-group-item d-flex justify-content-between align-items-center" style="background: transparent; border-color: #f0f2f5;">
                                            <div>
                                                <strong><?php echo htmlspecialchars($e['livro_nome']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($e['usuario_nome']); ?></small>
                                            </div>
                                            <span class="badge-status bg-<?php 
                                                echo $e['status'] == 'confirmado' ? 'success' : 
                                                    ($e['status'] == 'pendente' ? 'warning' : 'danger'); 
                                            ?> text-white">
                                                <?php echo ucfirst($e['status']); ?>
                                            </span>
                                        </div>
                                        <?php endforeach; ?>
                                        <?php if (count($ultimos_emprestimos) == 0): ?>
                                        <div class="text-center py-3 text-muted">
                                            <i class="fas fa-hand-holding fa-2x d-block mb-2"></i>
                                            Nenhum empréstimo registrado
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Livros por Categoria -->
                    <div class="row g-4 mt-4 px-4">
                        <div class="col-12">
                            <div class="content-card">
                                <div class="card-header">
                                    <i class="fas fa-chart-bar text-primary me-2"></i> Livros por Categoria
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <?php foreach ($livros_categoria as $categoria): ?>
                                        <div class="col-md-2 col-6">
                                            <div class="text-center p-3 rounded-3" style="background: #f8f9fa;">
                                                <div class="fw-bold fs-4"><?php echo $categoria['total']; ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($categoria['nome']); ?></small>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="text-center mt-4 pt-3 border-top px-4">
                        <small class="text-muted">
                            <i class="fas fa-code"></i> EEP Venceslau Vieira Batista | 
                            <i class="fas fa-database"></i> <?php echo $total_livros; ?> livros | 
                            <i class="fas fa-users"></i> <?php echo $total_usuarios; ?> usuários
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
