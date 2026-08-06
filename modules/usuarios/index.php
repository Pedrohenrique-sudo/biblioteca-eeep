<?php
require_once '../../includes/config.php';
require_once '../../includes/Database.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../../index.php');
}

$db = Database::getInstance();
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$filtro_tipo = isset($_GET['filtro_tipo']) ? sanitize($_GET['filtro_tipo']) : '';
$filtro_status = isset($_GET['filtro_status']) ? sanitize($_GET['filtro_status']) : '';

// Query para listar usuários com filtros
$sql = "SELECT * FROM usuarios WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (nome LIKE ? OR email LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($filtro_tipo) {
    $sql .= " AND tipo = ?";
    $params[] = $filtro_tipo;
}

if ($filtro_status) {
    $sql .= " AND status = ?";
    $params[] = $filtro_status;
}

$sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare($sql);
$stmt->execute($params);
$usuarios = $stmt->fetchAll();

// Total de registros para paginação
$sql_count = "SELECT COUNT(*) as total FROM usuarios WHERE 1=1";
$params_count = [];

if ($search) {
    $sql_count .= " AND (nome LIKE ? OR email LIKE ?)";
    $params_count[] = "%{$search}%";
    $params_count[] = "%{$search}%";
}

if ($filtro_tipo) {
    $sql_count .= " AND tipo = ?";
    $params_count[] = $filtro_tipo;
}

if ($filtro_status) {
    $sql_count .= " AND status = ?";
    $params_count[] = $filtro_status;
}

$stmt_count = $db->prepare($sql_count);
$stmt_count->execute($params_count);
$total = $stmt_count->fetch()['total'];
$total_pages = ceil($total / $limit);

// Estatísticas de usuários
$stats = [
    'total' => $db->query("SELECT COUNT(*) as total FROM usuarios")->fetch()['total'],
    'admin' => $db->query("SELECT COUNT(*) as total FROM usuarios WHERE tipo = 'admin'")->fetch()['total'],
    'usuario' => $db->query("SELECT COUNT(*) as total FROM usuarios WHERE tipo = 'usuario'")->fetch()['total'],
    'ativo' => $db->query("SELECT COUNT(*) as total FROM usuarios WHERE status = 'ativo'")->fetch()['total'],
    'inativo' => $db->query("SELECT COUNT(*) as total FROM usuarios WHERE status = 'inativo'")->fetch()['total'],
    'novos_mes' => $db->query("SELECT COUNT(*) as total FROM usuarios WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetch()['total'],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Usuários - EEP Venceslau Vieira Batista</title>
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
        .btn-gradient i { color: #fff; }
        
        .stat-card { border: none; border-radius: 15px; padding: 20px; transition: all 0.3s; cursor: pointer; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .stat-card .number { font-size: 2rem; font-weight: 700; }
        .stat-card .label { font-size: 0.85rem; opacity: 0.8; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-card .sub-info { font-size: 0.7rem; opacity: 0.7; margin-top: 5px; }
        
        .content-card { border: none; border-radius: 16px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); background: #fff; }
        .content-card .card-header { background: transparent; border-bottom: 2px solid #f0f2f5; padding: 18px 24px; font-weight: 600; }
        .content-card .card-body { padding: 20px 24px; }
        
        .badge-status { padding: 5px 12px; border-radius: 20px; font-weight: 500; font-size: 0.75rem; }
        
        body.dark-mode .dashboard-area { background: #1a1a1a !important; }
        body.dark-mode .content-card { background: #2d2d2d; border: 1px solid #3d3d3d; }
        body.dark-mode .content-card .card-header { border-bottom-color: #3d3d3d; color: #e0e0e0; }
        body.dark-mode .table { color: #e0e0e0; }
        body.dark-mode .table td, body.dark-mode .table th { border-bottom-color: #3d3d3d; }
        body.dark-mode .stat-card { border: 1px solid #3d3d3d; }
        body.dark-mode .text-muted { color: #8b949e !important; }
        body.dark-mode .filter-section { background: #1a1a1a; border-color: #3d3d3d; }
        
        .page-content { animation: fadeInPage 0.5s ease forwards; }
        @keyframes fadeInPage {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .filter-section {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .btn-export {
            background: #1B7A3D;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 8px 15px;
            transition: all 0.3s;
        }
        .btn-export:hover {
            background: #0F5A2A;
            color: #fff;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../../includes/sidebar.php'; ?>
            
            <div class="col-md-9 ms-sm-auto col-lg-10 px-0">
                <div class="dashboard-area page-content">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom px-3">
                        <div>
                            <h2><i class="fas fa-users text-primary"></i> Gerenciar Usuários</h2>
                            <small class="text-muted">Gerencie todos os usuários do sistema</small>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="create.php" class="btn btn-gradient">
                                <i class="fas fa-plus"></i> Novo Usuário
                            </a>
                        </div>
                    </div>

                    <!-- Cards de Estatísticas -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-2">
                            <div class="stat-card bg-primary text-white">
                                <div class="number"><?php echo $stats['total']; ?></div>
                                <div class="label">Total de Usuários</div>
                                <div class="sub-info"><i class="fas fa-user-plus"></i> +<?php echo $stats['novos_mes']; ?> este mês</div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="stat-card bg-success text-white">
                                <div class="number"><?php echo $stats['ativo']; ?></div>
                                <div class="label">Usuários Ativos</div>
                                <div class="sub-info"><i class="fas fa-check-circle"></i> Online</div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="stat-card bg-danger text-white">
                                <div class="number"><?php echo $stats['inativo']; ?></div>
                                <div class="label">Usuários Inativos</div>
                                <div class="sub-info"><i class="fas fa-user-slash"></i> Offline</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card bg-info text-white">
                                <div class="number"><?php echo $stats['admin']; ?></div>
                                <div class="label">Administradores</div>
                                <div class="sub-info"><i class="fas fa-shield-alt"></i> Com acesso total</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card bg-warning text-white">
                                <div class="number"><?php echo $stats['usuario']; ?></div>
                                <div class="label">Usuários Comuns</div>
                                <div class="sub-info"><i class="fas fa-user"></i> Acesso limitado</div>
                            </div>
                        </div>
                    </div>

                    <!-- Filtros e Busca -->
                    <div class="filter-section">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label">Buscar</label>
                                <input type="text" class="form-control" name="search" 
                                       placeholder="Nome ou email..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Tipo</label>
                                <select class="form-control" name="filtro_tipo">
                                    <option value="">Todos</option>
                                    <option value="admin" <?php echo $filtro_tipo == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    <option value="usuario" <?php echo $filtro_tipo == 'usuario' ? 'selected' : ''; ?>>Usuário</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Status</label>
                                <select class="form-control" name="filtro_status">
                                    <option value="">Todos</option>
                                    <option value="ativo" <?php echo $filtro_status == 'ativo' ? 'selected' : ''; ?>>Ativo</option>
                                    <option value="inativo" <?php echo $filtro_status == 'inativo' ? 'selected' : ''; ?>>Inativo</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-gradient w-100">
                                    <i class="fas fa-filter"></i> Filtrar
                                </button>
                            </div>
                            <div class="col-md-2">
                                <a href="index.php" class="btn btn-secondary w-100">
                                    <i class="fas fa-undo"></i> Limpar
                                </a>
                            </div>
                        </form>
                    </div>

                    <!-- Tabela de Usuários -->
                    <div class="content-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-list"></i> Lista de Usuários</span>
                            <span class="text-muted small">Total: <?php echo $total; ?> usuários</span>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Nome</th>
                                            <th>Email</th>
                                            <th>Telefone</th>
                                            <th>Tipo</th>
                                            <th>Status</th>
                                            <th>Cadastro</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($usuarios) > 0): ?>
                                            <?php foreach ($usuarios as $usuario): ?>
                                            <tr>
                                                <td><?php echo $usuario['id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($usuario['nome']); ?></strong>
                                                    <?php if ($usuario['id'] == $_SESSION['user_id']): ?>
                                                        <span class="badge bg-primary ms-1">Você</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                                <td><?php echo htmlspecialchars($usuario['telefone'] ?? '-'); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $usuario['tipo'] == 'admin' ? 'danger' : 'info'; ?>">
                                                        <?php echo $usuario['tipo'] == 'admin' ? 'Admin' : 'Usuário'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php echo $usuario['status'] == 'ativo' ? 'success' : 'secondary'; ?>">
                                                        <?php echo ucfirst($usuario['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo formatDate($usuario['created_at']); ?></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <button class="btn btn-outline-primary" 
                                                                onclick="verDetalhes(<?php echo $usuario['id']; ?>, '<?php echo htmlspecialchars($usuario['nome']); ?>', '<?php echo htmlspecialchars($usuario['email']); ?>', '<?php echo htmlspecialchars($usuario['telefone'] ?? 'Não informado'); ?>', '<?php echo $usuario['tipo']; ?>', '<?php echo $usuario['status']; ?>', '<?php echo formatDate($usuario['created_at']); ?>')"
                                                                title="Ver detalhes">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <a href="edit.php?id=<?php echo $usuario['id']; ?>" 
                                                           class="btn btn-outline-warning" title="Editar">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <?php if ($usuario['id'] != $_SESSION['user_id']): ?>
                                                        <button onclick="confirmDelete(<?php echo $usuario['id']; ?>)" 
                                                                class="btn btn-outline-danger" title="Excluir">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="8" class="text-center py-4">
                                                    <i class="fas fa-users fa-3x text-muted d-block mb-3"></i>
                                                    <p class="text-muted">Nenhum usuário encontrado</p>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Paginação -->
                            <?php if ($total_pages > 1): ?>
                            <nav aria-label="Navegação de páginas">
                                <ul class="pagination justify-content-center">
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&filtro_tipo=<?php echo urlencode($filtro_tipo); ?>&filtro_status=<?php echo urlencode($filtro_status); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                    <?php endfor; ?>
                                </ul>
                            </nav>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Detalhes -->
    <div class="modal fade" id="modalDetalhes" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header" style="background: #1B7A3D; color: #fff; border-bottom: 3px solid #F5B81B;">
                    <h5 class="modal-title"><i class="fas fa-user-circle"></i> Detalhes do Usuário</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <div style="width: 80px; height: 80px; border-radius: 50%; background: #1B7A3D; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
                            <i class="fas fa-user fa-3x text-white"></i>
                        </div>
                    </div>
                    <div id="detalhesUsuario">
                        <div class="row mb-2">
                            <div class="col-4"><strong>Nome:</strong></div>
                            <div class="col-8" id="det-nome">-</div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-4"><strong>Email:</strong></div>
                            <div class="col-8" id="det-email">-</div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-4"><strong>Telefone:</strong></div>
                            <div class="col-8" id="det-telefone">-</div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-4"><strong>Tipo:</strong></div>
                            <div class="col-8" id="det-tipo">-</div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-4"><strong>Status:</strong></div>
                            <div class="col-8" id="det-status">-</div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-4"><strong>Cadastro:</strong></div>
                            <div class="col-8" id="det-data">-</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                    <a href="#" id="btn-editar-usuario" class="btn btn-gradient">Editar</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function verDetalhes(id, nome, email, telefone, tipo, status, data) {
            document.getElementById('det-nome').textContent = nome;
            document.getElementById('det-email').textContent = email;
            document.getElementById('det-telefone').textContent = telefone;
            
            var tipoBadge = tipo == 'admin' ? '<span class="badge bg-danger">Administrador</span>' : '<span class="badge bg-info">Usuário Comum</span>';
            document.getElementById('det-tipo').innerHTML = tipoBadge;
            
            var statusBadge = status == 'ativo' ? '<span class="badge bg-success">Ativo</span>' : '<span class="badge bg-secondary">Inativo</span>';
            document.getElementById('det-status').innerHTML = statusBadge;
            
            document.getElementById('det-data').textContent = data;
            document.getElementById('btn-editar-usuario').href = 'edit.php?id=' + id;
            
            var modal = new bootstrap.Modal(document.getElementById('modalDetalhes'));
            modal.show();
        }

        function confirmDelete(id) {
            Swal.fire({
                title: 'Tem certeza?',
                text: "Esta ação não pode ser desfeita!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sim, excluir!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'delete.php?id=' + id;
                }
            });
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>
