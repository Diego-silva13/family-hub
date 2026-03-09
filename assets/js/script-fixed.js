/**
 * assets/js/script.js — JavaScript Principal do FamilyHub (VERSÃO CORRIGIDA)
 * ══════════════════════════════════════════════════════════════════════
 * 
 * ✅ CORREÇÃO PRINCIPAL: Todas as funções agora verificam se os elementos
 *    existem antes de tentar acessá-los. Isso evita erros que causam tela branca.
 */

// ★ HELPER — Constrói URL para APIs
function construirURLAPI(endpoint) {
    const base = window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/'));
    return `${window.location.origin}${base}/api/${endpoint}`;
}

// ★ FORMATAR DATA (DD/MM/YYYY) em PT-BR
function formatarData(dataStr) {
    if (!dataStr) return '';
    return new Date(dataStr).toLocaleDateString('pt-BR', { timeZone: 'UTC' });
}

// ★ EXTRAIR APENAS HORA (HH:MM) de uma string
function formatarHora(hora) {
    return hora ? hora.substring(0, 5) : '';
}

// ★ VERIFICAR SE DATA ESTÁ NOS PRÓXIMOS 7 DIAS
function ehProximo7Dias(dataStr) {
    if (!dataStr) return false;
    const hoje   = new Date(); hoje.setUTCHours(0, 0, 0, 0);
    const evento = new Date(dataStr); evento.setUTCHours(0, 0, 0, 0);
    const limite = new Date(hoje); limite.setDate(hoje.getDate() + 7);
    return evento >= hoje && evento <= limite;
}

// ★ CALCULAR QUANTOS DIAS ATÉ EVENTO
function diasFaltando(dataStr) {
    if (!dataStr) return 0;
    const hoje   = new Date(); hoje.setUTCHours(0, 0, 0, 0);
    const evento = new Date(dataStr); evento.setUTCHours(0, 0, 0, 0);
    return Math.ceil((evento - hoje) / (1000 * 60 * 60 * 24));
}

// ══════════════════════════════════════════════════════════
// CARREGAR EVENTOS — SOMENTE SE ELEMENTO EXISTIR
// ══════════════════════════════════════════════════════════
async function carregarEventos() {
    const lista = document.getElementById('lista-atividades');
    if (!lista) {
        console.log('Elemento lista-atividades não encontrado - pulando carregamento');
        return;
    }

    try {
        const res    = await fetch(construirURLAPI('eventos.php?action=listar'), { credentials: 'include' });
        const texto  = await res.text();
        let eventos;

        try { 
            eventos = JSON.parse(texto); 
        } catch (err) { 
            console.error('Erro ao parsear JSON:', err);
            lista.innerHTML = '<p class="text-danger text-center p-4">❌ Erro ao processar dados do servidor.</p>'; 
            return; 
        }

        if (eventos.status === 'erro') { 
            lista.innerHTML = `<p class="text-danger text-center p-4">❌ ${eventos.msg}</p>`; 
            return; 
        }
        
        if (!Array.isArray(eventos)) eventos = [];

        // Atualizar estatísticas SOMENTE se elementos existirem
        const hoje    = new Date(); hoje.setUTCHours(0, 0, 0, 0);
        const limite7 = new Date(hoje); limite7.setDate(hoje.getDate() + 7);
        let countHoje = 0, countSemana = 0;

        eventos.forEach(e => {
            const d = new Date(e.data_evento); d.setUTCHours(0, 0, 0, 0);
            if (d.getTime() === hoje.getTime()) countHoje++;
            if (d >= hoje && d <= limite7) countSemana++;
        });

        const elHoje = document.getElementById('eventos-hoje');
        const elSemana = document.getElementById('eventos-semana');
        const elTotal = document.getElementById('eventos-total');
        
        if (elHoje) elHoje.textContent = countHoje;
        if (elSemana) elSemana.textContent = countSemana;
        if (elTotal) elTotal.textContent = eventos.length;

        if (!eventos.length) { 
            lista.innerHTML = '<p class="text-muted text-center p-4">Nenhuma atividade. Crie uma!</p>'; 
            return; 
        }

        lista.innerHTML = '';
        eventos.slice(0, 5).forEach(ev => {
            const dias   = diasFaltando(ev.data_evento);
            const status = dias === 0 ? '🔴 Hoje!' : dias === 1 ? '🟡 Amanhã' : dias > 1 && dias <= 7 ? `🟢 Em ${dias} dias` : '⚪ Passado';
            const cor    = dias === 0 ? '#EF4444' : dias === 1 ? '#F59E0B' : '#10B981';

            const linha = document.createElement('div');
            linha.className = 'activity-item d-flex justify-content-between align-items-start border-bottom pb-3 mb-3';
            linha.innerHTML = `
                <div class="flex-grow-1">
                    <p class="mb-1 fw-semibold">${ev.titulo}</p>
                    <small class="text-muted">📅 ${formatarData(ev.data_evento)} ${ev.hora_inicio ? '⏰ ' + formatarHora(ev.hora_inicio) : ''}</small>
                </div>
                <span class="badge px-3 py-2" style="background:${cor}20; color:${cor}; font-weight:600;">${status}</span>
            `;
            lista.appendChild(linha);
        });

    } catch (erro) {
        console.error('Erro ao carregar eventos:', erro);
        if (lista) lista.innerHTML = '<p class="text-danger text-center p-4">❌ Erro de conexão com o servidor.</p>';
    }
}

// ══════════════════════════════════════════════════════════
// TOGGLE SIDEBAR MOBILE
// ══════════════════════════════════════════════════════════
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    if (sidebar) {
        sidebar.classList.toggle('active');
    }
}

// ══════════════════════════════════════════════════════════
// INICIALIZAÇÃO QUANDO DOM CARREGAR
// ══════════════════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', function () {
    console.log('DOM Carregado - Iniciando aplicação FamilyHub');

    // ── Botão hambúrguer do menu mobile ──
    const hambBtn = document.getElementById('sidebarCollapse');
    if (hambBtn) {
        hambBtn.addEventListener('click', toggleSidebar);
    }

    // ── Fechar menu ao clicar em link dentro do sidebar ──
    const sidebar = document.querySelector('.sidebar');
    if (sidebar) {
        sidebar.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                sidebar.classList.remove('active');
            });
        });

        // Fechar ao clicar fora do sidebar
        document.addEventListener('click', e => {
            if (sidebar.classList.contains('active') && 
                !sidebar.contains(e.target) && 
                e.target !== hambBtn) {
                sidebar.classList.remove('active');
            }
        });

        // Fechar com ESC
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
        });

        // Fechar ao girar a tela
        window.addEventListener('orientationchange', () => {
            sidebar.classList.remove('active');
        });
    }

    // ── Feedback visual em toque (mobile) ──
    document.querySelectorAll('button, .btn, a.btn').forEach(btn => {
        btn.addEventListener('touchstart', function () {
            this.style.opacity   = '0.85';
            this.style.transform = 'scale(0.98)';
        }, { passive: true });
        
        btn.addEventListener('touchend', function () { 
            this.style.opacity = ''; 
            this.style.transform = ''; 
        }, { passive: true });
        
        btn.addEventListener('touchcancel', function () { 
            this.style.opacity = ''; 
            this.style.transform = ''; 
        }, { passive: true });
    });

    // ── Inputs: scroll para o campo ao focar em mobile ──
    document.querySelectorAll('input, textarea, select').forEach(input => {
        input.addEventListener('focus', function () {
            if (window.innerWidth < 768) {
                setTimeout(() => {
                    this.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 300);
            }
        });
    });

    // ── Detectar suporte a hover (desktop vs mobile) ──
    if (window.matchMedia('(hover: hover)').matches) {
        document.body.classList.add('has-hover');
    }

    // ── Carregar eventos se estivermos em página que precisa ──
    if (document.getElementById('lista-atividades')) {
        carregarEventos();
    }
});

// Prevenir double-tap zoom (iOS) em botões
let _lastTouchEnd = 0;
document.addEventListener('touchend', function (e) {
    const now = Date.now();
    const isInput = e.target.matches('input, textarea, select, [contenteditable]');
    if (!isInput && now - _lastTouchEnd <= 300) {
        e.preventDefault();
    }
    _lastTouchEnd = now;
}, { passive: false });

// Exportar funções globalmente se necessário
window.FamilyHub = {
    construirURLAPI,
    formatarData,
    formatarHora,
    ehProximo7Dias,
    diasFaltando,
    carregarEventos,
    toggleSidebar
};

console.log('FamilyHub JavaScript carregado com sucesso! ✅');
