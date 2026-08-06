<?php
require_once '../../includes/config.php';
require_once '../../includes/Database.php';
require_once '../../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../../modules/auth/login.php');
}

$db = Database::getInstance();

// Pegar filtros da URL
$categoria_filtro = isset($_GET['categoria']) ? (int)$_GET['categoria'] : 0;
$busca = isset($_GET['busca']) ? sanitize($_GET['busca']) : '';

// Buscar categorias para o filtro
$categorias = $db->query("SELECT * FROM categorias ORDER BY nome")->fetchAll();

// Montar query com filtros
$sql = "SELECT l.*, c.nome as categoria_nome 
        FROM livros l 
        LEFT JOIN categorias c ON l.categoria_id = c.id 
        WHERE 1=1";
$params = [];

if ($categoria_filtro > 0) {
    $sql .= " AND l.categoria_id = ?";
    $params[] = $categoria_filtro;
}

if (!empty($busca)) {
    $sql .= " AND (l.nome LIKE ? OR l.autor LIKE ? OR l.editora LIKE ?)";
    $search = "%{$busca}%";
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}

$sql .= " ORDER BY l.nome";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$livros = $stmt->fetchAll();

// Estatísticas
$total_livros = $db->query("SELECT COUNT(*) as total FROM livros")->fetch()['total'];
$total_disponiveis = $db->query("SELECT COUNT(*) as total FROM livros WHERE quantidade > 0 AND status = 'disponivel'")->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Livros - EEP Venceslau Vieira Batista</title>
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
        
        .card-livro { 
            border: none; 
            border-radius: 16px; 
            overflow: hidden; 
            box-shadow: 0 2px 15px rgba(0,0,0,0.08); 
            transition: all 0.3s; 
            background: #fff; 
            height: 100%;
        }
        .card-livro:hover { 
            transform: translateY(-5px); 
            box-shadow: 0 5px 25px rgba(0,0,0,0.15); 
        }
        .card-livro .capa-livro {
            height: 250px;
            object-fit: cover;
            width: 100%;
        }
        .card-livro .card-body { padding: 15px; }
        .card-livro .card-title { font-size: 1rem; font-weight: 700; }
        .card-livro .card-text { font-size: 0.85rem; color: #6c757d; }
        
        .badge-categoria { 
            padding: 4px 12px; 
            border-radius: 20px; 
            font-size: 11px; 
            background: #1B7A3D; 
            color: #fff; 
        }
        
        .content-card { border: none; border-radius: 16px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); background: #fff; }
        .content-card .card-header { background: transparent; border-bottom: 2px solid #f0f2f5; padding: 18px 24px; font-weight: 600; }
        .content-card .card-body { padding: 20px 24px; }
        
        .stat-mini { text-align: center; padding: 15px; border-radius: 12px; background: #f8f9fa; }
        .stat-mini .number { font-size: 1.8rem; font-weight: 700; color: #1B7A3D; }
        .stat-mini .label { font-size: 0.8rem; color: #6c757d; }
        
        body.dark-mode .dashboard-area { background: #1a1a1a !important; }
        body.dark-mode .content-card { background: #2d2d2d; border: 1px solid #3d3d3d; }
        body.dark-mode .content-card .card-header { border-bottom-color: #3d3d3d; color: #e0e0e0; }
        body.dark-mode .card-livro { background: #2d2d2d; border: 1px solid #3d3d3d; }
        body.dark-mode .card-livro .card-text { color: #8b949e !important; }
        body.dark-mode .stat-mini { background: #1a1a1a; }
        body.dark-mode .stat-mini .label { color: #8b949e; }
        body.dark-mode .stat-mini .number { color: #58a6ff; }
        body.dark-mode .text-muted { color: #8b949e !important; }
        body.dark-mode .form-control { background: #0d1117; border-color: #3d3d3d; color: #e0e0e0; }
        body.dark-mode .form-control:focus { border-color: #1B7A3D; box-shadow: 0 0 0 0.2rem rgba(27,122,61,0.25); }
        
        .page-content { animation: fadeInPage 0.5s ease forwards; }
        @keyframes fadeInPage {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .sem-capa {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 250px;
            background: #f8f9fa;
            color: #adb5bd;
            font-size: 3rem;
        }
        body.dark-mode .sem-capa {
            background: #1a1a1a;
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
                            <h2><i class="fas fa-book text-primary"></i> Livros</h2>
                            <small class="text-muted">Acervo da Biblioteca EEP</small>
                        </div>
                        <?php if (isAdmin()): ?>
                        <a href="create.php" class="btn btn-gradient">
                            <i class="fas fa-plus"></i> Adicionar Livro
                        </a>
                        <?php endif; ?>
                    </div>

                    <!-- Estatísticas rápidas -->
                    <div class="row g-3 mb-4 px-3">
                        <div class="col-4 col-md-3">
                            <div class="stat-mini">
                                <div class="number"><?php echo $total_livros; ?></div>
                                <div class="label">Total</div>
                            </div>
                        </div>
                        <div class="col-4 col-md-3">
                            <div class="stat-mini">
                                <div class="number"><?php echo $total_disponiveis; ?></div>
                                <div class="label">Disponíveis</div>
                            </div>
                        </div>
                        <div class="col-4 col-md-3">
                            <div class="stat-mini">
                                <div class="number"><?php echo count($categorias); ?></div>
                                <div class="label">Categorias</div>
                            </div>
                        </div>
                    </div>

                    <!-- Filtros -->
                    <div class="content-card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-4">
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                                        <input type="text" class="form-control" name="busca" 
                                               placeholder="Buscar por nome, autor..." 
                                               value="<?php echo htmlspecialchars($busca); ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <select class="form-control" name="categoria">
                                        <option value="0">Todas as categorias</option>
                                        <?php foreach ($categorias as $c): ?>
                                        <option value="<?php echo $c['id']; ?>" <?php echo $categoria_filtro == $c['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($c['nome']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 d-flex gap-2">
                                    <button type="submit" class="btn btn-gradient w-100">
                                        <i class="fas fa-filter"></i> Filtrar
                                    </button>
                                    <a href="index.php" class="btn btn-outline-secondary w-50">
                                        <i class="fas fa-undo"></i>
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Lista de Livros com Capas -->
                    <div class="row">
                        <?php if (count($livros) > 0): ?>
                            <?php foreach ($livros as $livro): ?>
                            <div class="col-md-3 col-sm-6 mb-4">
                                <div class="card card-livro h-100">
                                    <?php if (!empty($livro['foto']) && file_exists(UPLOAD_DIR . $livro['foto'])): ?>
                                        <img src="../../assets/uploads/livros/<?php echo $livro['foto']; ?>" 
                                             class="capa-livro" 
                                             alt="Capa do livro <?php echo htmlspecialchars($livro['nome']); ?>">
                                    <?php else: ?>
                                        <div class="sem-capa">
                                            <i class="fas fa-book"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="card-body d-flex flex-column">
                                        <h5 class="card-title"><?php echo htmlspecialchars($livro['nome']); ?></h5>
                                        <p class="card-text">
                                            <strong>Autor:</strong> <?php echo htmlspecialchars($livro['autor'] ?? 'N/A'); ?>
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center mt-2">
                                            <span class="badge-categoria">
                                                <?php echo htmlspecialchars($livro['categoria_nome'] ?? 'Sem categoria'); ?>
                                            </span>
                                            <span class="badge bg-<?php echo $livro['quantidade'] > 0 && $livro['status'] == 'disponivel' ? 'success' : 'danger'; ?>">
               <div class="mt-2 d-flex gap-1">
                                                <?php if (isAdmin()): ?>
                                                <a href="edit.php?id=<?php echo $livro['id']; ?>" class="btn btn-sm btn-warning w-100">
                                                    <i class="fas fa-edit"></i> Editar
                                                </a>
                                                <a href="delete.php?id=<?php echo $livro['id']; ?>" class="btn btn-sm btn-danger w-100" onclick="return confirm('Tem certeza que deseja excluir este livro?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                <?php endif; ?>
                                            </div>
                                                <?php echo $livro['quantidade'] > 0 && $livro['status'] == 'disponivel' ? 'Disponível' : 'Indisponível'; ?>
                                            </span>
                                        </div>
                                        <div class="mt-2">
                                            <small class="text-muted">
                                                <i class="fas fa-copy"></i> <?php echo $livro['quantidade'] ?? 0; ?> exemplares
                                            </small>
                                        </div>
                                        <?php if ($livro['quantidade'] > 0 && $livro['status'] == 'disponivel'): ?>
                                        <a href="../emprestimos/create.php?livro_id=<?php echo $livro['id']; ?>" 
                                           class="btn btn-sm btn-gradient w-100 mt-3">
                                            <i class="fas fa-hand-holding"></i> Solicitar Empréstimo
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12 text-center py-5">
                                <i class="fas fa-book fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Nenhum livro encontrado</p>
                                <?php if (isAdmin()): ?>
                                <a href="create.php" class="btn btn-gradient">
                                    <i class="fas fa-plus"></i> Adicionar primeiro livro
                                </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
