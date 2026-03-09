<?php
/**
 * eventos.php — Listagem Completa de Eventos
 * ═══════════════════════════════════════════════
 * Exibe TODOS os eventos cadastrados com filtros por status.
 * 
 * Segurança:
 *  - Requer autenticação completa
 *  - Apenas mostra eventos do usuário logado
 *  - Membro deve estar selecionado
 * 
 * Funcionalidades:
 *  1. Abas de filtro: Todos, Pendentes, Feitos, Adiados, Cancelados
 *  2. Navegação entre estatuses
 *  3. Botões para rápidas ações:
 *     - Marcar como "Feito"
 *     - Adiar evento
 *     - Cancelar
 *     - Deletar permanentemente
 * 
 * Dados carregados dinamicamente via JavaScript
 * (fetch api/eventos.php?action=listar_todos)
 */
session_start();
require_once 'config/conexao.php';

if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['membro_id'])) {
    header("Location: quem_e_voce.php");
    exit;
}

$usuario_id = $_SESSION['usuario_id'];
$membro_id = $_SESSION['membro_id'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Todos os Eventos - FamilyHub</title>
    <?php include 'includes/head.php'; ?>
</head>
<body>
    <div class="d-flex-wrapper">
        <?php include 'includes/menu.php'; ?>
        <div class="content-area">
            <button class="btn btn-primary d-md-none mb-3" id="sidebarCollapse">☰ Menu</button>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold">📋 Todos os Eventos</h2>
            </div>

            <!-- Filtros e Abas -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card-custom">
                        <ul class="nav nav-tabs" style="border-bottom: 2px solid #e5e7eb;">
                            <li class="nav-item">
                                <button class="nav-link active" id="aba-todos" data-aba="todos" style="border: none; background: none;">
                                    📅 Todos
                                </button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link" id="aba-pendente" data-aba="pendente" style="border: none; background: none;">
                                    ⏳ Pendentes
                                </button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link" id="aba-feito" data-aba="feito" style="border: none; background: none;">
                                    ✅ Feitos
                                </button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link" id="aba-adiado" data-aba="adiado" style="border: none; background: none;">
                                    ⏸ Adiados
                                </button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link" id="aba-cancelado" data-aba="cancelado" style="border: none; background: none;">
                                    ❌ Cancelados
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Lista de Eventos -->
            <div class="row">
                <div class="col-12">
                    <div class="card-custom">
                        <div id="eventos-container" style="min-height: 300px;">
                            <div class="text-center text-muted p-5">Carregando eventos...</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <script>
        let filtroAtual = 'todos';

        // Controle de Abas
        document.querySelectorAll('[data-aba]').forEach(btn => {
            btn.addEventListener('click', function() {
                const aba = this.getAttribute('data-aba');
                filtroAtual = aba === 'todos' ? null : aba;
                
                document.querySelectorAll('[data-aba]').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                carregarTodosEventos();
            });
        });

        // Estilizar tabs
        const style = document.createElement('style');
        style.innerHTML = `
            .nav-link {
                color: var(--text-muted) !important;
                font-weight: 500;
                padding: 12px 20px !important;
                border-bottom: 3px solid transparent !important;
                margin-bottom: -2px;
                transition: 0.3s;
            }
            .nav-link.active {
                color: var(--primary-blue) !important;
                border-bottom-color: var(--primary-blue) !important;
            }
            .nav-link:hover {
                color: var(--primary-blue) !important;
            }
            .evento-card {
                background: white;
                border: 1px solid #e5e7eb;
                border-radius: 12px;
                padding: 20px;
                margin-bottom: 15px;
                transition: all 0.3s ease;
            }
            .evento-card:hover {
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
                transform: translateY(-2px);
            }
        `;
        document.head.appendChild(style);

        // Carregar todos os eventos
        async function carregarTodosEventos() {
            const container = document.getElementById('eventos-container');

            try {
                const response = await fetch('api/eventos.php?action=listar_todos', {
                    credentials: 'include'
                });
                const eventos = await response.json();

                if (!Array.isArray(eventos)) {
                    container.innerHTML = '<p class="text-danger text-center p-5">❌ Erro ao carregar eventos.</p>';
                    return;
                }

                // Filtrar por status se necessário
                let eventosFiltrados = eventos;
                if (filtroAtual) {
                    eventosFiltrados = eventos.filter(e => e.status === filtroAtual);
                }

                if (eventosFiltrados.length === 0) {
                    container.innerHTML = '<p class="text-muted text-center p-5">Nenhum evento encontrado.</p>';
                    return;
                }

                container.innerHTML = '';

                eventosFiltrados.forEach(evento => {
                    const dataFormatada = formatarData(evento.data_evento);
                    const horaFormatada = evento.hora_evento ? formatarHora(evento.hora_evento) : 'Sem hora';
                    
                    const statusIcon = {
                        'pendente': '⏳',
                        'em_progresso': '🔄',
                        'feito': '✅',
                        'adiado': '⏸',
                        'cancelado': '❌',
                        'atrasado': '⚠️'
                    }[evento.status] || '📝';

                    const statusColor = {
                        'pendente': '#f59e0b',
                        'em_progresso': '#3b82f6',
                        'feito': '#10b981',
                        'adiado': '#f59e0b',
                        'cancelado': '#ef4444',
                        'atrasado': '#ef4444'
                    }[evento.status] || '#6b7280';

                    const itemHTML = `
                        <div class="evento-card">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="d-flex gap-3 flex-grow-1">
                                    <div style="background-color: ${evento.cor_hex || '#3b82f6'}; width: 60px; height: 60px; border-radius: 12px; display:flex; align-items:center; justify-content:center; color:white; font-size:1.8rem; flex-shrink: 0;">
                                        <i class="fas fa-${evento.tipo === 'Escola' ? 'book' : evento.tipo === 'Esporte' ? 'dumbbell' : evento.tipo === 'Social' ? 'smile' : 'heartbeat'}"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h5 class="mb-1 fw-bold text-dark">${evento.titulo}</h5>
                                        <small class="text-muted d-block mb-2">${evento.tipo} • ${dataFormatada} ${horaFormatada !== 'Sem hora' ? 'às ' + horaFormatada : ''}</small>
                                        <span class="badge" style="background-color: ${statusColor}; color: white;">
                                            ${statusIcon} ${evento.status.replace('_', ' ').toUpperCase()}
                                        </span>
                                    </div>
                                </div>
                                <div style="display: flex; flex-direction: column; gap: 8px;">
                                    <button class="btn btn-sm btn-outline-primary" onclick="mudarStatusEvento(${evento.evento_id}, 'feito')" title="Marcar como feito">✅ Feito</button>
                                    <button class="btn btn-sm btn-outline-warning" onclick="mudarStatusEvento(${evento.evento_id}, 'adiado')" title="Marcar como adiado">⏸ Adiado</button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="mudarStatusEvento(${evento.evento_id}, 'cancelado')" title="Marcar como cancelado">❌ Cancelar</button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deletarEvento(${evento.evento_id})" title="Deletar evento">🗑️ Deletar</button>
                                </div>
                            </div>
                        </div>
                    `;
                    container.innerHTML += itemHTML;
                });

            } catch (error) {
                console.error('Erro:', error);
                container.innerHTML = '<p class="text-danger text-center p-5">❌ Erro de conexão.</p>';
            }
        }

        // Mudar status do evento
        async function mudarStatusEvento(eventoId, novoStatus) {
            try {
                const response = await fetch('api/eventos.php?action=atualizar_status', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify({
                        evento_id: eventoId,
                        novo_status: novoStatus
                    })
                });

                const resultado = await response.json();

                if (resultado.status === 'sucesso') {
                    mostrarAlerta('✅ Status atualizado!');
                    carregarTodosEventos();
                } else {
                    alert('❌ Erro: ' + (resultado.msg || 'Falha ao atualizar'));
                }
            } catch (error) {
                console.error('Erro:', error);
                alert('❌ Erro de conexão!');
            }
        }

        // Deletar evento
        async function deletarEvento(eventoId) {
            if (!confirm('Tem certeza que deseja DELETAR este evento? Esta ação não pode ser desfeita!')) {
                return;
            }

            try {
                const response = await fetch('api/eventos.php?action=deletar', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify({ evento_id: eventoId })
                });

                const resultado = await response.json();

                if (resultado.status === 'sucesso') {
                    mostrarAlerta('🗑️ Evento deletado!');
                    carregarTodosEventos();
                } else {
                    alert('❌ Erro: ' + (resultado.msg || 'Falha ao deletar'));
                }
            } catch (error) {
                console.error('Erro:', error);
                alert('❌ Erro de conexão!');
            }
        }

        // Carregar eventos ao abrir página
        document.addEventListener('DOMContentLoaded', carregarTodosEventos);
    </script>
</body>
</html>
