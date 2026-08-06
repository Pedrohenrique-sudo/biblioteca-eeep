// Configurações globais
const SITE_URL = 'http://localhost/biblioteca/';

// Máscaras de input
document.addEventListener('DOMContentLoaded', function() {
    // Máscara para telefone
    const telefoneInputs = document.querySelectorAll('input[type="tel"]');
    telefoneInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            if (value.length > 0) {
                if (value.length <= 2) {
                    value = '(' + value;
                } else if (value.length <= 6) {
                    value = '(' + value.substring(0, 2) + ') ' + value.substring(2);
                } else if (value.length <= 10) {
                    value = '(' + value.substring(0, 2) + ') ' + value.substring(2, 6) + '-' + value.substring(6);
                } else {
                    value = '(' + value.substring(0, 2) + ') ' + value.substring(2, 7) + '-' + value.substring(7, 11);
                }
                this.value = value;
            }
        });
    });

    // Confirmação de exclusão automática para links com class 'delete-confirm'
    document.querySelectorAll('.delete-confirm').forEach(element => {
        element.addEventListener('click', function(e) {
            e.preventDefault();
            const url = this.getAttribute('href');
            Swal.fire({
                title: 'Tem certeza?',
                text: "Esta ação não pode ser desfeita!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sim, excluir!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = url;
                }
            });
        });
    });

    // Auto dismiss alerts
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            if (!alert.classList.contains('alert-permanent')) {
                const bsAlert = new bootstrap.Alert(alert);
                setTimeout(() => bsAlert.close(), 5000);
            }
        });
    }, 3000);
});

// Função para mostrar notificações
function showNotification(message, type = 'info') {
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };
    
    const colors = {
        success: '#28a745',
        error: '#dc3545',
        warning: '#ffc107',
        info: '#17a2b8'
    };
    
    Toastify({
        text: message,
        duration: 3000,
        gravity: "bottom",
        position: "right",
        style: {
            background: colors[type],
            borderRadius: '8px',
            padding: '12px 20px'
        },
        className: `notification-${type}`,
        icon: `<i class="fas ${icons[type]} me-2"></i>`
    }).showToast();
}

// Função para confirmar ação
function confirmAction(message, callback) {
    Swal.fire({
        title: message,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Sim, continuar!',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed && typeof callback === 'function') {
            callback();
        }
    });
}

// Função para formatar data
function formatDate(date) {
    const d = new Date(date);
    return d.toLocaleDateString('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Função para validar email
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// Função para gerar relatório
function generateReport(type, period) {
    window.location.href = `${SITE_URL}modules/admin/export-${type}.php?periodo=${period}`;
}

// Função para imprimir
function printElement(elementId) {
    const content = document.getElementById(elementId);
    if (!content) return;
    
    const win = window.open('', '', 'width=800,height=600');
    win.document.write('<html><head><title>Imprimir</title>');
    win.document.write('<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">');
    win.document.write('</head><body>');
    win.document.write(content.innerHTML);
    win.document.write('</body></html>');
    win.document.close();
    win.print();
}

// Função para tema escuro (toggle)
function toggleTheme() {
    const body = document.body;
    body.classList.toggle('dark-theme');
    localStorage.setItem('theme', body.classList.contains('dark-theme') ? 'dark' : 'light');
}

// Carregar tema salvo
document.addEventListener('DOMContentLoaded', function() {
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark') {
        document.body.classList.add('dark-theme');
    }
});

// Função para backup
function backupDatabase() {
    Swal.fire({
        title: 'Realizar Backup?',
        text: 'O backup será salvo no servidor',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sim, fazer backup!',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `${SITE_URL}modules/admin/backup.php`;
        }
    });
}

// Função para upload de imagem com preview
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (!preview) return;
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Função para verificar conflitos de agendamento via AJAX
function checkAgendaConflict(recursoId, data, horaInicio, horaFim) {
    return new Promise((resolve, reject) => {
        fetch(`${SITE_URL}modules/api/check-conflict.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                recurso_id: recursoId,
                data: data,
                hora_inicio: horaInicio,
                hora_fim: horaFim
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.hasConflict) {
                Swal.fire({
                    title: 'Conflito de Horário!',
                    text: data.message,
                    icon: 'warning',
                    confirmButtonColor: '#3085d6'
                });
                resolve(true);
            } else {
                resolve(false);
            }
        })
        .catch(error => {
            reject(error);
        });
    });
}

// Inicializar tooltips
document.addEventListener('DOMContentLoaded', function() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

// Inicializar popovers
document.addEventListener('DOMContentLoaded', function() {
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function(popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
});

// Configurações globais para fetch com CSRF
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

function fetchWithCSRF(url, options = {}) {
    if (!options.headers) options.headers = {};
    options.headers['X-CSRF-TOKEN'] = csrfToken;
    return fetch(url, options);
}
