/**
 * assets/js/script.js — JavaScript Principal do FamilyHub
 * ══════════════════════════════════════════════════
 * Gerencia interações da página, comunicação com APIs e renderização dinâmica.
 * 
 * Funcionalidades principais:
 *  1. Carregar eventos e exibir no dashboard
 *  2. Renderizar calendário interativo mensal
 *  3. Salvar novos eventos
 *  4. Atualizar status de eventos
 *  5. Gerenciar notificações (badge no menu)
 *  6. Verificar eventos próximos
 *  7. Carregar membros para compartilhamento
 * 
 * Padrão: Fetch API + async/await
 * Cors: credentials='include' (manda sessão em cada request)
 * Error handling: Try/catch com feedback ao usuário
 */

/**
 * ★ HELPER — Constrói URL para APIs
 * Funciona mesmo se a aplicação está em subpastas
 * Exemplo: /site/home.php → /site/api/eventos.php
 */
function construirURLAPI(endpoint) {
    const base = window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/'));
    return `${window.location.origin}${base}/api/${endpoint}`;
}

// ★ RETORNAR DATA FORMATADA (DD/MM/YYYY) em PT-BR
// Entrada: "2026-02-20" (ISO)
// Saída: "20/02/2026"
function formatarData(dataStr) {
    return new Date(dataStr).toLocaleDateString('pt-BR', { timeZone: 'UTC' });
}

// ★ EXTRAIR APENAS HORA (HH:MM) de uma string
function formatarHora(hora) {
    return hora ? hora.substring(0, 5) : '';
}

// ★ VERIFICAR SE DATA ESTÁ NOS PRÓXIMOS 7 DIAS
// Retorna true se data >= hoje E data <= hoje + 7 dias
function ehProximo7Dias(dataStr) {
    const hoje   = new Date(); hoje.setUTCHours(0, 0, 0, 0);
    const evento = new Date(dataStr); evento.setUTCHours(0, 0, 0, 0);
    const limite = new Date(hoje); limite.setDate(hoje.getDate() + 7);
    return evento >= hoje && evento <= limite;
}

// ★ CALCULAR QUANTOS DIAS ATÉ EVENTO
// Retorna: 0 = hoje, 1 = amanhã, -1 = ontem
function diasFaltando(dataStr) {
    const hoje   = new Date(); hoje.setUTCHours(0, 0, 0, 0);
    const evento = new Date(dataStr); evento.setUTCHours(0, 0, 0, 0);
    return Math.ceil((evento - hoje) / (1000 * 60 * 60 * 24));
}

// ══════════════════════════════════════════════════════════
// CARREGAR ATIVIDADES RECENTES (bloco #lista-atividades)
// Usado no Dashboard — mostra os 5 eventos mais próximos
// ══════════════════════════════════════════════════════════
async function carregarEventos() {
    const lista = document.getElementById('lista-atividades');
    if (!lista) return;

    try {
        const res    = await fetch(construirURLAPI('eventos.php?action=listar'), { credentials: 'include' });
        const texto  = await res.text();
        let eventos;

        try { eventos = JSON.parse(texto); }
        catch { lista.innerHTML = '<p class="text-danger text-center p-4">❌ Erro ao processar dados do servidor.</p>'; return; }

        if (eventos.status === 'erro') { lista.innerHTML = `<p class="text-danger text-center p-4">❌ ${eventos.msg}</p>`; return; }
        if (!Array.isArray(eventos)) eventos = [];

        // Atualizar cards de estatísticas no topo do dashboard
        const hoje    = new Date(); hoje.setUTCHours(0, 0, 0, 0);
        const limite7 = new Date(hoje); limite7.setDate(hoje.getDate() + 7);
        let countHoje = 0, countSemana = 0;

        eventos.forEach(e => {
            const d = new Date(e.data_evento); d.setUTCHours(0, 0, 0, 0);
            if (d.getTime() === hoje.getTime()) countHoje++;
            if (d >= hoje && d <= limite7) countSemana++;
        });

        document.getElementById('eventos-hoje')?.setAttribute('textContent'.replace('t','t'), countHoje);
        if (document.getElementById('eventos-hoje'))   document.getElementById('eventos-hoje').textContent   = countHoje;
        if (document.getElementById('eventos-semana')) document.getElementById('eventos-semana').textContent = countSemana;
        if (document.getElementById('eventos-total'))  document.getElementById('eventos-total').textContent  = eventos.length;

        if (!eventos.length) { lista.innerHTML = '<p class="text-muted text-center p-4">Nenhuma atividade. Crie uma!</p>'; return; }

        lista.innerHTML = '';
        eventos.slice(0, 5).forEach(ev => {
            const dias   = diasFaltando(ev.data_evento);
            const status = dias === 0 ? '🔴 Hoje!' : dias === 1 ? '🟡 Amanhã' : dias > 1 && dias <= 7 ? `🟢 Em ${dias} dias` : '⚪ Passado';
            const cor    = dias === 0 ? '#EF4444' : dias === 1 ? '#F59E0B' : '#10B981';
            const icone  = { Escola: 'book', Esporte: 'dumbbell', Social: 'smile', 'Saúde': 'heartbeat' }[ev.tipo] ?? 'calendar';

            lista.innerHTML += `
                <div class="activity-item d-flex align-items-center gap-3 p-4 border-bottom" style="background:#fafafa;">
                    <div style="background:${ev.cor_hex||'#3b82f6'};width:60px;height:60px;border-radius:12px;display:flex;align-items:center;justify-content:center;color:white;font-size:1.5rem;flex-shrink:0;">
                        <i class="fas fa-${icone}"></i>
                    </div>
                    <div class="flex-grow-1">
                        <strong class="d-block" style="font-size:1rem;margin-bottom:4px;">${ev.titulo}</strong>
                        <small class="text-muted d-block" style="font-size:.85rem;margin-bottom:6px;">${ev.tipo} • ${formatarData(ev.data_evento)} ${ev.hora_evento ? 'às ' + formatarHora(ev.hora_evento) : ''}</small>
                        <small style="color:${cor};font-weight:600;">${status}</small>
                    </div>
                </div>`;
        });
    } catch (e) {
        console.error('Erro ao carregar eventos:', e);
        lista.innerHTML = '<p class="text-danger text-center p-3">❌ Erro de conexão.</p>';
    }
}

// ══════════════════════════════════════════════════════════
// PRÓXIMOS 7 DIAS (bloco #proximos-7dias no Dashboard)
// ══════════════════════════════════════════════════════════
async function carregarProximos7Dias() {
    const container = document.getElementById('proximos-7dias');
    if (!container) return;

    try {
        const res    = await fetch(construirURLAPI('eventos.php?action=listar'), { credentials: 'include' });
        let eventos  = await res.json();
        if (!Array.isArray(eventos)) eventos = [];

        container.innerHTML = '';
        const filtrados = eventos.filter(e => ehProximo7Dias(e.data_evento));

        if (!filtrados.length) { container.innerHTML = '<p class="text-muted text-center p-4">Nenhum evento nos próximos 7 dias!</p>'; return; }

        filtrados.forEach(ev => {
            const dias       = diasFaltando(ev.data_evento);
            const diaDoMes   = new Date(ev.data_evento).getUTCDate().toString().padStart(2, '0');
            const cor        = dias === 0 ? '#EF4444' : dias === 1 ? '#F59E0B' : '#10B981';
            const statusTxt  = dias === 0 ? 'HOJE!' : dias === 1 ? 'Amanhã' : `Em ${dias} dias`;

            container.innerHTML += `
                <div class="activity-item d-flex gap-3 mb-4 pb-4 p-2" style="border-bottom:1px solid #e5e7eb;background:#fafafa;border-radius:8px;padding-left:16px!important;padding-right:16px!important;">
                    <div style="background:${ev.cor_hex||'#3b82f6'};width:70px;height:70px;border-radius:12px;display:flex;flex-direction:column;align-items:center;justify-content:center;color:white;font-weight:700;font-size:1.8rem;flex-shrink:0;">${diaDoMes}</div>
                    <div class="flex-grow-1">
                        <strong class="d-block" style="font-size:1rem;margin-bottom:4px;">${ev.titulo}</strong>
                        <small class="text-muted d-block" style="font-size:.85rem;margin-bottom:6px;">${ev.tipo} • ${ev.hora_evento ? formatarHora(ev.hora_evento) : 'Sem hora'}</small>
                        <small style="color:${cor};font-weight:600;">📍 ${statusTxt}</small>
                    </div>
                </div>`;
        });

        // Toast de alerta se tem evento hoje
        const hoje = filtrados.filter(e => diasFaltando(e.data_evento) === 0);
        if (hoje.length) mostrarAlerta(`📍 Você tem ${hoje.length} evento(s) HOJE!`);

    } catch (e) {
        console.error('Erro próximos 7 dias:', e);
    }
}

// ══════════════════════════════════════════════════════════
// PRÓXIMOS EVENTOS (bloco #proximos-eventos no Calendário)
// ══════════════════════════════════════════════════════════
async function carregarProximosEventos() {
    const container = document.getElementById('proximos-eventos');
    if (!container) return;

    try {
        const res   = await fetch(construirURLAPI('eventos.php?action=listar'), { credentials: 'include' });
        let eventos = await res.json();
        if (!Array.isArray(eventos)) eventos = [];

        container.innerHTML = '';
        const futuros = eventos.filter(e => diasFaltando(e.data_evento) >= 0);

        if (!futuros.length) { container.innerHTML = '<p class="text-muted text-center p-4">Nenhum evento futuro.</p>'; return; }

        futuros.slice(0, 8).forEach(ev => {
            const icone = { Escola: 'book', Esporte: 'dumbbell', Social: 'smile', 'Saúde': 'heartbeat' }[ev.tipo] ?? 'calendar';
            container.innerHTML += `
                <div class="d-flex gap-3 mb-4 pb-4 p-2" style="border-bottom:1px solid #e5e7eb;background:#fafafa;border-radius:8px;padding-left:16px!important;padding-right:16px!important;">
                    <div style="background:${ev.cor_hex||'#3b82f6'};width:60px;height:60px;border-radius:10px;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:1.4rem;flex-shrink:0;">
                        <i class="fas fa-${icone}"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="mb-1 fw-bold" style="font-size:.95rem;">${ev.titulo}</h6>
                        <p class="small text-muted mb-2" style="font-size:.85rem;">${ev.tipo}</p>
                        <small style="font-weight:600;color:var(--primary-blue);font-size:.85rem;">${formatarData(ev.data_evento)} • ${ev.hora_evento ? formatarHora(ev.hora_evento) : 'Sem hora'}</small>
                    </div>
                </div>`;
        });
    } catch (e) {
        console.error('Erro próximos eventos:', e);
    }
}

// ══════════════════════════════════════════════════════════
// SALVAR EVENTO (submit do form em adicionar.php)
// ══════════════════════════════════════════════════════════
async function salvarEvento(event) {
    event.preventDefault();

    // Determinar o tipo de visibilidade selecionado
    const visibilidadeEl = document.querySelector('input[name="visibilidade"]:checked');
    const visibilidade = visibilidadeEl ? visibilidadeEl.value : 'privado';

    // Coletar membros marcados para compartilhamento
    const membrosSelecionados = [];
    if (visibilidade === 'selecionados') {
        document.querySelectorAll('.membro-compartilhamento:checked').forEach(cb => {
            membrosSelecionados.push(parseInt(cb.value));
        });
        
        // Se escolheu "selecionados" mas não selecionou ninguém, avisar
        if (membrosSelecionados.length === 0) {
            alert('⚠️ Selecione pelo menos um membro!');
            return;
        }
    }

    // Coletar dados do formulário
    const tituloEl = document.getElementById('titulo');
    const dataEl = document.getElementById('data');
    const horaEl = document.getElementById('hora');
    const tipoEl = document.getElementById('tipo');

    if (!tituloEl || !dataEl || !tipoEl) {
        alert('❌ Erro: Formulário incompleto');
        return;
    }

    const dados = {
        titulo: tituloEl.value,
        data:   dataEl.value,
        hora:   horaEl ? horaEl.value : '',
        tipo:   tipoEl.value,
        visibilidade: visibilidade,
        membros: membrosSelecionados,
    };

    if (!dados.titulo.trim()) { 
        alert('⚠️ Preencha o título!'); 
        return; 
    }

    if (!dados.data) { 
        alert('⚠️ Selecione a data!'); 
        return; 
    }

    try {
        const res       = await fetch(construirURLAPI('eventos.php?action=salvar'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify(dados),
        });
        const resultado = await res.json();

        if (resultado.status === 'sucesso') {
            mostrarAlerta('✅ Evento salvo com sucesso!');
            setTimeout(() => window.location.href = 'home.php', 900);
        } else {
            alert('❌ Erro: ' + (resultado.msg || 'Falha ao salvar'));
        }
    } catch (e) {
        console.error('Erro ao salvar:', e);
        alert('❌ Erro de conexão!');
    }
}

// ══════════════════════════════════════════════════════════
// MUDAR STATUS DO EVENTO (calendário interativo)
// ══════════════════════════════════════════════════════════
async function mudarStatusEvento(eventoId, novoStatus) {
    try {
        const res    = await fetch(construirURLAPI('eventos.php?action=atualizar_status'), {
            method: 'POST', credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ evento_id: eventoId, novo_status: novoStatus }),
        });
        const result = await res.json();
        if (result.status === 'sucesso') {
            mostrarAlerta('✅ Status atualizado!');
            if (document.getElementById('calendar-grid')) montarCalendario();
        } else {
            mostrarAlerta('❌ Erro: ' + (result.msg || ''));
        }
    } catch (e) { mostrarAlerta('❌ Erro na requisição'); }
}

// ══════════════════════════════════════════════════════════
// DELETAR EVENTO (calendário interativo)
// ══════════════════════════════════════════════════════════
async function deletarEvento(eventoId) {
    try {
        const res    = await fetch(construirURLAPI('eventos.php?action=deletar'), {
            method: 'POST', credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ evento_id: eventoId }),
        });
        const result = await res.json();
        if (result.status === 'sucesso') {
            mostrarAlerta('✅ Evento deletado!');
            setTimeout(() => window.location.reload(), 500);
        } else {
            mostrarAlerta('❌ Erro: ' + (result.msg || ''));
        }
    } catch (e) { mostrarAlerta('❌ Erro na requisição'); }
}

// ══════════════════════════════════════════════════════════
// CARREGAR MEMBROS para o seletor de compartilhamento
// (Usado em adicionar.php para escolher quem vê o evento)
// ══════════════════════════════════════════════════════════
async function carregarMembrosParaCompartilhamento() {
    const container = document.getElementById('membros-lista');
    if (!container) return;

    try {
        const res     = await fetch(construirURLAPI('membros.php?action=listar'), { credentials: 'include' });
        const membros = await res.json();

        if (!Array.isArray(membros) || !membros.length) {
            container.innerHTML = '<p class="text-muted text-center py-2" style="font-size:.9rem;">Nenhum membro disponível</p>';
            return;
        }

        const icones = { Pai: '👨‍💼', Mãe: '👩‍💼', Filho: '👦', Filha: '👧' };
        let html = '';

        membros.forEach(m => {
            const icone = icones[m.papel] ?? '👤';
            html += `
                <div style="display:flex;align-items:center;gap:10px;padding:10px 8px;border-bottom:1px solid #e5e7eb;">
                    <input type="checkbox" value="${m.id}" class="membro-compartilhamento form-check-input" id="membro-${m.id}" style="width:20px;height:20px;cursor:pointer;">
                    <label for="membro-${m.id}" style="cursor:pointer;margin:0;flex-grow:1;display:flex;align-items:center;gap:8px;">
                        <span style="font-size:1.3rem;">${icone}</span>
                        <div>
                            <strong style="display:block;">${m.nome}</strong>
                            <small style="color:#999;">${m.papel}</small>
                        </div>
                    </label>
                </div>`;
        });
        container.innerHTML = html;

        // Adicionar event listener para visibilidade
        const radioBotoes = document.querySelectorAll('input[name="visibilidade"]');
        radioBotoes.forEach(radio => {
            radio.addEventListener('change', function() {
                container.style.display = this.value === 'selecionados' ? 'block' : 'none';
            });
        });
        
        // Inicializar estado da visibilidade baseado no selecionado
        const visibilidadeSelecionada = document.querySelector('input[name="visibilidade"]:checked');
        if (visibilidadeSelecionada) {
            container.style.display = visibilidadeSelecionada.value === 'selecionados' ? 'block' : 'none';
        }
    } catch (e) {
        console.error('Erro ao carregar membros:', e);
        container.innerHTML = '<p class="text-danger py-2" style="font-size:.9rem;">❌ Erro ao carregar membros</p>';
    }
}

// ══════════════════════════════════════════════════════════
// BADGE DE NOTIFICAÇÕES no menu lateral
// Atualiza o contador a cada 15 segundos
// ══════════════════════════════════════════════════════════
async function atualizarBadgeNotificacoes() {
    try {
        const res          = await fetch(construirURLAPI('notificacoes.php?action=listar'), { credentials: 'include' });
        const notificacoes = await res.json();
        const naoLidas     = Array.isArray(notificacoes) ? notificacoes.filter(n => !n.lida).length : 0;
        const badge        = document.getElementById('badge-notif');

        if (badge) {
            badge.textContent     = naoLidas;
            badge.style.display   = naoLidas > 0 ? 'inline-block' : 'none';
        }

        // Aproveitar a lista para checar eventos próximos
        verificarEventosProximos(notificacoes);
    } catch (e) {
        console.error('Erro ao atualizar badge:', e);
    }
}

// ══════════════════════════════════════════════════════════
// VERIFICAR EVENTOS PRÓXIMOS
// Gera notificações automáticas para eventos de hoje/amanhã
// que ainda não foram notificados
// ══════════════════════════════════════════════════════════
function verificarEventosProximos(notificacoes) {
    fetch(construirURLAPI('eventos.php?action=listar'), { credentials: 'include' })
        .then(r => r.json())
        .then(eventos => {
            if (!Array.isArray(eventos)) return;

            eventos.forEach(ev => {
                const dias = diasFaltando(ev.data_evento);

                // Notificar apenas eventos de hoje ou amanhã que ainda não foram notificados
                if ((dias === 0 || dias === 1) && !notificacoes.some(n => n.referencia_id == ev.id && n.tipo === 'evento_proximo')) {
                    const titulo   = dias === 0 ? `${ev.titulo} — HOJE!` : `${ev.titulo} — Amanhã`;
                    const descricao = `Não esqueça: ${ev.titulo}${ev.hora_evento ? ' às ' + ev.hora_evento : ''}`;

                    // Registrar notificação no banco
                    fetch(construirURLAPI('notificacoes.php?action=registrar'), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'include',
                        body: JSON.stringify({ tipo: 'evento_proximo', titulo, descricao, referencia_id: ev.id }),
                    });

                    mostrarAlerta(`⏰ ${titulo}`);
                }
            });
        })
        .catch(e => console.error('Erro verificar eventos próximos:', e));
}

// ★ TOAST (Notficação flutuante)
// Exibe mensagem por 3 segundos e desaparece
// Exemplo: mostrarAlerta('✅ Evento salvo com sucesso!')
function mostrarAlerta(mensagem) {
    const html = `
        <div style="position:fixed;top:20px;right:20px;background:linear-gradient(135deg,var(--primary-blue),var(--accent-green));color:white;padding:16px 24px;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,.2);z-index:9999;animation:slideInRight .3s ease-out;font-weight:500;" id="alerta-toast">
            ${mensagem}
        </div>
        <style>
            @keyframes slideInRight  { from{transform:translateX(400px);opacity:0} to{transform:translateX(0);opacity:1} }
            @keyframes slideOutRight { from{transform:translateX(0);opacity:1}     to{transform:translateX(400px);opacity:0} }
        </style>`;

    document.body.insertAdjacentHTML('beforeend', html);

    // Remover depois de 3 segundos
    setTimeout(() => {
        const el = document.getElementById('alerta-toast');
        if (el) {
            el.style.animation = 'slideOutRight .3s ease-out';
            setTimeout(() => el.remove(), 300);
        }
    }, 3000);
}

// ══════════════════════════════════════════════════════════
// CALENDÁRIO INTERATIVO
// Renderiza um grid mensal com eventos e feriados nacionais.
// Permite clicar em dias/eventos para ações rápidas.
// ══════════════════════════════════════════════════════════
function montarCalendario() {
    const grid = document.getElementById('calendar-grid');
    if (!grid) return;

    let hoje = new Date(), mes = hoje.getMonth(), ano = hoje.getFullYear();

    const elMes  = document.getElementById('calendar-month');
    const btnPrev  = document.getElementById('prev-month');
    const btnNext  = document.getElementById('next-month');
    const btnToday = document.getElementById('today-btn');

    // Atualiza o título "Janeiro 2026" etc.
    function atualizarTitulo() {
        if (!elMes) return;
        const nomeMes = new Date(ano, mes, 1).toLocaleString('pt-BR', { month: 'long' });
        elMes.textContent = `${nomeMes.charAt(0).toUpperCase() + nomeMes.slice(1)} ${ano}`;
    }

    // Retorna objeto { 'YYYY-MM-DD': 'Nome do Feriado' } para o ano dado
    // Calcula Páscoa (algoritmo de Meeus) e feriados móveis derivados
    function getFeriados(year) {
        const pad = n => n.toString().padStart(2, '0');
        const feriados = {
            [`${year}-01-01`]: 'Confraternização',
            [`${year}-04-21`]: 'Tiradentes',
            [`${year}-05-01`]: 'Dia do Trabalho',
            [`${year}-09-07`]: 'Independência',
            [`${year}-10-12`]: 'N. Sra. Aparecida',
            [`${year}-11-02`]: 'Finados',
            [`${year}-11-15`]: 'Proclamação',
            [`${year}-12-25`]: 'Natal',
        };

        // Algoritmo de Meeus para calcular a Páscoa
        const a = year % 19, b = Math.floor(year/100), c = year % 100;
        const d = Math.floor(b/4), e = b % 4, f = Math.floor((b+8)/25);
        const g = Math.floor((b-f+1)/3), h = (19*a+b-d-g+15) % 30;
        const i = Math.floor(c/4), k = c % 4, l = (32+2*e+2*i-h-k) % 7;
        const m = Math.floor((a+11*h+22*l)/451);
        const easterMonth = Math.floor((h+l-7*m+114)/31);
        const easterDay   = ((h+l-7*m+114) % 31) + 1;
        const pascoa      = new Date(year, easterMonth-1, easterDay);

        // Formata Data para chave do objeto
        const fmt = d => `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}`;

        const sextaSanta = new Date(pascoa); sextaSanta.setDate(pascoa.getDate() - 2);
        const carnaval   = new Date(pascoa); carnaval.setDate(pascoa.getDate() - 47);
        const corpus     = new Date(pascoa); corpus.setDate(pascoa.getDate() + 60);

        feriados[fmt(sextaSanta)] = 'Sexta-Feira Santa';
        feriados[fmt(carnaval)]   = 'Carnaval';
        feriados[fmt(corpus)]     = 'Corpus Christi';

        return feriados;
    }

    // Busca eventos da API e renderiza o grid do mês
    function carregarERenderizar(m, a) {
        fetch(construirURLAPI('eventos.php?action=listar'), { credentials: 'include' })
            .then(r => r.json())
            .then(eventos => {
                // Agrupar eventos por dia (chave: YYYY-MM-DD)
                const mapa = {};
                if (Array.isArray(eventos)) {
                    eventos.forEach(ev => {
                        const dia = ev.data_evento.substring(0, 10);
                        if (!mapa[dia]) mapa[dia] = [];
                        mapa[dia].push(ev);
                    });
                }
                renderGrid(m, a, mapa);
            })
            .catch(() => renderGrid(m, a, {}));
    }

    // Renderiza o HTML do grid com dias, feriados e eventos
    function renderGrid(m, a, mapaEventos) {
        grid.innerHTML = '';

        // Cabeçalhos da semana (começando na segunda-feira)
        ['Seg','Ter','Qua','Qui','Sex','Sáb','Dom'].forEach(d => {
            const h = document.createElement('div');
            h.className = 'cal-header'; h.textContent = d;
            grid.appendChild(h);
        });

        const primeiro   = new Date(a, m, 1);
        const ultimoDia  = new Date(a, m+1, 0).getDate();
        const inicioGrid = (primeiro.getDay() + 6) % 7; // Ajuste: JS getDay 0=Dom → nossa Seg=0

        // Células vazias antes do primeiro dia do mês
        for (let i = 0; i < inicioGrid; i++) {
            const empty = document.createElement('div'); empty.style.minHeight = '40px';
            grid.appendChild(empty);
        }

        const hojeStr   = new Date().toISOString().substring(0, 10);
        const feriados  = getFeriados(a);

        for (let dia = 1; dia <= ultimoDia; dia++) {
            const dataStr = `${a}-${String(m+1).padStart(2,'0')}-${String(dia).padStart(2,'0')}`;
            const cel     = document.createElement('div');
            cel.className = 'calendar-day';
            if (dataStr === hojeStr) cel.classList.add('today');
            cel.style.cursor = 'pointer';

            // Número do dia
            const num = document.createElement('div');
            num.style.cssText = 'font-weight:700;margin-bottom:6px;';
            num.textContent   = dia;
            cel.appendChild(num);

            // Badge de feriado (se houver)
            if (feriados[dataStr]) {
                const badge = document.createElement('div');
                badge.textContent = feriados[dataStr];
                badge.style.cssText = 'background:#ffe4e6;color:#b91c1c;padding:2px 6px;border-radius:6px;font-size:.75rem;display:inline-block;margin-bottom:6px;';
                cel.appendChild(badge);
            }

            // Lista de eventos do dia (máximo 3 visíveis)
            const evList = document.createElement('div');
            evList.style.cssText = 'font-size:.85rem;color:#444;display:flex;flex-direction:column;gap:6px;';
            const eventosDia = mapaEventos[dataStr] || [];

            eventosDia.slice(0, 3).forEach(ev => {
                const item = document.createElement('div');
                item.className  = 'cal-event-item';
                item.textContent = (ev.hora_evento ? ev.hora_evento.substring(0,5) + ' — ' : '') + ev.titulo;
                // Ao clicar no evento, abre painel com detalhes e ações
                item.addEventListener('click', e => { e.stopPropagation(); abrirPainelDia(dataStr, ev); });
                evList.appendChild(item);
            });

            // Indicar se há mais eventos além dos 3 exibidos
            if (eventosDia.length > 3) {
                const mais = document.createElement('div');
                mais.textContent = `+${eventosDia.length - 3} mais`;
                mais.style.cssText = 'font-size:.8rem;color:#888;';
                evList.appendChild(mais);
            }
            cel.appendChild(evList);

            // Hover sutil
            cel.addEventListener('mouseenter', () => { cel.style.transform='scale(1.02)'; cel.style.boxShadow='0 6px 18px rgba(0,0,0,.06)'; });
            cel.addEventListener('mouseleave', () => { cel.style.transform=''; cel.style.boxShadow=''; });
            // Clique no dia abre painel sem evento específico (lista todos do dia)
            cel.addEventListener('click', () => abrirPainelDia(dataStr, null));

            grid.appendChild(cel);
        }
    }

    // Modal que abre ao clicar em um dia ou evento do calendário
    function abrirPainelDia(dataStr, evento) {
        document.getElementById('cal-modal')?.remove();

        const modal = document.createElement('div');
        modal.id = 'cal-modal';
        modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.4);display:flex;align-items:center;justify-content:center;z-index:9999;';

        const card = document.createElement('div');
        card.style.cssText = 'width:740px;max-width:95%;background:#fff;border-radius:10px;padding:20px;box-shadow:0 12px 40px rgba(0,0,0,.12);';

        const title = document.createElement('h4');
        title.textContent = `Data: ${dataStr}`;
        card.appendChild(title);

        const wrap = document.createElement('div');
        wrap.style.cssText = 'display:flex;gap:20px;';

        const left = document.createElement('div');
        left.style.flex = '1';

        if (evento) {
            // Exibe detalhes do evento específico com botões de ação
            left.innerHTML = `<p><strong>${evento.titulo}</strong></p><p>${evento.tipo} ${evento.hora_evento ? '• ' + evento.hora_evento : ''}</p><p>${evento.descricao || ''}</p>`;

            const btns = document.createElement('div');
            btns.style.cssText = 'display:flex;flex-direction:column;gap:8px;';

            const acoes = [
                ['btn-primary',      'Editar',            () => window.location.href = `adicionar.php?editar=${evento.id}`],
                ['btn-success',      '✅ Feito',           () => { mudarStatusEvento(evento.id, 'feito');    modal.remove(); }],
                ['btn-warning',      '⏸ Adiar',           () => { mudarStatusEvento(evento.id, 'adiado');   modal.remove(); }],
                ['btn-danger',       '❌ Cancelar',        () => { mudarStatusEvento(evento.id, 'cancelado'); modal.remove(); }],
                ['btn-outline-danger','🗑️ Deletar',       () => { if(confirm('Deletar?')) { deletarEvento(evento.id); modal.remove(); } }],
            ];
            acoes.forEach(([cls, txt, fn]) => {
                const b = document.createElement('button');
                b.className = `btn ${cls}`; b.textContent = txt;
                b.addEventListener('click', fn);
                btns.appendChild(b);
            });
            left.appendChild(btns);
        } else {
            // Sem evento: lista todos os eventos do dia com opção de adicionar
            const listaDia = document.createElement('div');
            listaDia.id = 'lista-dia';
            listaDia.innerHTML = '<p class="text-muted">Carregando...</p>';
            left.appendChild(listaDia);

            const btnAdd = document.createElement('button');
            btnAdd.className = 'btn btn-success';
            btnAdd.textContent = '+ Adicionar evento neste dia';
            btnAdd.addEventListener('click', () => window.location.href = `adicionar.php?data=${dataStr}`);
            left.appendChild(btnAdd);

            // Buscar eventos do dia para listar
            fetch(construirURLAPI('eventos.php?action=listar'), { credentials: 'include' })
                .then(r => r.json())
                .then(todos => {
                    const ld = document.getElementById('lista-dia');
                    if (!ld) return;
                    const filtrados = Array.isArray(todos) ? todos.filter(e => e.data_evento.startsWith(dataStr)) : [];

                    if (!filtrados.length) { ld.innerHTML = '<p class="text-muted">Nenhum evento neste dia.</p>'; return; }

                    ld.innerHTML = '';
                    filtrados.forEach(ev => {
                        const row = document.createElement('div');
                        row.style.cssText = 'display:flex;justify-content:space-between;align-items:center;padding:6px 0;';
                        row.innerHTML = `<div><strong>${ev.titulo}</strong><br><small>${ev.hora_evento ? ev.hora_evento.substring(0,5) : ''} ${ev.tipo}</small></div>`;

                        const acts = document.createElement('div');
                        acts.style.cssText = 'display:flex;gap:6px;';
                        const bEdit = document.createElement('button'); bEdit.className='btn btn-sm btn-primary';   bEdit.textContent='Editar';   bEdit.onclick=() => window.location.href=`adicionar.php?editar=${ev.id}`;
                        const bDel  = document.createElement('button'); bDel.className='btn btn-sm btn-outline-danger'; bDel.textContent='Deletar'; bDel.onclick=() => { if(confirm('Deletar?')) { deletarEvento(ev.id); modal.remove(); } };
                        acts.appendChild(bEdit); acts.appendChild(bDel);
                        row.appendChild(acts);
                        ld.appendChild(row);
                    });
                });
        }

        const right = document.createElement('div');
        right.style.cssText = 'width:240px;flex:0 0 240px;';
        right.innerHTML = '<p class="text-muted">Ações rápidas</p>';

        const fechar = document.createElement('button');
        fechar.className = 'btn btn-sm btn-outline-secondary';
        fechar.textContent = 'Fechar';
        fechar.addEventListener('click', () => modal.remove());

        wrap.appendChild(left); wrap.appendChild(right);
        card.appendChild(wrap);
        card.appendChild(document.createElement('hr'));
        card.appendChild(fechar);
        modal.appendChild(card);
        document.body.appendChild(modal);
    }

    // Navegação entre meses
    btnPrev.addEventListener('click', () => { if (--mes < 0)  { mes = 11; ano--; } atualizarTitulo(); carregarERenderizar(mes, ano); });
    btnNext.addEventListener('click', () => { if (++mes > 11) { mes = 0;  ano++; } atualizarTitulo(); carregarERenderizar(mes, ano); });
    btnToday.addEventListener('click', () => { const n=new Date(); mes=n.getMonth(); ano=n.getFullYear(); atualizarTitulo(); carregarERenderizar(mes, ano); });

    atualizarTitulo();
    carregarERenderizar(mes, ano);
}

// ══════════════════════════════════════════════════════════
// INICIALIZAÇÃO — executado quando o DOM está pronto
// ══════════════════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', () => {
    // Carregar dados nas páginas que precisam
    carregarEventos();
    carregarProximos7Dias();
    carregarProximosEventos();
    carregarMembrosParaCompartilhamento();
    atualizarBadgeNotificacoes();

    // Atualiza badge de notificações a cada 15 segundos
    setInterval(atualizarBadgeNotificacoes, 15000);

    // Inicializar calendário (se estiver na página do calendário)
    if (document.getElementById('calendar-grid')) montarCalendario();

    // Botão de toggle do menu mobile
    document.getElementById('sidebarCollapse')?.addEventListener('click', () => {
        document.querySelector('.sidebar')?.classList.toggle('active');
    });

    // Vincular submit do form de adicionar evento
    document.getElementById('form-adicionar')?.addEventListener('submit', salvarEvento);
});

// ══════════════════════════════════════════════════════════
// MOBILE — funcionalidades de toque e acessibilidade
// (integrado de mobile.js — não há mais arquivo separado)
// ══════════════════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', function () {

    // ── Fechar menu ao clicar em link dentro do sidebar ──
    const sidebar  = document.querySelector('.sidebar');
    const hambBtn  = document.getElementById('sidebarCollapse');

    if (sidebar) {
        // Fechar ao clicar em qualquer link do menu
        sidebar.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => sidebar.classList.remove('active'));
        });

        // Fechar ao clicar fora do sidebar
        document.addEventListener('click', e => {
            if (!sidebar.contains(e.target) && e.target !== hambBtn) {
                sidebar.classList.remove('active');
            }
        });

        // Fechar com ESC
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') sidebar.classList.remove('active');
        });

        // Fechar ao girar a tela
        window.addEventListener('orientationchange', () => sidebar.classList.remove('active'));
    }

    // ── Feedback visual em toque (mobile) ──
    document.querySelectorAll('button, .btn, a.btn').forEach(btn => {
        btn.addEventListener('touchstart', function () {
            this.style.opacity   = '0.85';
            this.style.transform = 'scale(0.98)';
        });
        btn.addEventListener('touchend',   function () { this.style.opacity = ''; this.style.transform = ''; });
        btn.addEventListener('touchcancel',function () { this.style.opacity = ''; this.style.transform = ''; });
    });

    // ── Inputs: scroll para o campo ao focar em mobile ──
    document.querySelectorAll('input, textarea, select').forEach(input => {
        input.addEventListener('focus', function () {
            if (window.innerWidth < 768) {
                setTimeout(() => this.scrollIntoView({ behavior: 'smooth', block: 'center' }), 300);
            }
        });
    });

    // ── Detectar suporte a hover (desktop vs mobile) ──
    if (window.matchMedia('(hover: hover)').matches) {
        document.body.classList.add('has-hover');
    }
});

// Prevenir double-tap zoom (iOS) em botões
let _lastTouchEnd = 0;
document.addEventListener('touchend', function (e) {
    const now = Date.now();
    const isInput = e.target.matches('input, textarea, select, [contenteditable]');
    if (!isInput && now - _lastTouchEnd <= 300) e.preventDefault();
    _lastTouchEnd = now;
}, false);
