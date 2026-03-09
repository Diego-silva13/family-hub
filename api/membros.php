<?php
/**
 * api/membros.php — API de Gerenciamento de Membros
 * ──────────────────────────────────────────────────
 * Gerencia membros da conta via ?action=<ação>.
 *
 * Ações:
 *   GET  ?action=listar          — lista membros ativos da conta
 *   POST ?action=editar          — edita nome e papel de um membro
 *   POST ?action=excluir         — exclui um membro (somente admin)
 *   POST ?action=alterar_status  — ativa/desativa um membro (somente admin)
 */

header('Content-Type: application/json');
session_start();
require_once '../config/conexao.php';

if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['conta_id'])) {
    echo json_encode(['status' => 'erro', 'msg' => 'Não autenticado']);
    exit;
}

$usuario_id = intval($_SESSION['usuario_id']);
$conta_id = intval($_SESSION['conta_id']);

$action = $_GET['action'] ?? '';

switch ($action) {

    // LISTAR — retorna todos os membros ativos da conta
    case 'listar':
        $sql    = "SELECT id, nome, papel
                   FROM membros_familia
                   WHERE conta_id = $conta_id AND status = 'ativo'
                   ORDER BY data_criacao ASC";
        $result = $conn->query($sql);
        $membros = [];
        while ($row = $result->fetch_assoc()) {
            $membros[] = $row;
        }
        echo json_encode($membros);
        break;

    // EDITAR — edita nome e papel de um membro
    case 'editar':
        $data      = json_decode(file_get_contents('php://input'), true);
        $membro_id = intval($data['membro_id'] ?? 0);
        $nome      = trim($data['nome'] ?? '');
        $papel     = trim($data['papel'] ?? '');

        if (!$membro_id || strlen($nome) < 2) {
            echo json_encode(['status' => 'erro', 'msg' => 'Dados inválidos']); exit;
        }

        // Confirmar que o membro pertence a esta conta
        $check = $conn->query("SELECT id, usuario_id FROM membros_familia WHERE id = $membro_id AND conta_id = $conta_id");
        if (!$check->num_rows) {
            echo json_encode(['status' => 'erro', 'msg' => 'Membro não encontrado ou fora da conta']); exit;
        }
        $membroRow = $check->fetch_assoc();

        // Permissão: admin da conta OU o próprio membro (usuário logado representando esse membro)
        $isAdmin = $conn->query("SELECT id FROM membros_familia WHERE conta_id = $conta_id AND usuario_id = $usuario_id AND eh_admin = 1 AND status = 'ativo'")->num_rows > 0;
        $sessMembroId = intval($_SESSION['membro_id'] ?? 0);
        if (! $isAdmin && $sessMembroId !== $membro_id) {
            echo json_encode(['status' => 'erro', 'msg' => 'Sem permissão para editar este membro']); exit;
        }

        $nomeSafe  = $conn->real_escape_string($nome);
        $papelSafe = $conn->real_escape_string($papel);

        $conn->query("UPDATE membros_familia SET nome = '$nomeSafe', papel = '$papelSafe' WHERE id = $membro_id AND conta_id = $conta_id");
        echo json_encode(['status' => 'ok', 'msg' => 'Membro atualizado!']);
        break;

    // EXCLUIR — remove um membro (somente admin)
    case 'excluir':
        $data      = json_decode(file_get_contents('php://input'), true);
        $membro_id = intval($data['membro_id'] ?? 0);

        if (!$membro_id) { echo json_encode(['status' => 'erro', 'msg' => 'ID inválido']); exit; }

        // Verificar se o usuário é admin da conta
        $adm = $conn->query("SELECT id FROM membros_familia WHERE conta_id = $conta_id AND usuario_id = $usuario_id AND eh_admin = 1 AND status = 'ativo'");
        if (!$adm->num_rows) {
            echo json_encode(['status' => 'erro', 'msg' => 'Somente administradores podem excluir']); exit;
        }

        // Confirmar existência do membro
        $alvo = $conn->query("SELECT id, eh_admin FROM membros_familia WHERE id = $membro_id AND conta_id = $conta_id")->fetch_assoc();
        if (!$alvo) { echo json_encode(['status' => 'erro', 'msg' => 'Membro não encontrado']); exit; }

        // Impedir exclusão do último admin
        if ($alvo['eh_admin']) {
            $qtdAdmins = $conn->query("SELECT COUNT(*) AS c FROM membros_familia WHERE conta_id = $conta_id AND eh_admin = 1 AND status = 'ativo'")->fetch_assoc()['c'];
            if ($qtdAdmins <= 1) {
                echo json_encode(['status' => 'erro', 'msg' => 'Não é possível excluir o único administrador']); exit;
            }
        }

        $res = $conn->query("DELETE FROM membros_familia WHERE id = $membro_id AND conta_id = $conta_id");
        if ($res && $conn->affected_rows > 0) {
            echo json_encode(['status' => 'ok', 'msg' => 'Membro excluído!']);
        } else {
            $err = $conn->error ?: 'Falha ao excluir membro.';
            echo json_encode(['status' => 'erro', 'msg' => $err]);
        }
        break;

    // ALTERAR_STATUS — ativa ou desativa um membro
    case 'alterar_status':
        $data      = json_decode(file_get_contents('php://input'), true);
        $membro_id = intval($data['membro_id'] ?? 0);
        $status    = $data['status'] ?? '';

        if (!$membro_id || !in_array($status, ['ativo', 'inativo'])) {
            echo json_encode(['status' => 'erro', 'msg' => 'Dados inválidos']); exit;
        }

        // Verificar se o membro pertence à conta
        $alvo = $conn->query("SELECT id, eh_admin, status FROM membros_familia WHERE id = $membro_id AND conta_id = $conta_id")->fetch_assoc();
        if (!$alvo) {
            echo json_encode(['status' => 'erro', 'msg' => 'Membro não encontrado']); exit;
        }

        // Verificar permissão
        $adm = $conn->query("SELECT id FROM membros_familia WHERE conta_id = $conta_id AND usuario_id = $usuario_id AND eh_admin = 1 AND status = 'ativo'");
        $isAdmin = $adm->num_rows > 0;

        // Membro da sessão
        $membro_id_sessao = intval($_SESSION['membro_id'] ?? 0);

        // Não-admin só pode desativar a si mesmo
        if (!$isAdmin) {
            if ($membro_id_sessao !== $membro_id || $status !== 'inativo') {
                echo json_encode(['status' => 'erro', 'msg' => 'Sem permissão para alterar este status']); exit;
            }
        }

        // Não pode desativar o único admin
        if ($status === 'inativo' && $alvo['eh_admin']) {
            $qtd = $conn->query("SELECT COUNT(*) AS c FROM membros_familia WHERE conta_id = $conta_id AND eh_admin = 1 AND status = 'ativo'")->fetch_assoc()['c'];
            if ($qtd <= 1) {
                echo json_encode(['status' => 'erro', 'msg' => 'Não é possível desativar o único administrador']); exit;
            }
        }

        $statusSafe = $conn->real_escape_string($status);
        $conn->query("UPDATE membros_familia SET status = '$statusSafe' WHERE id = $membro_id AND conta_id = $conta_id");
        echo json_encode(['status' => 'ok', 'msg' => 'Status atualizado!']);
        break;

    // EDITAR_CONTA — edita nome, email e papel de um usuário
    case 'editar_conta':
        $data      = json_decode(file_get_contents('php://input'), true);
        $usuario_id_edit = intval($data['usuario_id'] ?? 0);
        $nome      = trim($data['nome'] ?? '');
        $email     = trim($data['email'] ?? '');
        $papel     = trim($data['papel'] ?? '');

        if (!$usuario_id_edit || strlen($nome) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || empty($papel)) {
            echo json_encode(['status' => 'erro', 'msg' => 'Dados inválidos']); exit;
        }

        // Verificar se o usuário pertence a esta conta
        $check = $conn->query("SELECT u.id FROM usuarios u JOIN membros_familia mf ON u.id = mf.usuario_id WHERE u.id = $usuario_id_edit AND mf.conta_id = $conta_id");
        if (!$check->num_rows) {
            echo json_encode(['status' => 'erro', 'msg' => 'Usuário não encontrado ou fora da conta']); exit;
        }

        // Permissão: admin da conta OU o próprio usuário
        $isAdmin = $conn->query("SELECT id FROM membros_familia WHERE conta_id = $conta_id AND usuario_id = $usuario_id AND eh_admin = 1 AND status = 'ativo'")->num_rows > 0;
        if (!$isAdmin && $usuario_id !== $usuario_id_edit) {
            echo json_encode(['status' => 'erro', 'msg' => 'Sem permissão para editar esta conta']); exit;
        }

        // Verificar email único
        $emailCheck = $conn->query("SELECT id FROM usuarios WHERE email = '$email' AND id != $usuario_id_edit");
        if ($emailCheck->num_rows > 0) {
            echo json_encode(['status' => 'erro', 'msg' => 'Email já em uso']); exit;
        }

        $nomeSafe  = $conn->real_escape_string($nome);
        $emailSafe = $conn->real_escape_string($email);
        $papelSafe = $conn->real_escape_string($papel);

        $conn->query("UPDATE usuarios SET nome = '$nomeSafe', email = '$emailSafe', papel = '$papelSafe' WHERE id = $usuario_id_edit");
        echo json_encode(['status' => 'ok', 'msg' => 'Conta atualizada!']);
        break;

    // EXCLUIR_CONTA — remove um usuário (somente admin)
    case 'excluir_conta':
        $data      = json_decode(file_get_contents('php://input'), true);
        $usuario_id_del = intval($data['usuario_id'] ?? 0);

        if (!$usuario_id_del) { echo json_encode(['status' => 'erro', 'msg' => 'ID inválido']); exit; }

        // Verificar se o usuário é admin da conta
        $adm = $conn->query("SELECT id FROM membros_familia WHERE conta_id = $conta_id AND usuario_id = $usuario_id AND eh_admin = 1 AND status = 'ativo'");
        if (!$adm->num_rows) {
            echo json_encode(['status' => 'erro', 'msg' => 'Somente administradores podem excluir']); exit;
        }

        // Impedir exclusão de si mesmo
        if ($usuario_id_del == $usuario_id) {
            echo json_encode(['status' => 'erro', 'msg' => 'Não é possível excluir sua própria conta']); exit;
        }

        // Verificar se é admin
        $isAdminDel = $conn->query("SELECT id FROM membros_familia WHERE conta_id = $conta_id AND usuario_id = $usuario_id_del AND eh_admin = 1 AND status = 'ativo'")->num_rows > 0;
        if ($isAdminDel) {
            $qtdAdmins = $conn->query("SELECT COUNT(*) AS c FROM membros_familia WHERE conta_id = $conta_id AND eh_admin = 1 AND status = 'ativo'")->fetch_assoc()['c'];
            if ($qtdAdmins <= 1) {
                echo json_encode(['status' => 'erro', 'msg' => 'Não é possível excluir o único administrador']); exit;
            }
        }

        $res = $conn->query("DELETE FROM usuarios WHERE id = $usuario_id_del");
        if ($res && $conn->affected_rows > 0) {
            echo json_encode(['status' => 'ok', 'msg' => 'Conta excluída!']);
        } else {
            $err = $conn->error ?: 'Falha ao excluir conta.';
            echo json_encode(['status' => 'erro', 'msg' => $err]);
        }
        break;

    // ALTERAR_STATUS_CONTA — ativa ou desativa um usuário (admin pode qualquer um; não-admin só a si mesmo para desativar)
    case 'alterar_status_conta':
        $data      = json_decode(file_get_contents('php://input'), true);
        $usuario_id_status = intval($data['usuario_id'] ?? 0);
        $status    = $data['status'] ?? '';

        if (!$usuario_id_status || !in_array($status, ['ativo', 'inativo'])) {
            echo json_encode(['status' => 'erro', 'msg' => 'Dados inválidos']); exit;
        }

        // Verificar admin
        $adm = $conn->query("SELECT id FROM membros_familia WHERE conta_id = $conta_id AND usuario_id = $usuario_id AND eh_admin = 1 AND status = 'ativo'");
        $isAdmin = $adm->num_rows > 0;

        // Não-admin só pode desativar a si mesmo (nunca ativar)
        if (!$isAdmin) {
            if ($usuario_id_status !== $usuario_id || $status !== 'inativo') {
                echo json_encode(['status' => 'erro', 'msg' => 'Sem permissão para alterar este status']); exit;
            }
        }

        // Se for desativar, verificar se não é o último admin
        if ($status === 'inativo') {
            $isAdminStatus = $conn->query("SELECT id FROM membros_familia WHERE conta_id = $conta_id AND usuario_id = $usuario_id_status AND eh_admin = 1 AND status = 'ativo'")->num_rows > 0;
            if ($isAdminStatus) {
                $qtd = $conn->query("SELECT COUNT(*) AS c FROM membros_familia WHERE conta_id = $conta_id AND eh_admin = 1 AND status = 'ativo'")->fetch_assoc()['c'];
                if ($qtd <= 1) {
                    echo json_encode(['status' => 'erro', 'msg' => 'Não é possível desativar o único administrador']); exit;
                }
            }
        }

        $statusSafe = $conn->real_escape_string($status);
        $conn->query("UPDATE usuarios SET status = '$statusSafe' WHERE id = $usuario_id_status");
        echo json_encode(['status' => 'ok', 'msg' => 'Status da conta atualizado!']);
        break;

    default:
        echo json_encode(['status' => 'erro', 'msg' => "Ação desconhecida: '$action'"]);
        break;
}

$conn->close();
?>
