<?php
/**
 * membros.php — Gerenciar Membros da Família
 */
session_start();
require_once 'config/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuario_id = $_SESSION['usuario_id'];
$membro_id_sessao = intval($_SESSION['membro_id'] ?? 0);

// ★ BUSCAR CONTA DO USUÁRIO
if (isset($_SESSION['conta_id']) && intval($_SESSION['conta_id']) > 0) {
    $conta_id = intval($_SESSION['conta_id']);
} else {
    $resMembro = $conn->query("SELECT conta_id FROM membros_familia WHERE usuario_id = $usuario_id AND status = 'ativo' LIMIT 1");
    if ($resMembro && $resMembro->num_rows > 0) {
        $conta_id = (int)$resMembro->fetch_assoc()['conta_id'];
    } else {
        $resConta = $conn->query("SELECT id FROM contas WHERE admin_id = $usuario_id LIMIT 1");
        if ($resConta && $resConta->num_rows > 0) {
            $conta_id = (int)$resConta->fetch_assoc()['id'];
        } else {
            $nomeConta = $conn->real_escape_string("Minha Família");
            $conn->query("INSERT INTO contas (nome, admin_id, status) VALUES ('$nomeConta', $usuario_id, 'ativa')");
            $conta_id = $conn->insert_id;
        }
    }
    $_SESSION['conta_id'] = $conta_id;
}

// ★ VERIFICAR SE É ADMIN — usa o membro_id da sessão (definido em quem_e_voce.php)
$ehAdmin = false;
if ($membro_id_sessao > 0) {
    $resAdmin = $conn->query("SELECT id FROM membros_familia WHERE id = $membro_id_sessao AND conta_id = $conta_id AND eh_admin = 1 AND status = 'ativo'");
    $ehAdmin = $resAdmin->num_rows > 0;
} else {
    // fallback: verifica pelo usuario_id
    $resAdmin = $conn->query("SELECT id FROM membros_familia WHERE conta_id = $conta_id AND usuario_id = $usuario_id AND eh_admin = 1 AND status = 'ativo'");
    $ehAdmin = $resAdmin->num_rows > 0;
}

$erro = '';
$sucesso = '';

// ★ PROCESSAR AÇÕES
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    $acao = $_POST['acao'];

    if ($acao === 'criar' && $ehAdmin) {
        $nome  = trim($_POST['nome'] ?? '');
        $papel = trim($_POST['papel'] ?? '');
        $senha = trim($_POST['senha'] ?? 'senha123');

        if (strlen($nome) < 2) {
            $erro = "Nome deve ter ao menos 2 caracteres.";
        } elseif (empty($papel)) {
            $erro = "Selecione um papel.";
        } elseif (strlen($senha) < 4) {
            $erro = "Senha deve ter ao menos 4 caracteres.";
        } else {
            $nomeCheck = $conn->real_escape_string($nome);
            $dupCheck  = $conn->query("SELECT id FROM membros_familia WHERE conta_id = $conta_id AND nome = '$nomeCheck'");
            if ($dupCheck->num_rows > 0) {
                $erro = "Já existe um membro com este nome.";
            } else {
                $papelSafe = $conn->real_escape_string($papel);
                $senhaHash = password_hash($senha, PASSWORD_BCRYPT);
                $sql = "INSERT INTO membros_familia (conta_id, usuario_id, nome, papel, senha, eh_admin, status)
                        VALUES ($conta_id, $usuario_id, '$nomeCheck', '$papelSafe', '$senhaHash', 0, 'ativo')";
                if ($conn->query($sql)) {
                    $sucesso = "✅ Membro <strong>" . htmlspecialchars($nome) . "</strong> criado com sucesso!";
                } else {
                    $erro = "Erro ao criar: " . $conn->error;
                }
            }
        }
    } elseif ($acao === 'criar' && !$ehAdmin) {
        $erro = "Apenas administradores podem criar membros.";
    }
}

// ★ CARREGAR TODOS OS MEMBROS DA CONTA (diretamente de membros_familia)
$membros = [];
$res = $conn->query("SELECT id, nome, papel, status, eh_admin FROM membros_familia WHERE conta_id = $conta_id ORDER BY data_criacao ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $membros[] = $row;
    }
}

$papelIcon = ['Pai' => '👨‍💼', 'Mãe' => '👩‍💼', 'Filho' => '👦', 'Filha' => '👧'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <title>Membros - FamilyHub</title>
    <?php include 'includes/head.php'; ?>
    <style>
        .tab-nav-wrapper { background:white; border-radius:12px; padding:0 10px; box-shadow:0 2px 10px rgba(0,0,0,.05); margin-bottom:24px; }
        .tab-nav { border-bottom:2px solid #e5e7eb; display:flex; gap:0; flex-wrap:wrap; }
        .tab-btn { border:none; background:none; padding:16px 22px; font-weight:600; color:var(--text-muted); border-bottom:3px solid transparent; margin-bottom:-2px; cursor:pointer; transition:.25s; font-size:.95rem; }
        .tab-btn.active { color:var(--primary-blue); border-bottom-color:var(--primary-blue); }
        .tab-btn:hover:not(.active) { color:var(--primary-blue); background:#f0f5ff; border-radius:8px 8px 0 0; }
        .tab-pane { display:none; } .tab-pane.active { display:block; }

        .member-card { border:1px solid #e5e7eb; border-radius:14px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,.05); transition:.25s; display:flex; flex-direction:column; background:white; }
        .member-card:hover { box-shadow:0 6px 20px rgba(37,99,235,.13); transform:translateY(-2px); }
        .member-card-header { background:linear-gradient(135deg, var(--primary-blue) 0%, var(--accent-green) 100%); padding:28px; text-align:center; color:white; font-size:2.8rem; position:relative; }
        .member-card-header.is-me { background:linear-gradient(135deg, #7c3aed 0%, #2563eb 100%); }
        .status-dot { position:absolute; top:12px; right:12px; width:13px; height:13px; border-radius:50%; border:2px solid white; }
        .dot-ativo { background:#22c55e; } .dot-inativo { background:#9ca3af; }
        .member-card-body { padding:18px; flex-grow:1; }
        .member-name { font-weight:700; font-size:1.1rem; color:var(--primary-blue); margin-bottom:4px; }
        .member-role { color:var(--text-muted); font-size:.9rem; }
        .badge-admin { background:#fef3c7; color:#92400e; border:1px solid #fcd34d; padding:3px 10px; border-radius:20px; font-size:.78rem; font-weight:600; }
        .badge-inativo { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; padding:3px 10px; border-radius:20px; font-size:.78rem; }
        .badge-eu { background:#ede9fe; color:#5b21b6; border:1px solid #c4b5fd; padding:3px 10px; border-radius:20px; font-size:.78rem; font-weight:600; }

        .modal-overlay { position:fixed; inset:0; display:flex; align-items:center; justify-content:center; background:rgba(0,0,0,0.45); opacity:0; pointer-events:none; transition:opacity .18s ease; z-index:1200; }
        .modal-overlay.show { opacity:1; pointer-events:auto; }
        .modal-box { background:#fff; width:92%; max-width:480px; border-radius:12px; padding:24px; box-shadow:0 20px 60px rgba(2,6,23,.35); transform:translateY(10px); transition:transform .18s ease; }
        .modal-overlay.show .modal-box { transform:translateY(0); }
        .modal-title { font-weight:700; margin-bottom:16px; font-size:1.1rem; }
    </style>
</head>
<body>
<div class="d-flex-wrapper">
    <?php include 'includes/menu.php'; ?>
    <div class="content-area">
        <button class="btn btn-primary d-md-none mb-3" id="sidebarCollapse">☰ Menu</button>

        <div class="mb-4 d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h2 class="fw-bold mb-1">👥 Membros da Família</h2>
                <p class="text-muted mb-0">Gerencie os membros do seu grupo familiar</p>
            </div>
            <?php if ($ehAdmin): ?>
            <div class="admin-badge-top">👑 Você é <strong class="ms-1">Administrador</strong></div>
            <?php endif; ?>
        </div>

        <?php if ($erro): ?><div class="alert alert-danger"><?= $erro ?></div><?php endif; ?>
        <?php if ($sucesso): ?><div class="alert alert-success"><?= $sucesso ?></div><?php endif; ?>

        <!-- ABAS -->
        <div class="tab-nav-wrapper">
            <div class="tab-nav">
                <button class="tab-btn active" data-tab="tab-membros">
                    📋 Membros
                    <?php if(count($membros)): ?><span class="badge bg-primary ms-1"><?= count($membros) ?></span><?php endif; ?>
                </button>
                <?php if ($ehAdmin): ?>
                <button class="tab-btn" data-tab="tab-criar">➕ Novo Membro</button>
                <?php endif; ?>
            </div>
        </div>

        <!-- ABA: MEMBROS -->
        <div id="tab-membros" class="tab-pane active">
            <?php if (empty($membros)): ?>
            <div class="card-custom text-center py-5" style="height:auto;">
                <div style="font-size:3rem;margin-bottom:16px;">👨‍👩‍👧‍👦</div>
                <p class="text-muted mb-3">Nenhum membro ainda.</p>
                <?php if ($ehAdmin): ?>
                <button class="btn btn-primary" onclick="abrirAba('tab-criar')">➕ Criar Primeiro Membro</button>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="row">
                <?php foreach ($membros as $m):
                    $isMe = ($membro_id_sessao > 0 && $m['id'] == $membro_id_sessao);
                ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="member-card">
                        <div class="member-card-header <?= $isMe ? 'is-me' : '' ?>">
                            <?= $papelIcon[$m['papel']] ?? '👤' ?>
                            <div class="status-dot dot-<?= htmlspecialchars($m['status']) ?>"></div>
                        </div>
                        <div class="member-card-body">
                            <div class="member-name"><?= htmlspecialchars($m['nome']) ?></div>
                            <div class="member-role"><?= htmlspecialchars($m['papel']) ?></div>
                            <div class="mt-2 d-flex gap-2 flex-wrap">
                                <?php if ($m['eh_admin']): ?><span class="badge-admin">👑 Admin</span><?php endif; ?>
                                <?php if ($isMe): ?><span class="badge-eu">👤 Você</span><?php endif; ?>
                                <?php if ($m['status'] === 'inativo'): ?><span class="badge-inativo">🔴 Inativo</span><?php endif; ?>
                            </div>

                            <div class="mt-3 d-flex gap-2 flex-wrap">
                                <?php if ($ehAdmin || $isMe): ?>
                                <button class="btn btn-sm btn-outline-primary btn-edit"
                                        data-id="<?= $m['id'] ?>"
                                        data-nome="<?= htmlspecialchars($m['nome'], ENT_QUOTES) ?>"
                                        data-papel="<?= htmlspecialchars($m['papel'], ENT_QUOTES) ?>">
                                    ✏️ Editar
                                </button>
                                <?php endif; ?>

                                <?php if ($ehAdmin && !$isMe): ?>
                                <button class="btn btn-sm btn-outline-danger btn-delete"
                                        data-id="<?= $m['id'] ?>"
                                        data-nome="<?= htmlspecialchars($m['nome'], ENT_QUOTES) ?>">
                                    🗑️ Excluir
                                </button>
                                <?php endif; ?>

                                <?php if ($ehAdmin): ?>
                                    <?php if ($m['status'] === 'ativo'): ?>
                                    <button class="btn btn-sm btn-warning btn-toggle" data-id="<?= $m['id'] ?>" data-status="inativo">🔒 Desativar</button>
                                    <?php else: ?>
                                    <button class="btn btn-sm btn-success btn-toggle" data-id="<?= $m['id'] ?>" data-status="ativo">✅ Ativar</button>
                                    <?php endif; ?>
                                <?php elseif ($isMe && $m['status'] === 'ativo'): ?>
                                <button class="btn btn-sm btn-warning btn-toggle" data-id="<?= $m['id'] ?>" data-status="inativo">🔒 Desativar minha conta</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- ABA: CRIAR MEMBRO -->
        <?php if ($ehAdmin): ?>
        <div id="tab-criar" class="tab-pane">
            <div class="row">
                <div class="col-12 col-lg-6">
                    <div class="card-custom" style="height:auto;">
                        <h5 class="fw-bold mb-4">➕ Adicionar Novo Membro</h5>
                        <form method="POST">
                            <input type="hidden" name="acao" value="criar">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Nome do Membro</label>
                                <input type="text" name="nome" class="form-control" placeholder="Ex: João Silva" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Papel na Família</label>
                                <select name="papel" class="form-select" required>
                                    <option value="">Selecione...</option>
                                    <option value="Pai">👨‍💼 Pai</option>
                                    <option value="Mãe">👩‍💼 Mãe</option>
                                    <option value="Filho">👦 Filho</option>
                                    <option value="Filha">👧 Filha</option>
                                </select>
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-bold">Senha do Membro</label>
                                <input type="password" name="senha" class="form-control" placeholder="Mínimo 4 caracteres" minlength="4" required>
                                <small class="text-muted">Esta senha é usada para o membro selecionar seu perfil na tela inicial.</small>
                            </div>
                            <div class="alert alert-success mb-3">
                                ✅ Como admin, o membro será criado <strong>diretamente</strong>.
                            </div>
                            <button type="submit" class="btn btn-success w-100 fw-bold py-2">➕ Criar Membro</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<!-- MODAL EDITAR -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal-box">
        <div class="modal-title" style="color:var(--primary-blue);">✏️ Editar Membro</div>
        <input type="hidden" id="editMembroId">
        <div class="mb-3">
            <label class="form-label fw-bold">Nome</label>
            <input type="text" class="form-control" id="editNome">
        </div>
        <div class="mb-4">
            <label class="form-label fw-bold">Papel</label>
            <select class="form-select" id="editPapel">
                <option value="Pai">👨‍💼 Pai</option>
                <option value="Mãe">👩‍💼 Mãe</option>
                <option value="Filho">👦 Filho</option>
                <option value="Filha">👧 Filha</option>
            </select>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-success flex-grow-1 fw-bold" onclick="salvarEdicao()">💾 Salvar</button>
            <button class="btn btn-secondary" onclick="fecharModal('modalEditar')">Cancelar</button>
        </div>
    </div>
</div>

<!-- MODAL EXCLUIR -->
<div class="modal-overlay" id="modalExcluir">
    <div class="modal-box">
        <div class="modal-title" style="color:#e11d48;">🗑️ Confirmar Exclusão</div>
        <p class="text-muted mb-4" id="textoExcluir"></p>
        <input type="hidden" id="excluirMembroId">
        <div class="d-flex gap-2">
            <button class="btn btn-danger flex-grow-1 fw-bold" onclick="executarExcluir()">🗑️ Confirmar</button>
            <button class="btn btn-secondary" onclick="fecharModal('modalExcluir')">Cancelar</button>
        </div>
    </div>
</div>

<script>
function abrirAba(tabId) {
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById(tabId)?.classList.add('active');
    document.querySelector(`[data-tab="${tabId}"]`)?.classList.add('active');
}
document.querySelectorAll('.tab-btn[data-tab]').forEach(btn => {
    btn.addEventListener('click', () => abrirAba(btn.getAttribute('data-tab')));
});

function showToast(msg, tipo = 'ok') {
    const t = document.createElement('div');
    t.className = `toast ${tipo}`;
    t.innerHTML = `<span>${tipo === 'ok' ? '✅' : '❌'}</span> ${msg}`;
    document.getElementById('toastContainer').appendChild(t);
    setTimeout(() => t.remove(), 3500);
}

function fecharModal(id) { document.getElementById(id).classList.remove('show'); }

function abrirModalEditar(id, nome, papel) {
    document.getElementById('editMembroId').value = id;
    document.getElementById('editNome').value = nome;
    document.getElementById('editPapel').value = papel;
    document.getElementById('modalEditar').classList.add('show');
    setTimeout(() => document.getElementById('editNome').focus(), 100);
}

async function salvarEdicao() {
    const id    = document.getElementById('editMembroId').value;
    const nome  = document.getElementById('editNome').value.trim();
    const papel = document.getElementById('editPapel').value;
    if (!nome || nome.length < 2) { showToast('Nome deve ter ao menos 2 caracteres.', 'erro'); return; }
    try {
        const r = await fetch('api/membros.php?action=editar', {
            method:'POST', credentials:'same-origin',
            headers:{'Content-Type':'application/json'},
            body: JSON.stringify({membro_id: id, nome, papel})
        });
        let d; try { d = await r.json(); } catch(e) { d = {status:'erro', msg: await r.text()}; }
        fecharModal('modalEditar');
        showToast(d.msg, d.status === 'ok' ? 'ok' : 'erro');
        if (d.status === 'ok') setTimeout(() => location.reload(), 800);
    } catch(e) { showToast('Erro de conexão.', 'erro'); }
}

function confirmarExcluir(id, nome) {
    document.getElementById('excluirMembroId').value = id;
    document.getElementById('textoExcluir').textContent = `Tem certeza que deseja excluir o membro "${nome}"? Esta ação não pode ser desfeita.`;
    document.getElementById('modalExcluir').classList.add('show');
}

async function executarExcluir() {
    const id = document.getElementById('excluirMembroId').value;
    try {
        const r = await fetch('api/membros.php?action=excluir', {
            method:'POST', credentials:'same-origin',
            headers:{'Content-Type':'application/json'},
            body: JSON.stringify({membro_id: id})
        });
        let d; try { d = await r.json(); } catch(e) { d = {status:'erro', msg: await r.text()}; }
        fecharModal('modalExcluir');
        showToast(d.msg || 'Resposta desconhecida', d.status === 'ok' ? 'ok' : 'erro');
        if (d.status === 'ok') setTimeout(() => location.reload(), 800);
    } catch(e) { showToast('Erro de conexão.', 'erro'); }
}

async function alterarStatus(id, status) {
    try {
        const r = await fetch('api/membros.php?action=alterar_status', {
            method:'POST', credentials:'same-origin',
            headers:{'Content-Type':'application/json'},
            body: JSON.stringify({membro_id: id, status})
        });
        let d; try { d = await r.json(); } catch(e) { d = {status:'erro', msg: await r.text()}; }
        showToast(d.msg || 'Resposta desconhecida', d.status === 'ok' ? 'ok' : 'erro');
        if (d.status === 'ok') setTimeout(() => location.reload(), 800);
    } catch(e) { showToast('Erro de conexão.', 'erro'); }
}

document.querySelectorAll('.modal-overlay').forEach(o => o.addEventListener('click', e => {
    if (e.target === o) o.classList.remove('show');
}));

document.addEventListener('click', function(e) {
    const editBtn = e.target.closest('.btn-edit');
    if (editBtn) { abrirModalEditar(editBtn.dataset.id, editBtn.dataset.nome, editBtn.dataset.papel); return; }
    const delBtn = e.target.closest('.btn-delete');
    if (delBtn) { confirmarExcluir(delBtn.dataset.id, delBtn.dataset.nome); return; }
    const tog = e.target.closest('.btn-toggle');
    if (tog) { alterarStatus(tog.dataset.id, tog.dataset.status); return; }
});
</script>
</body>
</html>
