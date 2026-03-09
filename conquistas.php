<?php
/**
 * conquistas.php — Gamificação e Recompensas
 */
session_start();
if (!isset($_SESSION['usuario_id'])) { header("Location: login.php"); exit; }
if (!isset($_SESSION['membro_id'])) { header("Location: quem_e_voce.php"); exit; }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <title>Conquistas - FamilyHub</title>
    <?php include 'includes/head.php'; ?>
    <style>
        .badge-card {
            background: #fff; border-radius: 16px; padding: 22px; text-align: center;
            box-shadow: 0 2px 12px rgba(0,0,0,.08); transition: transform .2s;
            border: 2px solid transparent; position: relative; overflow: hidden;
        }
        .badge-card:hover { transform: translateY(-4px); }
        .badge-card.conquistado { border-color: #10B981; background: linear-gradient(135deg,#ecfdf5,#fff); }
        .badge-card.bloqueado { opacity: .55; filter: grayscale(.7); }
        .badge-icon { font-size: 48px; margin-bottom: 10px; display: block; }
        .badge-name { font-weight: 700; font-size: 14px; }
        .badge-desc { font-size: 12px; color: #6b7280; }
        .xp-bar-bg { background: #e5e7eb; border-radius: 20px; height: 16px; overflow: hidden; }
        .xp-bar    { height: 16px; border-radius: 20px; background: linear-gradient(90deg,#2563EB,#10B981); transition: width 1s ease; }
        .level-badge { background: linear-gradient(135deg,#fbbf24,#f59e0b); color:#fff; padding:6px 18px; border-radius:20px; font-weight:800; font-size:14px; }
        .ranking-item { display:flex; align-items:center; gap:12px; padding:14px 0; border-bottom:1px solid #f3f4f6; }
        .rank-pos { font-size:18px; font-weight:800; color:#2563EB; width:28px; }
        .check-btn { background:#10B981; color:#fff; border:none; border-radius:8px; padding:5px 12px; font-size:12px; cursor:pointer; }
        .check-btn:disabled { background:#d1fae5; color:#6b7280; cursor:default; }
        .confetti-container { position:fixed; top:0; left:0; width:100%; height:100%; pointer-events:none; z-index:9999; }
        .tab-btn { border: 2px solid #e5e7eb; border-radius: 10px; padding: 8px 18px; background: #fff; cursor: pointer; font-weight:600; font-size:14px; transition:.2s; }
        .tab-btn.active { border-color:#2563EB; background:#2563EB; color:#fff; }
        .season-card { background: linear-gradient(135deg,#667eea,#764ba2); color:#fff; border-radius:16px; padding:24px; }
    </style>
</head>
<body>
<div class="d-flex-wrapper">
    <?php include 'includes/menu.php'; ?>
    <div class="content-area">
        <button class="btn btn-primary d-md-none mb-3" id="sidebarCollapse">☬ Menu</button>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold">🏆 Conquistas & Recompensas</h3>
                <p class="text-muted">Ganhe XP organizando a agenda da família!</p>
            </div>
            <div id="nivel-badge" class="level-badge">⭐ Nível 1</div>
        </div>

        <!-- Card de XP -->
        <div class="card-custom mb-4" style="background:linear-gradient(135deg,#1e3a8a,#2563EB); color:#fff;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <div class="small opacity-75">Seu progresso</div>
                    <h4 class="fw-bold mb-0" id="xp-atual">0 XP</h4>
                </div>
                <div class="text-end">
                    <div class="small opacity-75">Próximo nível</div>
                    <div class="fw-bold" id="xp-proximo">100 XP</div>
                </div>
            </div>
            <div class="xp-bar-bg">
                <div class="xp-bar" id="barra-xp" style="width:0%"></div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="d-flex gap-2 mb-4 flex-wrap">
            <button class="tab-btn active" onclick="mostrarTab('conquistas', this)">🏅 Conquistas</button>
            <button class="tab-btn" onclick="mostrarTab('ranking', this)">👑 Ranking</button>
            <button class="tab-btn" onclick="mostrarTab('desafios', this)">🎯 Desafios</button>
        </div>

        <!-- Tab Conquistas -->
        <div id="tab-conquistas">
            <div class="row" id="grid-conquistas"></div>
        </div>

        <!-- Tab Ranking -->
        <div id="tab-ranking" style="display:none">
            <div class="card-custom">
                <h5 class="fw-bold mb-3">👑 Ranking da Família</h5>
                <div id="lista-ranking"></div>
            </div>
        </div>

        <!-- Tab Desafios -->
        <div id="tab-desafios" style="display:none">
            <div class="season-card mb-4">
                <h5 class="fw-bold">🌟 Desafio da Semana</h5>
                <p class="mb-1 opacity-90">Cadastre 3 eventos esta semana</p>
                <div class="d-flex align-items-center gap-3 mt-2">
                    <div style="flex:1; background:rgba(255,255,255,.2); border-radius:10px; height:10px;">
                        <div id="barra-desafio" style="height:10px; background:#fff; border-radius:10px; width:0%; transition:width 1s;"></div>
                    </div>
                    <span class="fw-bold" id="progresso-desafio">0/3</span>
                </div>
                <div class="mt-2 small opacity-75">Recompensa: +50 XP 🎁</div>
            </div>
            <div class="row" id="lista-desafios"></div>
        </div>

    </div>
</div>

<!-- Confetti container -->
<div class="confetti-container" id="confetti"></div>

<script>
const CONQUISTAS_DEF = [
    { id:'primeiro_evento', icone:'🎉', nome:'Primeiro Passo', desc:'Crie seu primeiro evento', xp:10, meta:1, tipo:'eventos' },
    { id:'cinco_eventos',   icone:'📅', nome:'Organizador',   desc:'Crie 5 eventos',           xp:25, meta:5, tipo:'eventos' },
    { id:'dez_eventos',     icone:'🗓️', nome:'Planejador',    desc:'Crie 10 eventos',          xp:50, meta:10, tipo:'eventos' },
    { id:'vinte_eventos',   icone:'📊', nome:'Mestre do Tempo', desc:'Crie 20 eventos',        xp:100, meta:20, tipo:'eventos' },
    { id:'escola',          icone:'📚', nome:'Estudioso',     desc:'5 eventos de Escola',       xp:30, meta:5, tipo:'tipo_Escola' },
    { id:'esporte',         icone:'⚽', nome:'Atleta',        desc:'5 eventos de Esporte',      xp:30, meta:5, tipo:'tipo_Esporte' },
    { id:'saude',           icone:'🏥', nome:'Cuidador',      desc:'3 eventos de Saúde',        xp:40, meta:3, tipo:'tipo_Saúde' },
    { id:'social',          icone:'🎈', nome:'Social Guru',   desc:'5 eventos Sociais',         xp:30, meta:5, tipo:'tipo_Social' },
    { id:'login_7',         icone:'🔥', nome:'Dedicado',      desc:'Entre por 7 dias seguidos', xp:50, meta:7, tipo:'logins' },
    { id:'familia_unida',   icone:'👨‍👩‍👧‍👦', nome:'Família Unida', desc:'Compartilhe 3 eventos com a família', xp:40, meta:3, tipo:'compartilhados' },
    { id:'madrugador',      icone:'🌅', nome:'Madrugador',    desc:'Cadastre um evento antes das 8h', xp:20, meta:1, tipo:'especial' },
    { id:'level5',          icone:'🌟', nome:'Superstar',     desc:'Alcance o nível 5',         xp:100, meta:5, tipo:'nivel' },
];

const DESAFIOS_DEF = [
    { icone:'📅', titulo:'Agenda Cheia', desc:'Cadastre 3 eventos nesta semana', xp:50, meta:3, tipo:'eventos_semana' },
    { icone:'🌈', titulo:'Variedade',    desc:'Um evento de cada tipo (4 categorias)', xp:60, meta:4, tipo:'categorias' },
    { icone:'👨‍👩‍👧', titulo:'Em Família',  desc:'Compartilhe 2 eventos com membros', xp:40, meta:2, tipo:'compartilhar' },
    { icone:'⚡', titulo:'Rapid Fire',   desc:'Crie 2 eventos em um dia', xp:35, meta:2, tipo:'mesmo_dia' },
];

function calcularNivel(xp) {
    const niveis = [0,100,250,500,900,1500,2500];
    let nivel = 1;
    for(let i=0;i<niveis.length;i++) { if(xp >= niveis[i]) nivel = i+1; }
    const xpAtual = niveis[nivel-1] || 0;
    const xpProx = niveis[nivel] || xpAtual + 500;
    return { nivel, xpAtual, xpProx, pct: Math.min(100, Math.round(((xp-xpAtual)/(xpProx-xpAtual))*100)) };
}

function atualizarXP(xp) {
    const info = calcularNivel(xp);
    document.getElementById('xp-atual').textContent = xp + ' XP';
    document.getElementById('xp-proximo').textContent = info.xpProx + ' XP';
    document.getElementById('barra-xp').style.width = info.pct + '%';
    document.getElementById('nivel-badge').textContent = '⭐ Nível ' + info.nivel;
}

function renderConquistas(eventos) {
    const contagemTipo = {};
    eventos.forEach(e => { contagemTipo[e.tipo] = (contagemTipo[e.tipo]||0)+1; });
    const totalXP_conquistado = parseInt(localStorage.getItem('fh_xp') || '0');

    let xpTotal = 0;
    let html = '';

    CONQUISTAS_DEF.forEach(c => {
        let progresso = 0;
        if (c.tipo === 'eventos') progresso = eventos.length;
        else if (c.tipo.startsWith('tipo_')) progresso = contagemTipo[c.tipo.replace('tipo_','')]||0;
        else if (c.tipo === 'nivel') { progresso = calcularNivel(totalXP_conquistado).nivel; }
        else progresso = 0;

        const conquistado = progresso >= c.meta;
        if (conquistado) xpTotal += c.xp;
        const pct = Math.min(100, Math.round((progresso/c.meta)*100));

        html += `
        <div class="col-6 col-md-4 col-lg-3 mb-3">
            <div class="badge-card ${conquistado ? 'conquistado' : 'bloqueado'}">
                ${conquistado ? '<div style="position:absolute;top:8px;right:8px;font-size:16px;">✅</div>' : ''}
                <span class="badge-icon">${c.icone}</span>
                <div class="badge-name">${c.nome}</div>
                <div class="badge-desc mb-2">${c.desc}</div>
                <div style="background:#f3f4f6;border-radius:6px;height:6px;margin-bottom:6px;">
                    <div style="width:${pct}%;height:6px;border-radius:6px;background:${conquistado?'#10B981':'#2563EB'};"></div>
                </div>
                <div class="small text-muted">${progresso}/${c.meta} · +${c.xp} XP</div>
            </div>
        </div>`;
    });

    document.getElementById('grid-conquistas').innerHTML = html;
    atualizarXP(xpTotal);
    localStorage.setItem('fh_xp', xpTotal);
}

function renderRanking(eventos) {
    const membrosXP = {};
    eventos.forEach(e => {
        const m = e.membro_nome || e.criado_por || 'Família';
        membrosXP[m] = (membrosXP[m]||0) + 10;
    });

    const sorted = Object.entries(membrosXP).sort((a,b)=>b[1]-a[1]);
    const emojis = ['🥇','🥈','🥉','4️⃣','5️⃣'];

    let html = '';
    if (!sorted.length) { html = '<p class="text-muted text-center py-3">Ainda sem eventos cadastrados.</p>'; }
    sorted.forEach(([nome,xp],i) => {
        html += `
        <div class="ranking-item">
            <div class="rank-pos">${emojis[i]||'#'+(i+1)}</div>
            <div class="flex-grow-1">
                <div class="fw-bold">${nome}</div>
                <div class="small text-muted">${xp} XP acumulados</div>
            </div>
            <div>
                <div class="xp-bar-bg" style="width:100px">
                    <div class="xp-bar" style="width:${Math.min(100,xp)}%;height:10px;"></div>
                </div>
            </div>
        </div>`;
    });
    document.getElementById('lista-ranking').innerHTML = html;
}

function renderDesafios(eventos) {
    const hoje = new Date(); hoje.setHours(0,0,0,0);
    const fimSemana = new Date(hoje); fimSemana.setDate(fimSemana.getDate()+7);
    const eventosSemana = eventos.filter(e => { const d=new Date(e.data_evento+'T00:00:00'); return d>=hoje && d<=fimSemana; });
    const prog = Math.min(3, eventosSemana.length);
    document.getElementById('barra-desafio').style.width = Math.round((prog/3)*100) + '%';
    document.getElementById('progresso-desafio').textContent = prog + '/3';

    const tipos = new Set(eventos.map(e=>e.tipo));
    const progressos = [eventosSemana.length, tipos.size, 0, 0];
    const metas = [3,4,2,2];

    let html = '';
    DESAFIOS_DEF.forEach((d,i) => {
        const p = progressos[i]; const m = metas[i];
        const ok = p >= m;
        const pct = Math.min(100, Math.round((p/m)*100));
        html += `
        <div class="col-12 col-md-6 mb-3">
            <div class="card-custom" style="border-left:4px solid ${ok?'#10B981':'#2563EB'}">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span style="font-size:30px">${d.icone}</span>
                    <div>
                        <div class="fw-bold">${d.titulo} ${ok?'✅':''}</div>
                        <div class="text-muted small">${d.desc}</div>
                    </div>
                    <div class="ms-auto fw-bold text-success">+${d.xp} XP</div>
                </div>
                <div class="xp-bar-bg">
                    <div class="xp-bar" style="width:${pct}%;background:${ok?'#10B981':'#2563EB'};"></div>
                </div>
                <div class="text-muted small mt-1">${p}/${m}</div>
            </div>
        </div>`;
    });
    document.getElementById('lista-desafios').innerHTML = html;
}

function mostrarTab(tab, btn) {
    ['conquistas','ranking','desafios'].forEach(t => {
        document.getElementById('tab-'+t).style.display = t===tab ? '' : 'none';
    });
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}

// Carregar eventos e renderizar
fetch('api/eventos.php?action=listar')
    .then(r => r.json())
    .then(data => {
        const eventos = data.eventos || data || [];
        renderConquistas(eventos);
        renderRanking(eventos);
        renderDesafios(eventos);
    })
    .catch(() => {
        renderConquistas([]);
        renderRanking([]);
        renderDesafios([]);
    });
</script>
</body>
</html>
