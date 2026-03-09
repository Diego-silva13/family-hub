<?php
/**
 * adicionar.php — Adicionar Nova Atividade/Evento
 * ══════════════════════════════════════════════════
 * Formulário para criar novo evento no calendário familiar.
 * 
 * Segurança:
 *  - Requer autenticação e seleção de membro
 *  - Evento criado é vinculado ao usuário logado
 *  - Membro criador pode compartilhar com outros membros
 * 
 * Campos do formulário:
 *  - Título: Nome da atividade/evento
 *  - Data: Qual dia (YYYY-MM-DD)
 *  - Hora: Horário opcional (HH:MM)
 *  - Tipo: Escola, Esporte, Social ou Saúde
 *  - Compartilhar com: Checkboxes dos membros da família
 *     (quem pode visualizar este evento)
 * 
 * Funcionalidades:
 *  1. Carrega lista dinâmica de membros
 *  2. Tipo define cor automática do evento
 *  3. Submit via fetch para api/eventos.php?action=salvar
 *  4. Redireciona para home após sucesso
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
    <title>Nova Atividade - FamilyHub</title>
    <?php include 'includes/head.php'; ?>
</head>
<body>
    <div class="d-flex-wrapper">
        <?php include 'includes/menu.php'; ?>
        <div class="content-area auth-container">
        <div class="card-auth">
            <h3 class="fw-bold mb-4 text-center">Nova Atividade</h3>
            
            <!-- ★ FORMULÁRIO DE CRIAÇÃO DE EVENTO -->
            <!-- Submit via JavaScript (fetch) para api/eventos.php -->
            <form id="form-adicionar">
                <!-- ★ TÍTULO DO EVENTO -->
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">TÍTULO</label>
                    <input type="text" id="titulo" class="form-control" required>
                </div>

                <!-- ★ DATA E HORA DO EVENTO -->
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label small fw-bold text-muted">DATA</label>
                        <input type="date" id="data" class="form-control" required>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label small fw-bold text-muted">HORA <span class="text-muted">(opcional)</span></label>
                        <input type="time" id="hora" class="form-control">
                    </div>
                </div>

                <!-- ★ CATEGORIA DO EVENTO -->
                <!-- Define cor automática no backend -->
                <div class="mb-4">
                    <label class="form-label small fw-bold text-muted">TIPO</label>
                    <select id="tipo" class="form-select">
                        <option value="Escola">Escola</option>
                        <option value="Esporte">Esporte</option>
                        <option value="Social">Social</option>
                        <option value="Saúde">Saúde</option>
                    </select>
                </div>

                <!-- ★ COMPARTILHAMENTO COM OUTROS MEMBROS -->
                <!-- Checkboxes carregadas dinamicamente via JavaScript -->
                <div class="mb-4">
                    <label class="form-label small fw-bold text-muted">📢 VISIBILIDADE DO EVENTO</label>
                    <div style="background: #f9fafb; padding: 12px; border-radius: 8px; border: 1px solid #e5e7eb; margin-bottom: 12px;">
                        <!-- Apenas para mim -->
                        <div style="display:flex;align-items:center;gap:10px;padding:10px 8px;border-bottom:1px solid #e5e7eb;">
                            <input type="radio" id="privado" name="visibilidade" value="privado" class="form-check-input" style="width:20px;height:20px;cursor:pointer;" checked>
                            <label for="privado" style="cursor:pointer;margin:0;flex-grow:1;display:flex;align-items:center;gap:8px;">
                                <span style="font-size:1.3rem;">🔒</span>
                                <div>
                                    <strong style="display:block;">Apenas para mim</strong>
                                    <small style="color:#999;">Visível somente para você</small>
                                </div>
                            </label>
                        </div>

                        <!-- Membros selecionados -->
                        <div style="display:flex;align-items:center;gap:10px;padding:10px 8px;border-bottom:1px solid #e5e7eb;">
                            <input type="radio" id="selecionados" name="visibilidade" value="selecionados" class="form-check-input" style="width:20px;height:20px;cursor:pointer;">
                            <label for="selecionados" style="cursor:pointer;margin:0;flex-grow:1;display:flex;align-items:center;gap:8px;">
                                <span style="font-size:1.3rem;">👥</span>
                                <div>
                                    <strong style="display:block;">Membros selecionados</strong>
                                    <small style="color:#999;">Visível para você + os selecionados</small>
                                </div>
                            </label>
                        </div>

                        <!-- Todos -->
                        <div style="display:flex;align-items:center;gap:10px;padding:10px 8px;">
                            <input type="radio" id="todos" name="visibilidade" value="todos" class="form-check-input" style="width:20px;height:20px;cursor:pointer;">
                            <label for="todos" style="cursor:pointer;margin:0;flex-grow:1;display:flex;align-items:center;gap:8px;">
                                <span style="font-size:1.3rem;">🌍</span>
                                <div>
                                    <strong style="display:block;">Toda a família</strong>
                                    <small style="color:#999;">Visível para todos os membros</small>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Lista de membros (só aparece se "Membros selecionados" estiver marcado) -->
                    <div id="membros-lista" style="background: #f9fafb; padding: 12px; border-radius: 8px; border: 1px solid #e5e7eb; display: none;">
                        <div class="text-center text-muted py-2" style="font-size: 0.9rem;">Carregando membros...</div>
                    </div>
                </div>

                <!-- ★ BOTÕES DE AÇÃO -->
                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">SALVAR</button>
                <a href="home.php" class="btn btn-link w-100 mt-2 text-decoration-none text-muted">Cancelar</a>
            </form>
        </div>
        </div>
    </div>
    
    
</body>
</html>