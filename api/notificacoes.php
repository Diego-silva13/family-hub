<?php
/**
 * api/notificacoes.php — API unificada de Notificações
 * ──────────────────────────────────────────────────────
 * Centraliza todas as operações de notificações.
 *
 * Ações disponíveis:
 *   GET  ?action=listar       — lista notificações simples (para badge no menu)
 *   GET  ?action=completas    — lista notificações + pendências de membros (para admins)
 *   POST ?action=registrar    — cria uma nova notificação
 *   POST ?action=marcar_lida  — marca uma notificação como lida
 */

header('Content-Type: application/json');
session_start();
require_once '../config/conexao.php';

// ── Autenticação ──────────────────────────────────────────
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['status' => 'erro', 'msg' => 'Não autenticado']);
    exit;
}

$usuario_id = intval($_SESSION['usuario_id']);
$membro_id  = intval($_SESSION['membro_id'] ?? 0);

// ── Roteamento ────────────────────────────────────────────
$action = $_GET['action'] ?? '';

switch ($action) {

    // ══════════════════════════════════════════════════════
    // LISTAR — retorna até 50 notificações, com as não lidas
    //          primeiro. Usado para atualizar o badge no menu.
    // ══════════════════════════════════════════════════════
    case 'listar':
        // Verificar se a tabela existe (segurança em instalações novas)
        if (!$conn->query("SHOW TABLES LIKE 'notificacoes'")->num_rows) {
            echo json_encode([]); exit;
        }

        $sql = "SELECT id, tipo, titulo, descricao, referencia_id, lida, data_criacao
                FROM notificacoes
                WHERE usuario_id = $usuario_id
                ORDER BY lida ASC, data_criacao DESC
                LIMIT 50";

        $result = $conn->query($sql);
        if (!$result) { echo json_encode(['status' => 'erro', 'msg' => $conn->error]); exit; }

        $notificacoes = [];
        while ($row = $result->fetch_assoc()) {
            $notificacoes[] = $row;
        }
        echo json_encode($notificacoes);
        break;

    // ══════════════════════════════════════════════════════
    // COMPLETAS — retorna notificações normais + pendências
    //             de aprovação de membros (se for admin).
    //             Usado na página de Notificações.
    // ══════════════════════════════════════════════════════
    case 'completas':
        if (!$membro_id) { echo json_encode([]); exit; }

        // Verificar se o membro logado é admin
        $rowAdm = $conn->query("SELECT eh_admin FROM membros_familia WHERE id = $membro_id AND usuario_id = $usuario_id")->fetch_assoc();
        if (!$rowAdm) { echo json_encode([]); exit; }

        $notificacoes = [];

        // Se admin, adicionar pendências de membros como notificações especiais
        if ($rowAdm['eh_admin']) {
            $sqlPend = "SELECT
                            CONCAT('pendencia_', id) AS id,
                            nome_membro AS titulo,
                            CONCAT(papel, ' — Aguardando aprovação') AS descricao,
                            'pendencia_membro' AS tipo,
                            criado_em AS data_criacao,
                            0 AS lida
                        FROM pendencias_membros
                        WHERE usuario_id = $usuario_id AND status = 'pendente'
                        ORDER BY criado_em DESC";
            $resPend = $conn->query($sqlPend);
            if ($resPend) {
                while ($row = $resPend->fetch_assoc()) {
                    $notificacoes[] = $row;
                }
            }
        }

        // Notificações normais do usuário
        $sqlNotif = "SELECT id, titulo, descricao, tipo, data_criacao, lida
                     FROM notificacoes
                     WHERE usuario_id = $usuario_id
                     ORDER BY data_criacao DESC
                     LIMIT 20";
        $resNotif = $conn->query($sqlNotif);
        if ($resNotif) {
            while ($row = $resNotif->fetch_assoc()) {
                $notificacoes[] = $row;
            }
        }

        // Ordenar tudo por data decrescente (pendências + normais misturadas)
        usort($notificacoes, fn($a, $b) => strtotime($b['data_criacao']) - strtotime($a['data_criacao']));

        echo json_encode($notificacoes);
        break;

    // ══════════════════════════════════════════════════════
    // REGISTRAR — insere uma nova notificação para o usuário
    //             Chamado automaticamente ao criar eventos
    //             ou verificar eventos próximos (script.js)
    // ══════════════════════════════════════════════════════
    case 'registrar':
        $data = json_decode(file_get_contents('php://input'), true);

        if (empty($data['tipo']) || empty($data['titulo'])) {
            echo json_encode(['status' => 'erro', 'msg' => 'Dados incompletos']); exit;
        }

        $tipo         = $conn->real_escape_string(trim($data['tipo']));
        $titulo       = $conn->real_escape_string(trim($data['titulo']));
        $descricao    = $conn->real_escape_string(trim($data['descricao'] ?? ''));
        $referencia_id = isset($data['referencia_id']) ? intval($data['referencia_id']) : 'NULL';

        $sql = "INSERT INTO notificacoes (usuario_id, tipo, titulo, descricao, referencia_id)
                VALUES ($usuario_id, '$tipo', '$titulo', '$descricao', $referencia_id)";

        if ($conn->query($sql)) {
            echo json_encode(['status' => 'sucesso', 'id' => $conn->insert_id]);
        } else {
            echo json_encode(['status' => 'erro', 'msg' => $conn->error]);
        }
        break;

    // ══════════════════════════════════════════════════════
    // MARCAR_LIDA — marca uma notificação específica como
    //               lida pelo usuário atual
    // ══════════════════════════════════════════════════════
    case 'marcar_lida':
        $data          = json_decode(file_get_contents('php://input'), true);
        $notificacao_id = intval($data['notificacao_id'] ?? 0);

        if (!$notificacao_id) { echo json_encode(['status' => 'erro', 'msg' => 'ID inválido']); exit; }

        // WHERE inclui usuario_id por segurança (não pode marcar notif de outro)
        $conn->query("UPDATE notificacoes SET lida = TRUE WHERE id = $notificacao_id AND usuario_id = $usuario_id");
        echo json_encode(['status' => 'sucesso']);
        break;

    // ══════════════════════════════════════════════════════
    // Ação não reconhecida
    // ══════════════════════════════════════════════════════
    default:
        echo json_encode(['status' => 'erro', 'msg' => "Ação desconhecida: '$action'"]);
        break;
}

$conn->close();
?>
