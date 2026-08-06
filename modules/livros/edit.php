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

// Buscar livro
$sql = "SELECT * FROM livros WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->execute([$id]);
$livro = $stmt->fetch();

if (!$livro) redirect('index.php');

// Buscar categorias
$categorias = $db->query("SELECT * FROM categorias ORDER BY nome")->fetchAll();

$error = '';
$success = '';
$capa_removida = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = sanitize($_POST['nome']);
    $autor = sanitize($_POST['autor']);
    $editora = sanitize($_POST['editora']);
    $ano_publicacao = (int)$_POST['ano_publicacao'];
    $isbn = sanitize($_POST['isbn']);
    $num_paginas = (int)$_POST['num_paginas'];
    $sinopse = sanitize($_POST['sinopse']);
    $categoria_id = (int)$_POST['categoria_id'];
    $quantidade = (int)$_POST['quantidade'];
    $status = sanitize($_POST['status']);
    
    // Verificar se vai remover a capa
    if (isset($_POST['remover_capa']) && $_POST['remover_capa'] == '1') {
        $capa = null;
        $capa_removida = true;
        // Remover arquivo físico
        if (!empty($livro['foto']) && file_exists(UPLOAD_DIR . $livro['foto'])) {
            unlink(UPLOAD_DIR . $livro['foto']);
        }
    } else {
        $capa = $livro['foto'];
    }
    
    // Upload da nova capa
    if (isset($_FILES['capa']) && $_FILES['capa']['error'] === UPLOAD_ERR_OK) {
        $upload_result = uploadFile($_FILES['capa'], UPLOAD_DIR);
        if (isset($upload_result['error'])) {
            $error = 'Erro no upload da capa: ' . $upload_result['error'];
        } else {
            // Remover capa antiga se existir
            if (!empty($livro['foto']) && file_exists(UPLOAD_DIR . $livro['foto'])) {
                unlink(UPLOAD_DIR . $livro['foto']);
            }
            $capa = $upload_result['filename'];
        }
    }
    
    if (empty($error)) {
        $sql = "UPDATE livros SET 
                nome = ?, autor = ?, editora = ?, ano_publicacao = ?, 
                isbn = ?, num_paginas = ?, sinopse = ?, categoria_id = ?, 
                quantidade = ?, status = ?, foto = ? 
                WHERE id = ?";
        $stmt = $db->prepare($sql);
        $result = $stmt->execute([
            $nome, $autor, $editora, $ano_publicacao, 
            $isbn, $num_paginas, $sinopse, $categoria_id, 
            $quantidade, $status, $capa, $id
        ]);
        
        if ($result) {
            $success = '✅ Livro atualizado com sucesso!';
            // Recarregar dados
            $stmt = $db->prepare("SELECT * FROM livros WHERE id = ?");
            $stmt->execute([$id]);
            $livro = $stmt->fetch();
        } else {
            $error = '❌ Erro ao atualizar livro';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Livro - EEP Venceslau Vieira Batista</title>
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
        .btn-danger-custom { background: #dc3545; color: #fff; border: none; border-radius: 10px; padding: 10px 25px; transition: all 0.3s; }
        .btn-danger-custom:hover { color: #fff; transform: translateY(-2px); box-shadow: 0 5px 20px rgba(220,53,69,0.4); }
        
        .content-card { border: none; border-radius: 16px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); background: #fff; }
        .content-card .card-header { background: transparent; border-bottom: 2px solid #f0f2f5; padding: 18px 24px; font-weight: 600; }
        .content-card .card-body { padding: 20px 24px; }
        
        .capa-preview {
            width: 150px;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e9ecef;
            margin-top: 10px;
        }
        .capa-container {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 12px;
        }
        
        body.dark-mode .dashboard-area { background: #1a1a1a !important; }
        body.dark-mode .content-card { background: #2d2d2d; border: 1px solid #3d3d3d; }
        body.dark-mode .content-card .card-header { border-bottom-color: #3d3d3d; color: #e0e0e0; }
        body.dark-mode .form-control { background: #0d1117; border-color: #3d3d3d; color: #e0e0e0; }
        body.dark-mode .form-control:focus { border-color: #1B7A3D; box-shadow: 0 0 0 0.2rem rgba(27,122,61,0.25); }
        body.dark-mode .text-muted { color: #8b949e !important; }
        body.dark-mode .form-label { color: #8b949e; }
        body.dark-mode .capa-container { background: #1a1a1a; }
        
        .page-content { animation: fadeInPage 0.5s ease forwards; }
        @keyframes fadeInPage {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .upload-area {
            border: 2px dashed #1B7A3D;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #f8f9fa;
        }
        .upload-area:hover {
            background: #e9ecef;
            border-color: #0F5A2A;
        }
        .upload-area.dragover {
            background: #d4edda;
            border-color: #28a745;
        }
        body.dark-mode .upload-area {
            background: #1a1a1a;
            border-color: #1B7A3D;
        }
        body.dark-mode .upload-area:hover {
            background: #2d2d2d;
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
                            <h2><i class="fas fa-edit text-primary"></i> Editar Livro</h2>
                            <small class="text-muted">Atualize as informações do livro</small>
                        </div>
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Voltar
                        </a>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="content-card">
                        <div class="card-body">
                            <form method="POST" action="" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Título do Livro *</label>
                                        <input type="text" class="form-control" name="nome" 
                                               value="<?php echo htmlspecialchars($livro['nome']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Autor *</label>
                                        <input type="text" class="form-control" name="autor" 
                                               value="<?php echo htmlspecialchars($livro['autor']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Editora</label>
                                        <input type="text" class="form-control" name="editora" 
                                               value="<?php echo htmlspecialchars($livro['editora'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Ano de Publicação</label>
                                        <input type="number" class="form-control" name="ano_publicacao" 
                                               value="<?php echo $livro['ano_publicacao']; ?>" 
                                               min="1900" max="<?php echo date('Y'); ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">ISBN</label>
                                        <input type="text" class="form-control" name="isbn" 
                                               value="<?php echo htmlspecialchars($livro['isbn'] ?? ''); ?>"
                                               placeholder="978-85-1234-567-8">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Número de Páginas</label>
                                        <input type="number" class="form-control" name="num_paginas" 
                                               value="<?php echo $livro['num_paginas']; ?>" min="1">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Quantidade de Exemplares *</label>
                                        <input type="number" class="form-control" name="quantidade" 
                                               value="<?php echo $livro['quantidade']; ?>" min="1" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Categoria *</label>
                                        <select class="form-control" name="categoria_id" required>
                                            <?php foreach ($categorias as $c): ?>
                                                <option value="<?php echo $c['id']; ?>" 
                                                    <?php echo $livro['categoria_id'] == $c['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($c['nome']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Status</label>
                                        <select class="form-control" name="status">
                                            <option value="disponivel" <?php echo $livro['status'] == 'disponivel' ? 'selected' : ''; ?>>Disponível</option>
                                            <option value="indisponivel" <?php echo $livro['status'] == 'indisponivel' ? 'selected' : ''; ?>>Indisponível</option>
                                            <option value="manutencao" <?php echo $livro['status'] == 'manutencao' ? 'selected' : ''; ?>>Manutenção</option>
                                        </select>
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label class="form-label">Sinopse</label>
                                        <textarea class="form-control" name="sinopse" rows="4" 
                                                  placeholder="Digite uma breve descrição do livro..."><?php echo htmlspecialchars($livro['sinopse'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <!-- Área da Capa -->
                                    <div class="col-12 mb-3">
                                        <label class="form-label">Capa do Livro</label>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="capa-container">
                                                    <?php if (!empty($livro['foto']) && file_exists(UPLOAD_DIR . $livro['foto'])): ?>
                                                        <img src="../../assets/uploads/livros/<?php echo $livro['foto']; ?>" 
                                                             class="capa-preview" 
                                                             alt="Capa atual do livro">
                                                        <p class="text-muted small mt-2">Capa atual</p>
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="remover_capa" value="1" id="removerCapa">
                                                            <label class="form-check-label text-danger" for="removerCapa">
                                                                <i class="fas fa-trash"></i> Remover capa atual
                                                            </label>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="sem-capa">
                                                            <i class="fas fa-book fa-4x text-muted"></i>
                                                            <p class="text-muted mt-2">Sem capa cadastrada</p>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="upload-area" id="uploadArea">
                                                    <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-2"></i>
                                                    <p class="text-muted">Clique para selecionar uma nova capa</p>
                                                    <input type="file" class="form-control d-none" name="capa" id="capaInput" accept="image/*">
                                                    <small class="text-muted">Formatos: JPG, PNG, GIF (Max: 5MB)</small>
                                                    <div id="previewContainer" class="mt-2" style="display: none;">
                                                        <img id="capaPreview" class="capa-preview" src="" alt="Preview da nova capa">
                                                        <button type="button" class="btn btn-sm btn-danger mt-2" onclick="removerPreview()">
                                                            <i class="fas fa-times"></i> Remover
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-gradient">
                                        <i class="fas fa-save"></i> Atualizar Livro
                                    </button>
                                    <a href="index.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Cancelar
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Upload de capa com preview
        const uploadArea = document.getElementById('uploadArea');
        const capaInput = document.getElementById('capaInput');
        const previewContainer = document.getElementById('previewContainer');
        const capaPreview = document.getElementById('capaPreview');
        const removerCapaCheck = document.getElementById('removerCapa');
        
        // Marcar remover capa se o checkbox for clicado
        if (removerCapaCheck) {
            removerCapaCheck.addEventListener('change', function() {
                if (this.checked) {
                    if (confirm('Tem certeza que deseja remover a capa atual?')) {
                        // Mostrar mensagem
                        alert('Capa será removida ao salvar.');
                    } else {
                        this.checked = false;
                    }
                }
            });
        }
        
        uploadArea.addEventListener('click', () => capaInput.click());
        
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            if (e.dataTransfer.files.length) {
                capaInput.files = e.dataTransfer.files;
                mostrarPreview(e.dataTransfer.files[0]);
            }
        });
        
        capaInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                mostrarPreview(this.files[0]);
            }
        });
        
        function mostrarPreview(file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                capaPreview.src = e.target.result;
                previewContainer.style.display = 'block';
                uploadArea.querySelector('.text-muted').textContent = 'Nova capa selecionada: ' + file.name;
                uploadArea.querySelector('.fa-cloud-upload-alt').className = 'fas fa-check-circle text-success fa-3x mb-2';
                
                // Se tiver capa atual, marcar para remover automaticamente
                if (document.querySelector('.capa-preview') && !document.querySelector('.sem-capa')) {
                    if (removerCapaCheck) {
                        removerCapaCheck.checked = true;
                    }
                }
            };
            reader.readAsDataURL(file);
        }
        
        function removerPreview() {
            capaInput.value = '';
            previewContainer.style.display = 'none';
            uploadArea.querySelector('.text-muted').textContent = 'Clique para selecionar uma nova capa';
            uploadArea.querySelector('.fa-cloud-upload-alt').className = 'fas fa-cloud-upload-alt text-primary fa-3x mb-2';
        }
    </script>
</body>
</html>
