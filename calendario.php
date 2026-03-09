<?php
/**
 * calendario.php — Calendário Interativo
 * ════════════════════════════════════════════
 * Exibe um calendário visual com eventos mapeados nos dias.
 * Interface intuitiva para gerenciar agenda familiar.
 * 
 * Segurança:
 *  - Requer autenticação e seleção de membro
 *  - Mostra apenas eventos visíveis ao membro
 * 
 * Layout (2 colunas em desktop, stack em mobile):
 *  1. COLUNA ESQUERDA: Calendário visual
 *     - Grid 7x6 com dias do mês
 *     - Navegação entre meses (< / >)
 *     - Botão "Hoje" para voltar ao mês atual
 *     - Eventos e feriados destacados em cada dia
 *     - Clique em um dia abre modal com detalhes
 * 
 *  2. COLUNA DIREITA: Próximos eventos
 *     - Lista dos 8 próximos eventos
 *     - Ordenados por data
 *     - Cores e ícones por tipo de evento
 * 
 * Feriados calculados:
 *  - Feriados fixos (Natal, Independência, etc)
 *  - Páscoa (algoritmo de Meeus)
 *  - Feriados móveis (Carnaval, Corpus Christi)
 */
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}
if (!isset($_SESSION['membro_id'])) {
    header("Location: quem_e_voce.php");
    exit;
}

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendário - FamilyHub</title>
    <?php include 'includes/head.php'; ?>
</head>
<body>

    <div class="d-flex-wrapper">
        <?php include 'includes/menu.php'; ?>

        <div class="content-area">
            
            <button class="btn btn-primary d-md-none mb-3" id="sidebarCollapse">☰ Menu</button>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold">📅 Agenda da Família</h2>
                <!-- ★ BOTÃO FLUTUANTE PARA CRIAR NOVO EVENTO -->
                <div>
                    <a href="adicionar.php" class="btn btn-success fw-bold me-2" style="background-color: var(--accent-green); border:none;">
                        + Nova Atividade
                    </a>
                </div>
            </div>

            <!-- ★ LAYOUT GRID 2 COLUNAS (responsive) -->
            <!-- Desktop: 50% | 50% | Mobile: 100% | 100% -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start;">

                <!-- COLUNA ESQUERDA: Calendário -->
                <div style="min-width: 0;">
                    <div class="card-custom" style="padding: 0; overflow: hidden; min-height: 600px;">
                        <!-- Dica -->
                        <div style="padding: 10px 14px; border-bottom: 2px solid #e5e7eb; background: #f0f9ff;">
                            <strong style="font-size: 0.9rem; color: #0369a1;">📌 Dica:</strong>
                            <small style="color: #666; display: block; margin-top: 4px;">Clique em um dia para visualizar, editar ou adicionar eventos.</small>
                        </div>

                        <!-- Navegação mês -->
                        <div style="display:flex; justify-content:space-between; align-items:center; padding: 12px 14px;">
                            <div>
                                <button id="prev-month" class="btn btn-sm btn-light">◀</button>
                                <strong id="calendar-month" style="margin:0 10px;"></strong>
                                <button id="next-month" class="btn btn-sm btn-light">▶</button>
                            </div>
                            <button id="today-btn" class="btn btn-sm btn-secondary">Hoje</button>
                        </div>

                        <!-- Grid do calendário: padding mínimo, sem inline style de grid (CSS cuida) -->
                        <div id="calendar-wrapper">
                            <div id="calendar-grid">
                                <!-- Dias renderizados pelo JS -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- COLUNA DIREITA: Próximos Eventos -->
                <div style="min-width: 0;">
                    <div class="card-custom" style="padding: 0; overflow: hidden;">
                        <div style="background: linear-gradient(135deg, var(--primary-blue) 0%, var(--accent-green) 100%); padding: 20px; color: white;">
                            <h5 class="fw-bold mb-0">📌 Próximos Eventos</h5>
                        </div>
                        <div id="proximos-eventos" style="padding: 20px; max-height: 700px; overflow-y: auto;">
                            <div class="text-center text-muted p-4">Carregando eventos...</div>
                        </div>
                    </div>
                </div>

            </div>

                 <!-- Responsive: empilhar em mobile -->
            <style>
                @media (max-width: 768px) {
                    .cal-two-col { grid-template-columns: 1fr !important; }
                }
            </style>

        </div>
    </div>

    
    <script>
        // Garantir que o calendário e os próximos eventos sejam carregados
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar calendário
            if (typeof montarCalendario === 'function' && document.getElementById('calendar-grid')) {   
                montarCalendario();
            }
            // Carregar painel de próximos eventos
            if (typeof carregarProximosEventos === 'function') {
                carregarProximosEventos();
                // Atualizar a cada 30 segundos para sincronizar com mudanças externas
                setInterval(carregarProximosEventos, 30000);
            }
        });
    </script>
</body>
</html>