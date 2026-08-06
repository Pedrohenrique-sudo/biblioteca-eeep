<nav class="navbar navbar-expand-lg navbar-dark bg-dark animate__animated animate__fadeInDown">
    <div class="container-fluid">
<a class="navbar-brand" href="<?php echo SITE_URL; ?>">
    <img src="../../assets/img/brasao-eep.jpg" alt="EEP" style="height: 40px; width: 40px; border-radius: 50%; margin-right: 10px; border: 2px solid #1B7A3D;">
    <span style="color: #FFFFFF; font-weight: 700; font-size: 18px;">EEP</span>
    <span style="color: #1B7A3D; font-weight: 300; font-size: 13px;">Venceslau Vieira Batista</span>
</a>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Scripts de animação -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle tema
    const themeToggle = document.getElementById('themeToggle');
    const body = document.body;
    const icon = themeToggle.querySelector('i');
    
    if (localStorage.getItem('theme') === 'dark') {
        body.classList.add('dark-mode');
        icon.className = 'fas fa-sun';
    }
    
    themeToggle.addEventListener('click', function() {
        body.classList.toggle('dark-mode');
        if (body.classList.contains('dark-mode')) {
            localStorage.setItem('theme', 'dark');
            icon.className = 'fas fa-sun';
        } else {
            localStorage.setItem('theme', 'light');
            icon.className = 'fas fa-moon';
        }
    });
});
</script>
