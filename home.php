<?php
/**
 * home.php — Dashboard Principal
 * ══════════════════════════════════════
 * Página de boas-vindas após login do membro.
 * Central de controle com overview de eventos.
 * 
 * Segurança:
 *  - Requer autenticação ($_SESSION['usuario_id'])
 *  - Requer seleção de membro ($_SESSION['membro_id'])
 *  - Redireciona para login se não autenticado
 * 
 * Elementos exibidos:
 *  1. Saudação personalizada com nome do membro
 *  2. Cards de estatísticas:
 *     - Eventos "Hoje"
 *     - Eventos "Esta Semana"
 *     - Total de eventos cadastrados
 *  3. Seção "Atividades Recentes" (5 próximos eventos)
 * 
 * Dados carregados via JavaScript (api/eventos.php)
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
    <title>Dashboard - FamilyHub</title>
    <?php include 'includes/head.php'; ?>
</head>
<body>

    <div class="d-flex-wrapper">
        <?php include 'includes/menu.php' ?>

        <div class="content-area">
            <!-- ★ BOTÃO DE MENU (Visível apenas em mobile < 768px) -->
            <button class="btn btn-primary d-md-none mb-3" id="sidebarCollapse">☬ Menu</button>

            <!-- ★ CABEÇALHO COM SAUDAÇÃO -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <!-- Saúda personalizada com nome do membro atual -->
                    <h3>Olá, <?php echo htmlspecialchars($_SESSION['membro_nome'] ?? $_SESSION['usuario_nome'] ?? 'Usuário'); ?>! 👋</h3>
                    <p class="text-muted">Acompanhe sua agenda familiar.</p>
                </div>
                <!-- ★ BOTÃO FLUTUANTE CRIAR EVENTO -->
                <a href="adicionar.php" class="btn btn-success fw-bold" style="background-color: var(--accent-green); border:none;">
                    + Nova Atividade
                </a>
            </div>

            <!-- ★ CARDS DE ESTATÍSTICAS -->
            <!-- Mostram: Hoje, Esta Semana, Total (carregados via JavaScript) -->
            <div class="row mb-5">
                <div class="col-12 col-md-4 mb-3">
                    <div class="card-custom" style="border-top: 4px solid #2563EB; background: #f0f9ff;">
                        <h6 class="text-muted small fw-bold">Hoje</h6>
                        <h3 class="fw-bold text-dark" id="eventos-hoje">-</h3>
                        <p class="text-muted small mb-0">eventos programados</p>
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-3">
                    <div class="card-custom" style="border-top: 4px solid #EF4444; background: #fef2f2;">
                        <h6 class="text-muted small fw-bold">Esta Semana</h6>
                        <h3 class="fw-bold text-dark" id="eventos-semana">-</h3>
                        <p class="text-muted small mb-0">próximos 7 dias</p>
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-3">
                    <div class="card-custom" style="border-top: 4px solid #10B981; background: #ecfdf5;">
                        <h6 class="text-muted small fw-bold">Total</h6>
                        <h3 class="fw-bold text-dark" id="eventos-total">-</h3>
                        <p class="text-muted small mb-0">eventos cadastrados</p>
                    </div>
                </div>
            </div>

            <!-- Atividades Recentes -->
            <div class="row">
                <div class="col-12">
                    <div class="card-custom p-0 overflow-hidden">
                        <div style="background: linear-gradient(135deg, var(--primary-blue) 0%, var(--accent-green) 100%); padding: 20px; color: white;">
                            <h5 class="fw-bold mb-0">📋 Atividades Recentes</h5>
                        </div>
                        <div id="lista-atividades">
                            <div class="p-5 text-center text-muted">Carregando atividades...</div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    
</body>
</html>