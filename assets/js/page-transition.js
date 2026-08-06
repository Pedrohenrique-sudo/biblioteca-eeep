/**
 * Page Transition - EEP Venceslau Vieira Batista
 * Transições suaves e profissionais
 */

document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    // ===== CONFIGURAÇÕES =====
    const TRANSITION_DURATION = 400;
    const LOADER_DELAY = 600;

    // ===== ELEMENTOS =====
    const body = document.body;
    const links = document.querySelectorAll('a:not([target="_blank"]):not([href^="#"]):not([href^="javascript"]):not([href^="mailto"]):not([href^="tel"])');

    // ===== CRIAR OVERLAY =====
    const overlay = document.createElement('div');
    overlay.className = 'loading-overlay';
    overlay.innerHTML = `
        <div class="text-center">
            <div class="loading-spinner"></div>
            <p style="color: #fff; margin-top: 20px; font-weight: 600; letter-spacing: 2px;">CARREGANDO</p>
            <p style="color: rgba(255,255,255,0.7); font-size: 12px;">EEP Venceslau Vieira Batista</p>
        </div>
    `;
    document.body.appendChild(overlay);

    // ===== FUNÇÃO DE NAVEGAÇÃO =====
    function navigateTo(url) {
        // Ativar overlay
        overlay.classList.add('active');
        
        // Pequeno delay para a animação
        setTimeout(function() {
            window.location.href = url;
        }, TRANSITION_DURATION);
    }

    // ===== CAPTURAR CLICKS =====
    links.forEach(function(link) {
        const href = link.getAttribute('href');
        if (href && !href.startsWith('http') && !href.startsWith('//')) {
            if (!link.getAttribute('target') && !href.includes('.pdf') && !href.includes('.zip')) {
                link.addEventListener('click', function(e) {
                    if (href.startsWith('#')) {
                        const target = document.querySelector(href);
                        if (target) {
                            e.preventDefault();
                            target.scrollIntoView({ behavior: 'smooth' });
                        }
                        return;
                    }
                    e.preventDefault();
                    navigateTo(href);
                });
            }
        }
    });

    // ===== REMOVER OVERLAY APÓS CARREGAR =====
    function removeOverlay() {
        setTimeout(function() {
            overlay.classList.remove('active');
        }, 300);
    }

    // ===== ANIMAÇÃO DE ENTRADA DOS CARDS =====
    function animateCardsOnLoad() {
        const cards = document.querySelectorAll('.card-enter');
        cards.forEach(function(card, index) {
            setTimeout(function() {
                card.classList.add('card-enter-active');
            }, 100 + (index * 80));
        });
    }

    // ===== OBSERVADOR DE SCROLL PARA ANIMAÇÕES =====
    function setupScrollObserver() {
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    const element = entry.target;
                    if (element.classList.contains('card-enter') && !element.classList.contains('card-enter-active')) {
                        element.classList.add('card-enter-active');
                    }
                    observer.unobserve(element);
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });

        document.querySelectorAll('.card-enter').forEach(function(el) {
            if (!el.classList.contains('card-enter-active')) {
                observer.observe(el);
            }
        });
    }

    // ===== INICIAR =====
    window.addEventListener('load', function() {
        removeOverlay();
        animateCardsOnLoad();
        setupScrollObserver();
    });

    // ===== BACK/FORWARD =====
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            removeOverlay();
            animateCardsOnLoad();
        }
    });

    console.log('✨ Transições profissionais carregadas!');
});
