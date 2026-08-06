<?php
require_once '../../includes/config.php';
require_once '../../includes/Database.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../../index.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) redirect('index.php');

$db = Database::getInstance();
$sql = "SELECT * FROM categorias WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->execute([$id]);
$categoria = $stmt->fetch();

if (!$categoria) redirect('index.php');

$error = '';
$success = '';

// Lista de ícones disponíveis
$icones = [
    'fa-tag' => 'Tag',
    'fa-rocket' => 'Foguete',
    'fa-heart' => 'Coração',
    'fa-skull' => 'Caveira',
    'fa-brain' => 'Cérebro',
    'fa-child' => 'Criança',
    'fa-user-circle' => 'Usuário',
    'fa-landmark' => 'Monumento',
    'fa-laptop-code' => 'Programação',
    'fa-heartbeat' => 'Saúde',
    'fa-church' => 'Igreja',
    'fa-book' => 'Livro',
    'fa-star' => 'Estrela',
    'fa-music' => 'Música',
    'fa-camera' => 'Câmera',
    'fa-gamepad' => 'Game',
    'fa-plane' => 'Avião',
    'fa-car' => 'Carro',
    'fa-paw' => 'Pata',
    'fa-sun' => 'Sol'
];

$cores = [
    '#4A90D9' => 'Azul',
    '#E74C3C' => 'Vermelho',
    '#2C3E50' => 'Azul escuro',
    '#F39C12' => 'Laranja',
    '#2ECC71' => 'Verde',
    '#8E44AD' => 'Roxo',
    '#D4A017' => 'Dourado',
    '#1B7A3D' => 'Verde escuro',
    '#E67E22' => 'Laranja escuro',
    '#3498DB' => 'Azul claro',
    '#9B59B6' => 'Roxo claro',
    '#1ABC9C' => 'Turquesa'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = sanitize($_POST['nome']);
    $descricao = sanitize($_POST['descricao']);
    $icone = sanitize($_POST['icone']);
    $cor = sanitize($_POST['cor']);
    
    if (empty($nome)) {
        $error = 'O nome da categoria é obrigatório';
    } else {
        $sql = "UPDATE categorias SET nome = ?, descricao = ?, icone = ?, cor = ? WHERE id = ?";
        $stmt = $db->prepare($sql);
        $result = $stmt->execute([$nome, $descricao, $icone, $cor, $id]);
        
        if ($result) {
            $success = '✅ Categoria atualizada com sucesso!';
            $stmt = $db->prepare("SELECT * FROM categorias WHERE id = ?");
            $stmt->execute([$id]);
            $categoria = $stmt->fetch();
        } else {
            $error = '❌ Erro ao atualizar categoria';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Categoria - EEP Venceslau Vieira Batista</title>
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
        .preview-icon { font-size: 48px; padding: 15px; border-radius: 12px; display: inline-block; }
        .color-preview { width: 30px; height: 30px; border-radius: 50%; display: inline-block; border: 2px solid #ddd; }
        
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
                            <h2><i class="fas fa-edit text-primary"></i> Editar Categoria</h2>
                            <small class="text-muted">Atualize as informações da categoria</small>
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
                                        <label class="form-label">Nome da Categoria *</label>
                                        <input type="text" class="form-control" name="nome" 
                                               value="<?php echo htmlspecialchars($categoria['nome']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Descrição</label>
                                        <textarea class="form-control" name="descricao" rows="3">
                                            <?php echo htmlspecialchars($categoria['descricao'] ?? ''); ?>
                                        </textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Ícone</label>
                                        <select class="form-control" name="icone" id="selectIcone">
                                            <?php foreach ($icones as $classe => $nome): ?>
                                                <option value="<?php echo $classe; ?>" <?php echo $categoria['icone'] == $classe ? 'selected' : ''; ?>>
                                                    <i class="fas <?php echo $classe; ?>"></i> <?php echo $nome; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Cor</label>
                                        <select class="form-control" name="cor" id="selectCor">
                                            <?php foreach ($cores as $codigo => $nome): ?>
                                                <option value="<?php echo $codigo; ?>" <?php echo $categoria['cor'] == $codigo ? 'selected' : ''; ?>>
                                                    <span class="color-preview" style="background: <?php echo $codigo; ?>;"></span> <?php echo $nome; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-12 text-center mb-3">
                                        <label class="form-label">Pré-visualização</label>
                                        <div>
                                            <span class="preview-icon" id="previewIcon" style="background: <?php echo $categoria['cor'] ?? '#1B7A3D'; ?>; color: #fff;">
                                                <i class="fas <?php echo $categoria['icone'] ?? 'fa-tag'; ?>"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-gradient">
                                    <i class="fas fa-save"></i> Atualizar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const selectIcone = document.getElementById('selectIcone');
        const selectCor = document.getElementById('selectCor');
        const previewIcon = document.getElementById('previewIcon');
        
        function atualizarPreview() {
            const icone = selectIcone.value;
            const cor = selectCor.value;
            previewIcon.innerHTML = '<i class="fas ' + icone + '"></i>';
            previewIcon.style.background = cor;
            previewIcon.style.color = '#fff';
        }
        
        selectIcone.addEventListener('change', atualizarPreview);
        selectCor.addEventListener('change', atualizarPreview);
        
        // Inicializar preview
        atualizarPreview();
    </script>
</body>
</html>
