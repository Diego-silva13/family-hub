<?php
/**
 * cadastrar.php — Criar Nova Conta
 * ═════════════════════════════════════════════════
 * 
 * Qualquer um pode criar uma CONTA (ativa automaticamente)
 * 
 * Fluxo:
 *  1. Preencher email/senha/nome
 *  2. Criar usuário com status='ativo'
 *  3. Criar conta com este usuário como admin
 *  4. Criar primeiro membro (admin da conta)
 *  5. Redirecionar para login
 */
require 'config/conexao.php';
$erro = "";
$sucesso = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome  = trim($_POST['nome']  ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');
    $papel = trim($_POST['papel'] ?? 'Pai');

    // Validar campos
    if (strlen($nome) < 2) {
        $erro = "Nome deve ter pelo menos 2 caracteres.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "E-mail inválido.";
    } elseif (strlen($senha) < 4) {
        $erro = "Senha deve ter pelo menos 4 caracteres.";
    } else {
        // Verificar se email já existe
        $check = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            $erro = "Este e-mail já está cadastrado!";
        } else {
            // Hash da senha
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

            // ★ CRIAR NOVO USUÁRIO (sempre ativo)
            $stmt = $conn->prepare(
                "INSERT INTO usuarios (nome, email, senha, papel, status) VALUES (?, ?, ?, ?, 'ativo')"
            );
            $stmt->bind_param("ssss", $nome, $email, $senhaHash, $papel);

            if ($stmt->execute()) {
                $novoUsuarioId = $conn->insert_id;

                // ★ CRIAR CONTA COM ESTE USUÁRIO COMO ADMIN
                $nomeConta = $conn->real_escape_string($nome . " - Família");
                $sqlConta = "INSERT INTO contas (nome, admin_id, status) VALUES ('$nomeConta', $novoUsuarioId, 'ativa')";
                
                if ($conn->query($sqlConta)) {
                    $novaContaId = $conn->insert_id;

                    // ★ CRIAR PRIMEIRO MEMBRO (ADMIN DA CONTA)
                    $nomeS  = $conn->real_escape_string($nome);
                    $papelS = $conn->real_escape_string($papel);
                    $senhaMembroHash = password_hash($senha, PASSWORD_BCRYPT);
                    
                    $sqlMembro = "INSERT INTO membros_familia (conta_id, usuario_id, nome, papel, senha, eh_admin, status)
                                  VALUES ($novaContaId, $novoUsuarioId, '$nomeS', '$papelS', '$senhaMembroHash', 1, 'ativo')";
                    
                    if ($conn->query($sqlMembro)) {
                        $sucesso = "✅ Conta criada com sucesso! Você agora é o administrador.";
                        header("refresh:2;url=login.php");
                    } else {
                        $erro = "Erro ao criar membro: " . $conn->error;
                    }
                } else {
                    $erro = "Erro ao criar conta: " . $conn->error;
                }
            } else {
                $erro = "Erro ao criar usuário: " . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <title>Criar Conta - FamilyHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-body:#F3F4F6; --primary-blue:#2563EB; --accent-green:#10B981;
            --sidebar-bg:#1e3a8a; --text-dark:#1F2937; --text-muted:#6B7280; --white:#ffffff;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--accent-green) 100%);
            min-height:100vh; display:flex; align-items:center; justify-content:center;
            font-family:'Inter','Segoe UI',Tahoma,Geneva,Verdana,sans-serif; padding:20px;
        }
        .register-container { width:100%; max-width:460px; }
        .register-card {
            background:var(--white); border-radius:20px;
            box-shadow:0 20px 60px rgba(0,0,0,.3); overflow:hidden;
            animation:slideUp .5s ease-out;
        }
        @keyframes slideUp { from{opacity:0;transform:translateY(30px)} to{opacity:1;transform:translateY(0)} }
        .register-header {
            background:linear-gradient(135deg, var(--primary-blue) 0%, var(--accent-green) 100%);
            color:var(--white); padding:40px 20px; text-align:center;
        }
        .register-header i  { font-size:3rem; margin-bottom:15px; display:block; }
        .register-header h2 { font-size:26px; font-weight:700; margin:0; }
        .register-header p  { font-size:.9rem; opacity:.85; margin-top:8px; }
        .register-body  { padding:30px 30px 10px; }
        .form-label {
            font-size:12px; font-weight:700; color:var(--text-muted);
            text-transform:uppercase; letter-spacing:.5px; margin-bottom:6px; display:block;
        }
        .form-control, .form-select {
            border:2px solid #e5e7eb; border-radius:10px;
            padding:12px 16px; font-size:15px; transition:all .3s; background:var(--bg-body);
        }
        .form-control:focus, .form-select:focus {
            border-color:var(--primary-blue); background:var(--white);
            box-shadow:0 0 0 3px rgba(37,99,235,.12);
        }
        .btn-register {
            background:linear-gradient(135deg, var(--primary-blue) 0%, var(--accent-green) 100%);
            border:none; border-radius:10px; padding:14px; font-size:16px; font-weight:700;
            color:var(--white); width:100%; cursor:pointer; transition:all .3s;
            margin-top:8px; letter-spacing:.5px;
        }
        .btn-register:hover { transform:translateY(-2px); box-shadow:0 10px 25px rgba(37,99,235,.4); }
        .alert { border-radius:10px; border:none; margin-bottom:16px; }
        .register-footer { padding:16px 30px 28px; text-align:center; }
        .register-footer a { color:var(--primary-blue); text-decoration:none; font-weight:600; }
        .register-footer a:hover { color:var(--accent-green); }
        .divider { color:#ccc; margin:0 0 12px; font-size:.9rem; }
        .info-box {
            background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px;
            padding:14px 16px; margin-bottom:20px; font-size:.88rem; color:#1e40af;
        }
        .info-box strong { display:block; margin-bottom:4px; }
    </style>
</head>
<body>
<div class="register-container">
    <div class="register-card">
        <div class="register-header">
            <i class="fas fa-user-plus"></i>
            <h2>Criar Conta</h2>
            <p>Junte-se ao FamilyHub agora mesmo!</p>
        </div>
        <div class="register-body">
            <div class="info-box">
                <strong>ℹ️ Como Funciona:</strong>
                Qualquer um pode criar uma conta! Você será automaticamente o administrador e poderá convidar outros membros da família.
            </div>

            <?php if (!empty($sucesso)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= $sucesso; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($erro)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= $erro; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label">Nome Completo</label>
                    <input type="text" name="nome" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">E-mail</label>
                    <input type="email" name="email" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Senha</label>
                    <input type="password" name="senha" class="form-control" minlength="4" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Seu Papel na Família</label>
                    <select name="papel" class="form-select">
                        <option value="Pai">Pai</option>
                        <option value="Mãe">Mãe</option>
                        <option value="Filho">Filho</option>
                    </select>
                </div>

                <button type="submit" class="btn-register">Criar Conta</button>
            </form>
        </div>
        <div class="register-footer">
            Já tem conta? <a href="login.php">Faça login aqui</a>
        </div>
    </div>
</div>
</body>
</html>

