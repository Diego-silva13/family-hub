<?php
/**
 * notificacoes.php — Centro de Notificações
 * ═════════════════════════════════════════════
 * Exibe todas as notificações e pendências do usuário.
 * 
 * Tipos de notificações:
 *  - Logins: Registra quando o usuário faz login
 *  - Eventos criados: Quando um evento é adicionado
 *  - Eventos próximos: Alertas para eventos hoje/amanhã
 *  - Aprovações: Solicitações de novos membros (admin)
 * 
 * Funcionalidades:
 *  1. Filtros rápidos de notificações
 *  2. Badge "Novo" para notificações não lidas
 *  3. Se admin: mostra pendências de approvalção de membros
 *  4. Botões de ação (marcar como lida, aprovar/rejeitar)
 * 
 * Dados carregados via JavaScript
 * (fetch api/notificacoes.php?action=completas)
 */
session_start();
require_once 'config/conexao.php';

if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['membro_id'])) {
    header("Location: quem_e_voce.php");
    exit;
}

$usuario_id = $_SESSION['usuario_id'];
$membro_id = intval($_SESSION['membro_id']);

// Verificar se é admin
$sqlAdmin = "SELECT eh_admin FROM membros_familia WHERE id = $membro_id AND usuario_id = $usuario_id";
$resultAdmin = $conn->query($sqlAdmin);
$ehAdmin = ($resultAdmin && $resultAdmin->num_rows > 0) ? $resultAdmin->fetch_assoc()['eh_admin'] : false;

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <title>Notificações - FamilyHub</title>
    <?php include 'includes/head.php'; ?>
</head>
<body>
    <div class="d-flex-wrapper">
        <?php include 'includes/menu.php'; ?>

        <div class="content-area">
            <button class="btn btn-primary d-md-none mb-3" id="sidebarCollapse">☰ Menu</button>

            <div class="mb-4">
                <h2 class="fw-bold mb-2">🔔 Centro de Notificações</h2>
                <p class="text-muted">Veja todas as atividades e notificações da sua conta</p>
            </div>

            <!-- Filtros -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card-custom d-flex gap-2 flex-wrap">
                        <button class="btn btn-sm btn-primary" id="filtro-todas">
                            📋 Todas
                        </button>
                        <button class="btn btn-sm btn-outline-primary" id="filtro-nao-lidas">
                            🔴 Não Lidas
                        </button>
                        <button class="btn btn-sm btn-outline-primary" id="filtro-login">
                            🔐 Logins
                        </button>
                        <button class="btn btn-sm btn-outline-primary" id="filtro-evento">
                            📅 Eventos
                        </button>
                        <?php if ($ehAdmin): ?>
                        <button class="btn btn-sm btn-outline-primary" id="filtro-aprovacoes">
                            👥 Aprovações
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Lista de Notificações -->
            <div class="row">
                <div class="col-12">
                    <div class="card-custom p-0 overflow-hidden">
                        <div id="lista-notificacoes">
                            <div class="p-5 text-center text-muted">Carregando notificações...</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <script>
        let todasNotificacoes = [];
        let filtroAtual = 'todas';
        const ehAdmin = <?php echo $ehAdmin ? 'true' : 'false'; ?>;

        // Carregar notificações
        async function carregarNotificacoes() {
            const container = document.getElementById('lista-notificacoes');
            if (!container) return;

            try {
                const response = await fetch('api/notificacoes.php?action=completas');
                const notificacoes = await response.json();

                todasNotificacoes = notificacoes || [];
                exibirNotificacoes(todasNotificacoes);

            } catch (error) {
                console.error('Erro:', error);
                container.innerHTML = '<p class="text-danger text-center p-3">❌ Erro ao carregar notificações.</p>';
            }
        }

        function exibirNotificacoes(lista) {
            const container = document.getElementById('lista-notificacoes');
            
            if (lista.length === 0) {
                container.innerHTML = '<p class="text-muted text-center p-5">Nenhuma notificação encontrada</p>';
                return;
            }

            container.innerHTML = '';
            lista.forEach(notif => {
                const íconesTipo = {
                    'login': '🔐',
                    'evento_criado': '✅',
                    'evento_proximo': '⏰',
                    'pendencia_membro': '👥',
                    'outro': 'ℹ️'
                };

                const corLida = notif.lida ? 'opacity-60' : '';
                const fundoLida = notif.lida ? '' : 'style="background: #f0f9ff;"';

                const data = new Date(notif.data_criacao);
                const dataFormatada = data.toLocaleDateString('pt-BR');
                const horaFormatada = data.toLocaleTimeString('pt-BR', {hour: '2-digit', minute: '2-digit'});

                // Se for pendência de membro, adicionar botões de aprovação
                let botoesAcao = '';
                if (notif.tipo === 'pendencia_membro') {
                    const membroId = notif.id.replace('pendencia_membro_', '');
                    botoesAcao = `
                        <div style="margin-top: 10px; display: flex; gap: 8px;">
                            <button class="btn btn-sm btn-success" onclick="aprovarMembro(${membroId})">✅ Aprovar</button>
                            <button class="btn btn-sm btn-danger" onclick="rejeitarMembro(${membroId})">❌ Rejeitar</button>
                        </div>
                    `;
                }

                const itemHTML = `
                    <div class="p-4 border-bottom ${corLida}" ${fundoLida}>
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div class="d-flex gap-3 flex-grow-1" onclick="marcarComoLida('${notif.id}')">
                                <div style="font-size: 1.5rem; flex-shrink: 0;">
                                    ${íconesTipo[notif.tipo] || '📌'}
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1 fw-bold">${notif.titulo}</h6>
                                    <p class="text-muted small mb-2">${notif.descricao || ''}</p>
                                    <small class="text-muted">${dataFormatada} às ${horaFormatada}</small>
                                    ${botoesAcao}
                                </div>
                            </div>
                            ${!notif.lida && notif.tipo !== 'pendencia_membro' ? '<span class="badge bg-primary">Novo</span>' : ''}
                            ${notif.tipo === 'pendencia_membro' ? '<span class="badge bg-warning text-dark">Pendente</span>' : ''}
                        </div>
                    </div>
                `;
                container.innerHTML += itemHTML;
            });
        }

        function marcarComoLida(id) {
            if (!id || id.includes('pendencia_membro')) return;
            
            fetch('api/notificacoes.php?action=marcar_lida', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({notificacao_id: id})
            }).then(() => {
                carregarNotificacoes();
            });
        }

        function aprovarMembro(pendenciaId) {
            if (confirm('Deseja aprovar este membro?')) {
                fetch('api/membros.php?action=processar_pendencia', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({pendencia_id: pendenciaId, acao: 'aprovar'})
                }).then(r => r.json())
                  .then(resultado => {
                    if (resultado.status === 'sucesso') {
                        mostrarAlerta('✅ Membro aprovado!');
                        carregarNotificacoes();
                    } else {
                        alert('❌ Erro: ' + resultado.msg);
                    }
                });
            }
        }

        function rejeitarMembro(pendenciaId) {
            if (confirm('Deseja rejeitar este membro?')) {
                fetch('api/membros.php?action=processar_pendencia', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({pendencia_id: pendenciaId, acao: 'rejeitar'})
                }).then(r => r.json())
                  .then(resultado => {
                    if (resultado.status === 'sucesso') {
                        mostrarAlerta('❌ Membro rejeitado');
                        carregarNotificacoes();
                    } else {
                        alert('❌ Erro: ' + resultado.msg);
                    }
                });
            }
        }

        function aplicarFiltro(tipo) {
            filtroAtual = tipo;
            
            let filtrada = todasNotificacoes;
            if (tipo === 'nao-lidas') {
                filtrada = todasNotificacoes.filter(n => !n.lida);
            } else if (tipo === 'login') {
                filtrada = todasNotificacoes.filter(n => n.tipo === 'login');
            } else if (tipo === 'evento') {
                filtrada = todasNotificacoes.filter(n => n.tipo.includes('evento'));
            } else if (tipo === 'aprovacoes') {
                filtrada = todasNotificacoes.filter(n => n.tipo === 'pendencia_membro');
            }

            exibirNotificacoes(filtrada);

            // Atualizar botões
            document.querySelectorAll('[id^="filtro-"]').forEach(btn => {
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-outline-primary');
            });
            document.getElementById(`filtro-${tipo}`).classList.add('btn-primary');
            document.getElementById(`filtro-${tipo}`).classList.remove('btn-outline-primary');
        }

        // Event Listeners
        document.getElementById('filtro-todas')?.addEventListener('click', () => aplicarFiltro('todas'));
        document.getElementById('filtro-nao-lidas')?.addEventListener('click', () => aplicarFiltro('nao-lidas'));
        document.getElementById('filtro-login')?.addEventListener('click', () => aplicarFiltro('login'));
        document.getElementById('filtro-evento')?.addEventListener('click', () => aplicarFiltro('evento'));
        document.getElementById('filtro-aprovacoes')?.addEventListener('click', () => aplicarFiltro('aprovacoes'));

        // Carregar ao iniciar
        document.addEventListener('DOMContentLoaded', carregarNotificacoes);
    </script>
</body>
</html>
