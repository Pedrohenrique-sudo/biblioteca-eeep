<?php
require_once '../../includes/config.php';
require_once '../../includes/Database.php';
require_once '../../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../../modules/auth/login.php');
}

$db = Database::getInstance();
$db->getConnection();

$categorias = $db->query("SELECT * FROM categorias ORDER BY nome")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categorias - EEP Venceslau Vieira Batista</title>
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
        .card-categoria { border: none; border-radius: 16px; overflow: hidden; box-shadow: 0 2px 15px rgba(0,0,0,0.08); transition: all 0.3s; background: #fff; height: 100%; }
        .card-categoria:hover { transform: translateY(-5px); box-shadow: 0 5px 25px rgba(0,0,0,0.15); }
        .card-categoria .icon-wrapper {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 32px;
            color: #fff;
        }
        .card-categoria .card-body { padding: 20px; text-align: center; }
        .card-categoria .card-title { font-weight: 700; margin-bottom: 10px; }
        .card-categoria .card-text { font-size: 0.9rem; color: #6c757d; }
        
        body.dark-mode .dashboard-area { background: #1a1a1a !important; }
        body.dark-mode .card-categoria { background: #2d2d2d; border: 1px solid #3d3d3d; }
        body.dark-mode .card-categoria .card-text { color: #8b949e !important; }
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
                            <h2><i class="fas fa-tags text-primary"></i> Categorias</h2>
                            <small class="text-muted">Gerencie as categorias de livros</small>
                        </div>
                        <?php if (isAdmin()): ?>
                        <a href="create.php" class="btn btn-gradient">
                            <i class="fas fa-plus"></i> Nova Categoria
                        </a>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <?php if (count($categorias) > 0): ?>
                            <?php foreach ($categorias as $c): ?>
                            <div class="col-md-3 col-sm-6 mb-4">
                                <div class="card card-categoria h-100">
                                    <div class="card-body">
                                        <div class="icon-wrapper" style="background: <?php echo $c['cor'] ?? '#1B7A3D'; ?>;">
                                            <i class="fas <?php echo $c['icone'] ?? 'fa-tag'; ?>"></i>
                                        </div>
                                        <h5 class="card-title"><?php echo htmlspecialchars($c['nome']); ?></h5>
                                        <p class="card-text">
                                            <?php echo htmlspecialchars($c['descricao'] ?? 'Sem descrição'); ?>
                                        </p>
                                        <a href="../livros/index.php?categoria=<?php echo $c['id']; ?>" 
                                           class="btn btn-sm btn-gradient w-100">
                                            <i class="fas fa-eye"></i> Ver Livros
                                        </a>
                                        <?php if (isAdmin()): ?>
                                        <div class="mt-2 d-flex gap-1">
                                            <a href="edit.php?id=<?php echo $c['id']; ?>" class="btn btn-sm btn-warning w-100">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="delete.php?id=<?php echo $c['id']; ?>" class="btn btn-sm btn-danger w-100" onclick="return confirm('Tem certeza?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12 text-center py-5">
                                <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Nenhuma categoria cadastrada</p>
                                <?php if (isAdmin()): ?>
                                <a href="create.php" class="btn btn-gradient">
                                    <i class="fas fa-plus"></i> Adicionar primeira categoria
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
