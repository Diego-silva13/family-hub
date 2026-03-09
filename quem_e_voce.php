<?php
/**
 * quem_e_voce.php — Seletor de Membro
 * ═══════════════════════════════════════════
 * Página intermediária após login.
 * Péde que o usuário escolha qual membro da família ele é
 * e valida a senha daquele membro.
 * 
 * Fluxo:
 *  1. Usuário faz login (login.php)
 *  2. É redirecionado aqui (quem_e_voce.php)
 *  3. Vê grid visual de membros (com ícones emoji)
 *  4. Clica no membro desejado
 *  5. Modal pede a senha daquele membro
 *  6. Se correto: $_SESSION['membro_id'] é definido
 *  7. Se errado: mensagem de erro
 *  8. Depois vai para home.php
 * 
 * Pool de membros:
 *  - Mostra apenas membros ativos (status = 'ativo')
 *  - Ordenados por data de criação (mais antigos primeiro)
 *  - Com ícones emoji diferenciados por papel (Pai, Mãe, Filho)
 */
session_start();
require_once 'config/conexao.php';

// ★ VALIDAÇÃO 1: Se não fez login, volta para login
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

// ★ VALIDAÇÃO 2: Se já selecionou um membro, pode ir para home
if (isset($_SESSION['membro_id'])) {
    header("Location: home.php");
    exit;
}

$usuario_id = $_SESSION['usuario_id'];

// ★ BUSCAR PRIMEIRA CONTA DO USUÁRIO
// Um usuário pode ser admin de múltiplas contas, mas vamos usar a primeira
$sqlConta = "SELECT id FROM contas WHERE admin_id = $usuario_id AND status = 'ativa' LIMIT 1";
$resConta = $conn->query($sqlConta);

if ($resConta->num_rows == 0) {
    // Se não tem conta, redireciona para criar
    header("Location: membros.php");
    exit;
}

$conta = $resConta->fetch_assoc();
$conta_id = $conta['id'];
$_SESSION['conta_id'] = $conta_id;

// ★ BUSCAR MEMBROS DA CONTA
// Query retorna apenas membros ativos da conta do usuário
$sql = "SELECT id, nome, papel FROM membros_familia 
        WHERE conta_id = $conta_id AND status = 'ativo' 
        ORDER BY data_criacao ASC";
$result = $conn->query($sql);
$membros = [];

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $membros[] = $row;
    }
}

// Se não tem membros, redireciona para criar
if (empty($membros)) {
    header("Location: membros.php");
    exit;
}

// ★ PROCESSAR SUBMIT
// Quando usuário clica em um membro e valida a senha
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['membro_id'])) {
    $membro_id = intval($_POST['membro_id']);
    
    // Verificar se este membro pertence à conta
    $check = $conn->query("SELECT id FROM membros_familia WHERE id = $membro_id AND conta_id = $conta_id AND status = 'ativo'");
    
    if ($check->num_rows > 0) {
        if (isset($_POST['senha'])) {
            // Buscar a senha hasheada deste membro
            $result = $conn->query("SELECT senha FROM membros_familia WHERE id = $membro_id");
            $row = $result->fetch_assoc();
            
            // ★ VALIDAR SENHA COM HASH
            if (password_verify($_POST['senha'], $row['senha'])) {
                // ★ CRIAR SESSÃO DO MEMBRO
                $_SESSION['membro_id'] = $membro_id;
                $_SESSION['membro_nome'] = $_POST['membro_nome'] ?? '';
                header("Location: home.php");
                exit;
            } else {
                $erro = "Senha incorreta!";
            }
        }
    } else {
        $erro = "Membro inválido!";
    }
}

// ★ PROCESSAR SENHA DO ADMIN PARA CRIAR NOVO MEMBRO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_senha'])) {
    // Buscar a senha hasheada do admin (usuário logado)
    $result = $conn->query("SELECT senha FROM usuarios WHERE id = $usuario_id");
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // ★ VALIDAR SENHA DO ADMIN COM HASH
        if (password_verify($_POST['admin_senha'], $row['senha'])) {
            // Senha correta, redirecionar para membros.php
            header("Location: membros.php");
            exit;
        } else {
            $erro_admin = "Senha do administrador incorreta!";
        }
    } else {
        $erro_admin = "Administrador não encontrado!";
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quem é você? - FamilyHub</title>
    <?php include 'includes/head.php'; ?>
    <style>
        .selector-container {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--accent-green) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .selector-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            text-align: center;
        }
        
        .selector-card h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-blue);
            margin-bottom: 10px;
        }
        
        .selector-card p {
            color: #666;
            margin-bottom: 30px;
            font-size: 1rem;
        }
        
        .member-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .member-btn {
            background: #f0f9ff;
            border: 2px solid #e0e7ff;
            border-radius: 15px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .member-btn:hover {
            background: var(--primary-blue);
            border-color: var(--primary-blue);
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3);
        }
        
        .member-btn:hover .member-icon,
        .member-btn:hover .member-name {
            color: white;
        }
        
        .member-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
            transition: color 0.3s ease;
        }
        
        .member-name {
            font-weight: 600;
            color: var(--primary-blue);
            font-size: 0.9rem;
            transition: color 0.3s ease;
        }
        
        .member-papel {
            font-size: 0.75rem;
            color: #999;
            margin-top: 5px;
        }
        
        .password-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .password-modal.active {
            display: flex;
        }
        
        .password-form {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 400px;
            width: 90%;
        }
        
        .password-form h3 {
            color: var(--primary-blue);
            margin-bottom: 20px;
        }
        
        .password-form input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 1rem;
        }
        
        .password-form input:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .button-group {
            display: flex;
            gap: 10px;
        }
        
        .button-group button {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-confirmar {
            background: var(--primary-blue);
            color: white;
        }
        
        .btn-confirmar:hover {
            background: #2563eb;
        }
        
        .btn-cancelar {
            background: #f0f0f0;
            color: #666;
        }
        
        .btn-cancelar:hover {
            background: #e0e0e0;
        }
        
        .link-criar {
            color: var(--primary-blue);
            text-decoration: none;
            font-weight: 600;
            margin-top: 20px;
            display: inline-block;
            background: none;
            border: none;
            cursor: pointer;
            font-size: inherit;
        }
        
        .link-criar:hover {
            text-decoration: underline;
        }
        
        .erro-msg {
            background: #fee2e2;
            color: #dc2626;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: <?php echo isset($erro) ? 'block' : 'none'; ?>;
        }
    </style>
</head>
<body>
    <div class="selector-container">
        <div class="selector-card">
            <h1>👥 Quem é você?</h1>
            <p>Selecione qual membro da família é você</p>
            
            <?php if (isset($erro)): ?>
                <div class="erro-msg"><?php echo htmlspecialchars($erro); ?></div>
            <?php endif; ?>
            
            <?php if (isset($erro_admin)): ?>
                <div class="erro-msg"><?php echo htmlspecialchars($erro_admin); ?></div>
            <?php endif; ?>
            
            <div class="member-grid">
                <?php foreach ($membros as $membro): ?>
                    <div class="member-btn" onclick="selecionarMembro(<?php echo $membro['id']; ?>, '<?php echo htmlspecialchars($membro['nome']); ?>')">
                        <div class="member-icon">
                            <?php 
                            $papelIcon = [
                                'Pai' => '👨‍⚕️',
                                'Mãe' => '👩‍⚕️',
                                'Filho' => '👦',
                                'Filha' => '👧'
                            ];
                            echo $papelIcon[$membro['papel']] ?? '👤';
                            ?>
                        </div>
                        <div class="member-name"><?php echo htmlspecialchars($membro['nome']); ?></div>
                        <div class="member-papel"><?php echo htmlspecialchars($membro['papel']); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <button type="button" class="link-criar" onclick="abrirModalAdmin()">+ Adicionar Novo Membro</button>
        </div>
    </div>
    
    <!-- Modal de Senha -->
    <div class="password-modal" id="passwordModal">
        <div class="password-form">
            <h3 id="modalTitle">Digite sua senha</h3>
            <form method="POST">
                <input type="hidden" id="membroId" name="membro_id">
                <input type="hidden" id="membroNome" name="membro_nome">
                <input type="password" id="senhaInput" name="senha" placeholder="Sua senha..." required>
                <div class="button-group">
                    <button type="button" class="btn-cancelar" onclick="fecharModal()">Cancelar</button>
                    <button type="submit" class="btn-confirmar">Entrar</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal de Senha do Admin -->
    <div class="password-modal" id="adminModal">
        <div class="password-form">
            <h3>Digite a senha do administrador</h3>
            <form method="POST">
                <input type="password" name="admin_senha" placeholder="Senha do administrador..." required>
                <div class="button-group">
                    <button type="button" class="btn-cancelar" onclick="fecharModalAdmin()">Cancelar</button>
                    <button type="submit" class="btn-confirmar">Entrar</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function selecionarMembro(membroId, membroNome) {
            document.getElementById('membroId').value = membroId;
            document.getElementById('membroNome').value = membroNome;
            document.getElementById('modalTitle').textContent = `Olá ${membroNome}! Digite sua senha`;
            document.getElementById('senhaInput').value = '';
            document.getElementById('passwordModal').classList.add('active');
            document.getElementById('senhaInput').focus();
        }
        
        function fecharModal() {
            document.getElementById('passwordModal').classList.remove('active');
        }
        
        function abrirModalAdmin() {
            document.getElementById('adminModal').classList.add('active');
        }
        
        function fecharModalAdmin() {
            document.getElementById('adminModal').classList.remove('active');
        }
        
        // Fechar ao clicar fora
        document.getElementById('passwordModal').addEventListener('click', function(e) {
            if (e.target === this) {
                fecharModal();
            }
        });
        
        document.getElementById('adminModal').addEventListener('click', function(e) {
            if (e.target === this) {
                fecharModalAdmin();
            }
        });
    </script>
</body>
</html>
