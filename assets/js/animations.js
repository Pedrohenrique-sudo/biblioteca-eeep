/**
 * Sistema de Animações Completas
 * Transições suaves para todos os elementos
 */

document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    // ===== 1. ANIMAÇÃO DE CARREGAMENTO DA PÁGINA =====
    function pageLoadAnimation() {
        // Adicionar classe para iniciar animações
        document.body.classList.add('page-loaded');
        
        // Animar elementos com delay
        const elements = document.querySelectorAll('.animate-on-load');
        elements.forEach((el, index) => {
            const delay = index * 0.08;
            el.style.animationDelay = delay + 's';
            el.classList.add('animated');
        });
    }

    // ===== 2. ANIMAÇÃO DE CARDS EM SEQUÊNCIA =====
    function animateCards() {
        const cards = document.querySelectorAll('.card-animate');
        cards.forEach((card, index) => {
            const delay = index * 0.1;
            card.style.animationDelay = delay + 's';
            card.classList.add('card-visible');
        });
    }

    // ===== 3. ANIMAÇÃO DE LINHAS DA TABELA =====
    function animateTableRows() {
        const rows = document.querySelectorAll('.table-row-animate');
        rows.forEach((row, index) => {
            const delay = index * 0.05;
            row.style.animationDelay = delay + 's';
            row.classList.add('row-visible');
        });
    }

    // ===== 4. ANIMAÇÃO DE ÍCONES =====
    function animateIcons() {
        const icons = document.querySelectorAll('.icon-animate');
        icons.forEach((icon, index) => {
            const delay = index * 0.1;
            icon.style.animationDelay = delay + 's';
            icon.classList.add('icon-visible');
        });
    }

    // ===== 5. ANIMAÇÃO DE MENU LATERAL =====
    function animateSidebar() {
        const items = document.querySelectorAll('.sidebar-item');
        items.forEach((item, index) => {
            const delay = index * 0.05;
            item.style.animationDelay = delay + 's';
            item.classList.add('sidebar-visible');
        });
    }

    // ===== 6. OBSERVADOR DE ELEMENTOS (Scroll) =====
    function setupScrollObserver() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('scroll-visible');
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });

        document.querySelectorAll('.scroll-animate').forEach((el) => {
            observer.observe(el);
        });
    }

    // ===== 7. ANIMAÇÃO DE ALERTAS =====
    function animateAlerts() {
        const alerts = document.querySelectorAll('.alert-animate');
        alerts.forEach((alert, index) => {
            const delay = index * 0.2;
            setTimeout(() => {
                alert.classList.add('alert-visible');
            }, 300 + (delay * 1000));
        });
    }

    // ===== 8. ANIMAÇÃO DE BOTÕES =====
    function animateButtons() {
        const buttons = document.querySelectorAll('.btn-animate');
        buttons.forEach((btn) => {
            btn.addEventListener('mouseenter', function() {
                this.classList.add('btn-hover');
            });
            btn.addEventListener('mouseleave', function() {
                this.classList.remove('btn-hover');
            });
        });
    }

    // ===== 9. ANIMAÇÃO DE STATS (Números contando) =====
    function animateStats() {
        const stats = document.querySelectorAll('.stat-number');
        stats.forEach((stat) => {
            const target = parseInt(stat.getAttribute('data-target'));
            const duration = 1500;
            const step = Math.max(1, Math.floor(target / 30));
            let current = 0;
            
            const updateCounter = () => {
                current += step;
                if (current >= target) {
                    stat.textContent = target;
                    return;
                }
                stat.textContent = current;
                requestAnimationFrame(updateCounter);
            };
            
            // Iniciar quando visível
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        updateCounter();
                        observer.unobserve(entry.target);
                    }
                });
            });
            observer.observe(stat);
        });
    }

    // ===== 10. ANIMAÇÃO DE PARTICULA DE FUNDO =====
    function createParticles() {
        const container = document.querySelector('.particles-container');
        if (!container) return;
        
        for (let i = 0; i < 30; i++) {
            const particle = document.createElement('div');
            particle.className = 'particle';
            particle.style.left = Math.random() * 100 + '%';
            particle.style.top = Math.random() * 100 + '%';
            particle.style.animationDuration = (Math.random() * 10 + 5) + 's';
            particle.style.animationDelay = (Math.random() * 5) + 's';
            particle.style.width = (Math.random() * 4 + 2) + 'px';
            particle.style.height = particle.style.width;
            container.appendChild(particle);
        }
    }

    // ===== 11. TRANSIÇÃO ENTRE PÁGINAS =====
    function setupPageTransitions() {
        // Adicionar fade out antes de navegar
        document.querySelectorAll('a:not([target="_blank"]):not([href^="#"]):not([href^="javascript"])').forEach((link) => {
            link.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                if (href && !href.startsWith('http')) {
                    e.preventDefault();
                    document.body.classList.add('page-exit');
                    setTimeout(() => {
                        window.location.href = href;
                    }, 300);
                }
            });
        });
    }

    // ===== 12. ANIMAÇÃO DE GRÁFICOS =====
    function animateCharts() {
        const charts = document.querySelectorAll('.chart-container');
        charts.forEach((chart) => {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        chart.classList.add('chart-visible');
                        observer.unobserve(entry.target);
                    }
                });
            });
            observer.observe(chart);
        });
    }

    // ===== 13. EFECTO DE TIPO (TYPING) =====
    function typeWriter() {
        const elements = document.querySelectorAll('.typewriter');
        elements.forEach((el) => {
            const text = el.getAttribute('data-text') || el.textContent;
            el.textContent = '';
            let i = 0;
            
            const type = () => {
                if (i < text.length) {
                    el.textContent += text.charAt(i);
                    i++;
                    setTimeout(type, 50 + Math.random() * 50);
                }
            };
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        type();
                        observer.unobserve(entry.target);
                    }
                });
            });
            observer.observe(el);
        });
    }

    // ===== 14. ANIMAÇÃO DE PROGRESS BAR =====
    function animateProgressBars() {
        const bars = document.querySelectorAll('.progress-bar-animate');
        bars.forEach((bar) => {
            const target = bar.getAttribute('data-width') || 0;
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        bar.style.width = target + '%';
                        observer.unobserve(entry.target);
                    }
                });
            });
            observer.observe(bar);
        });
    }

    // ===== 15. ANIMAÇÃO DE GRADIENTE =====
    function animateGradients() {
        const elements = document.querySelectorAll('.gradient-animate');
        elements.forEach((el) => {
            el.classList.add('gradient-active');
        });
    }

    // ===== INICIAR TODAS AS ANIMAÇÕES =====
    setTimeout(() => {
        pageLoadAnimation();
        animateCards();
        animateTableRows();
        animateIcons();
        animateSidebar();
        animateAlerts();
        animateButtons();
        animateStats();
        setupScrollObserver();
        animateCharts();
        typeWriter();
        animateProgressBars();
        animateGradients();
        setupPageTransitions();
        createParticles();
    }, 100);

    console.log('✨ Animações carregadas com sucesso!');
});
