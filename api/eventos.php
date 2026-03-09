<?php
/**
 * api/eventos.php — API unificada de Eventos (Atividades)
 * ─────────────────────────────────────────────────────────
 * Todas as operações de eventos passam por aqui usando o
 * parâmetro ?action=<ação> na URL.
 *
 * Ações disponíveis:
 *   GET  ?action=listar        — lista eventos do usuário (com filtro de visibilidade por membro)
 *   GET  ?action=listar_todos  — lista todos com status do membro atual
 *   POST ?action=salvar        — cria um novo evento
 *   POST ?action=deletar       — exclui um evento (e seus vínculos)
 *   POST ?action=atualizar_status — muda o status do evento para o membro atual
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
$conta_id   = intval($_SESSION['conta_id'] ?? 0);

// Se não tem conta_id, não pode prosseguir
if ($conta_id <= 0) {
    echo json_encode(['status' => 'erro', 'msg' => 'Conta não definida. Faça login novamente.']);
    exit;
}

// ── Roteamento ────────────────────────────────────────────
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // ══════════════════════════════════════════════════════
    // LISTAR — retorna os eventos visíveis para o membro
    // Regra: evento sem entradas em visibilidade_evento
    //        é visível para TODOS; se tiver entradas, só
    //        para os membros listados.
    // ══════════════════════════════════════════════════════
    case 'listar':
        // Verificar se a tabela existe antes de consultar
        if (!$conn->query("SHOW TABLES LIKE 'atividades'")->num_rows) {
            echo json_encode(['status' => 'erro', 'msg' => 'Tabela atividades não existe']);
            exit;
        }

        if ($membro_id > 0) {
            // Membro logado: aplica filtro de visibilidade
            $sql = "
                SELECT a.*
                FROM atividades a
                WHERE a.usuario_id = $usuario_id
                  AND a.conta_id = $conta_id
                  AND (
                      -- Sem restrição de visibilidade → visível para todos
                      NOT EXISTS (SELECT 1 FROM visibilidade_evento ve WHERE ve.evento_id = a.id)
                      OR
                      -- Com restrição → só se este membro estiver na lista
                      EXISTS (SELECT 1 FROM visibilidade_evento ve WHERE ve.evento_id = a.id AND ve.membro_id = $membro_id)
                  )
                ORDER BY a.data_evento ASC, a.hora_evento ASC
            ";
        } else {
            // Sem membro selecionado: retorna todos os eventos
            $sql = "SELECT * FROM atividades WHERE usuario_id = $usuario_id AND conta_id = $conta_id ORDER BY data_evento ASC, hora_evento ASC";
        }

        $result = $conn->query($sql);
        if (!$result) {
            echo json_encode(['status' => 'erro', 'msg' => $conn->error]);
            exit;
        }

        $eventos = [];
        while ($row = $result->fetch_assoc()) {
            $eventos[] = $row;
        }
        echo json_encode($eventos);
        break;

    // ══════════════════════════════════════════════════════
    // LISTAR_TODOS — retorna todos os eventos com o status
    //                atual do membro logado em cada um
    // ══════════════════════════════════════════════════════
    case 'listar_todos':
        if (!$membro_id) {
            echo json_encode([]);
            exit;
        }

        // JOIN com status_evento para trazer o status do membro;
        // COALESCE define 'pendente' como padrão quando não há registro
        $sql = "
            SELECT
                a.id AS evento_id,
                a.titulo,
                a.data_evento,
                a.hora_evento,
                a.tipo,
                a.cor_hex,
                COALESCE(se.status, 'pendente') AS status
            FROM atividades a
            LEFT JOIN status_evento se ON a.id = se.evento_id AND se.membro_id = $membro_id
            WHERE a.usuario_id = $usuario_id AND a.conta_id = $conta_id
            ORDER BY a.data_evento DESC, a.hora_evento DESC
        ";

        $result = $conn->query($sql);
        $eventos = [];
        while ($row = $result->fetch_assoc()) {
            $eventos[] = $row;
        }
        echo json_encode($eventos);
        break;

    // ══════════════════════════════════════════════════════
    // SALVAR — cria um novo evento com visibilidade e
    //          notificação automática
    // ══════════════════════════════════════════════════════
    case 'salvar':
        $data = json_decode(file_get_contents('php://input'), true);

        // Validações básicas
        if (empty($data['titulo'])) { echo json_encode(['status' => 'erro', 'msg' => 'Título obrigatório']); exit; }
        if (empty($data['data']))   { echo json_encode(['status' => 'erro', 'msg' => 'Data obrigatória']);   exit; }

        $titulo      = $conn->real_escape_string(trim($data['titulo']));
        $data_evento = $conn->real_escape_string(trim($data['data']));
        $tipo        = $conn->real_escape_string(trim($data['tipo'] ?? 'Escola'));
        $hora        = (!empty($data['hora'])) ? $conn->real_escape_string(trim($data['hora'])) : null;
        $membros_vis = (isset($data['membros']) && is_array($data['membros'])) ? $data['membros'] : [];
        $visibilidade = $data['visibilidade'] ?? 'privado'; // privado, selecionados ou todos

        // Cor automática por tipo de evento
        $cor = match ($tipo) {
            'Esporte' => '#10B981',
            'Social'  => '#EF4444',
            'Saúde'   => '#F59E0B',
            default   => '#3b82f6',
        };

        // Validar formato de data (YYYY-MM-DD)
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_evento)) {
            echo json_encode(['status' => 'erro', 'msg' => 'Formato de data inválido']); exit;
        }

        // Montar SQL respeitando hora nula
        $horaSQL = $hora ? "'$hora'" : 'NULL';
        $sql = "INSERT INTO atividades (conta_id, usuario_id, titulo, data_evento, hora_evento, tipo, cor_hex, criado_por_membro_id)
                VALUES ($conta_id, $usuario_id, '$titulo', '$data_evento', $horaSQL, '$tipo', '$cor', $membro_id)";

        if (!$conn->query($sql)) {
            echo json_encode(['status' => 'erro', 'msg' => $conn->error]); exit;
        }

        $atividade_id = $conn->insert_id;

        // Lidar com visibilidade baseado no tipo selecionado
        if ($visibilidade === 'privado') {
            // ★ PRIVADO: Apenas o criador pode ver
            if ($membro_id > 0) {
                $conn->query("INSERT IGNORE INTO visibilidade_evento (evento_id, membro_id) VALUES ($atividade_id, $membro_id)");
                $conn->query("INSERT IGNORE INTO status_evento (evento_id, membro_id, status) VALUES ($atividade_id, $membro_id, 'pendente')");
            }
        } else if ($visibilidade === 'selecionados') {
            // ★ SELECIONADOS: Criador + membros escolhidos
            if ($membro_id > 0) {
                $conn->query("INSERT IGNORE INTO visibilidade_evento (evento_id, membro_id) VALUES ($atividade_id, $membro_id)");
                $conn->query("INSERT IGNORE INTO status_evento (evento_id, membro_id, status) VALUES ($atividade_id, $membro_id, 'pendente')");
            }

            // Adicionar membros selecionados
            foreach ($membros_vis as $mem_id) {
                $mem_id = intval($mem_id);
                if ($mem_id === $membro_id) continue; // criador já foi adicionado
                $check = $conn->query("SELECT id FROM membros_familia WHERE id = $mem_id AND conta_id = $conta_id AND status = 'ativo'");
                if ($check && $check->num_rows > 0) {
                    $conn->query("INSERT IGNORE INTO visibilidade_evento (evento_id, membro_id) VALUES ($atividade_id, $mem_id)");
                    $conn->query("INSERT IGNORE INTO status_evento (evento_id, membro_id, status) VALUES ($atividade_id, $mem_id, 'pendente')");
                }
            }
        } else if ($visibilidade === 'todos') {
            // ★ TODOS: Não inserir em visibilidade_evento (vai aparecer para todos por padrão)
            // Mas ainda criar status para o criador
            if ($membro_id > 0) {
                $conn->query("INSERT IGNORE INTO status_evento (evento_id, membro_id, status) VALUES ($atividade_id, $membro_id, 'pendente')");
            }
        }

        // Registrar notificação de criação
        $dataFmt = (new DateTime($data_evento))->format('d/m/Y');
        $horaFmt = $hora ? date('H:i', strtotime($hora)) : 'Sem hora';
        $descNotif = $conn->real_escape_string("Evento \"$titulo\" criado para $dataFmt às $horaFmt");
        $conn->query("INSERT INTO notificacoes (usuario_id, tipo, titulo, descricao, referencia_id)
                      VALUES ($usuario_id, 'evento_criado', '$titulo', '$descNotif', $atividade_id)");

        echo json_encode(['status' => 'sucesso', 'id' => $atividade_id]);
        break;

    // ══════════════════════════════════════════════════════
    // DELETAR — remove o evento e todos os registros
    //           vinculados (visibilidade, status)
    // ══════════════════════════════════════════════════════
    case 'deletar':
        $data = json_decode(file_get_contents('php://input'), true);
        $evento_id = intval($data['evento_id'] ?? 0);

        if (!$evento_id) { echo json_encode(['status' => 'erro', 'msg' => 'ID inválido']); exit; }

        // Confirmar que o evento pertence à conta do usuário
        $check = $conn->query("SELECT id FROM atividades WHERE id = $evento_id AND usuario_id = $usuario_id AND conta_id = $conta_id");
        if (!$check->num_rows) { echo json_encode(['status' => 'erro', 'msg' => 'Evento não encontrado']); exit; }

        // Remover dependências antes do evento principal
        $conn->query("DELETE FROM visibilidade_evento WHERE evento_id = $evento_id");
        $conn->query("DELETE FROM status_evento WHERE evento_id = $evento_id");
        $conn->query("DELETE FROM atividades WHERE id = $evento_id");

        echo json_encode(['status' => 'sucesso', 'msg' => 'Evento deletado']);
        break;

    // ══════════════════════════════════════════════════════
    // ATUALIZAR_STATUS — altera o status de um evento
    //                    para o membro atualmente logado
    // ══════════════════════════════════════════════════════
    case 'atualizar_status':
        if (!$membro_id) { echo json_encode(['status' => 'erro', 'msg' => 'Membro não selecionado']); exit; }

        $data      = json_decode(file_get_contents('php://input'), true);
        $evento_id = intval($data['evento_id'] ?? 0);
        $novo_st   = $conn->real_escape_string($data['novo_status'] ?? '');

        // Validar status permitidos
        $permitidos = ['pendente', 'em_progresso', 'feito', 'adiado', 'cancelado', 'atrasado'];
        if (!$evento_id || !in_array($novo_st, $permitidos)) {
            echo json_encode(['status' => 'erro', 'msg' => 'Dados inválidos']); exit;
        }

        // Confirmar que o evento pertence à conta do usuário
        $check = $conn->query("SELECT id FROM atividades WHERE id = $evento_id AND usuario_id = $usuario_id AND conta_id = $conta_id");
        if (!$check->num_rows) { echo json_encode(['status' => 'erro', 'msg' => 'Evento não encontrado']); exit; }

        // Se marcado como feito, registrar data de conclusão
        $conclusaoSQL = $novo_st === 'feito' ? 'data_conclusao = NOW(),' : '';

        $sqlUp = "UPDATE status_evento
                  SET status = '$novo_st', $conclusaoSQL atualizado_em = NOW()
                  WHERE evento_id = $evento_id AND membro_id = $membro_id";
        $conn->query($sqlUp);

        // Se não havia registro, inserir um novo
        if ($conn->affected_rows === 0) {
            $concl = $novo_st === 'feito' ? 'NOW()' : 'NULL';
            $conn->query("INSERT INTO status_evento (evento_id, membro_id, status, data_conclusao, atualizado_em)
                          VALUES ($evento_id, $membro_id, '$novo_st', $concl, NOW())");
        }

        echo json_encode(['status' => 'sucesso', 'msg' => 'Status atualizado']);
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
