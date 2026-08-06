<nav class="col-md-3 col-lg-2 d-md-block sidebar" style="min-height: 100vh; background: linear-gradient(180deg, #0d1117 0%, #161b22 100%);">
    <div class="position-sticky pt-3">
        <div class="text-center mb-4 p-3">
            <div class="profile-avatar" style="width: 80px; height: 80px; border-radius: 50%; border: 3px solid #1B7A3D; margin: 0 auto; overflow: hidden;">
                <img src="/biblioteca/assets/img/brasao-eep.jpg" alt="EEP" style="width: 100%; height: 100%; object-fit: cover;">
            </div>
            <h5 class="text-white mt-2"><?php echo $_SESSION['user_name']; ?></h5>
            <span class="badge bg-warning" style="color: #0F5A2A; font-weight: 700;">
                <?php echo ucfirst($_SESSION['user_type']); ?>
            </span>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'index.php') !== false || $_SERVER['REQUEST_URI'] == '/' . basename(SITE_URL) ? 'active' : ''; ?>" 
                   href="<?php echo SITE_URL; ?>">
                    <i class="fas fa-home"></i> Dashboard
                </a>
            </li>
            <?php if (isAdmin()): ?>
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'admin/dashboard') !== false ? 'active' : ''; ?>" 
                   href="<?php echo SITE_URL; ?>modules/admin/dashboard.php">
                    <i class="fas fa-cog"></i> Administração
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'usuarios') !== false ? 'active' : ''; ?>" 
                   href="<?php echo SITE_URL; ?>modules/usuarios/index.php">
                    <i class="fas fa-users"></i> Usuários
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'livros') !== false ? 'active' : ''; ?>" 
                   href="<?php echo SITE_URL; ?>modules/livros/index.php">
                    <i class="fas fa-book"></i> Livros
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'categorias') !== false ? 'active' : ''; ?>" 
                   href="<?php echo SITE_URL; ?>modules/categorias/index.php">
                    <i class="fas fa-tags"></i> Categorias
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'emprestimos') !== false ? 'active' : ''; ?>" 
                   href="<?php echo SITE_URL; ?>modules/emprestimos/index.php">
                    <i class="fas fa-hand-holding"></i> Empréstimos
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'perfil') !== false ? 'active' : ''; ?>" 
                   href="<?php echo SITE_URL; ?>modules/perfil/index.php">
                    <i class="fas fa-user"></i> Meu Perfil
                </a>
            </li>
            <li class="nav-item mt-3">
                <a class="nav-link text-danger" href="<?php echo SITE_URL; ?>modules/auth/logout.php">
                    <i class="fas fa-sign-out-alt"></i> Sair
                </a>
            </li>
        </ul>
    </div>
</nav>

<style>
.sidebar .nav-link { color: #8b949e; padding: 12px 20px; border-radius: 10px; margin: 4px 10px; transition: all 0.3s; }
.sidebar .nav-link:hover { background: rgba(255,255,255,0.05); color: #fff; }
.sidebar .nav-link.active { background: linear-gradient(135deg, #1B7A3D 0%, #0F5A2A 100%); color: #fff; }
.sidebar .nav-link i { width: 25px; }
</style>
