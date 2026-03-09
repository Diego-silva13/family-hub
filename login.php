<?php
/**
 * login.php — Autenticação de Usuário
 */
session_start();
require 'config/conexao.php';
$erro = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $stmt = $conn->prepare("SELECT id, nome, senha, status FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $_POST['email']);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($user = $res->fetch_assoc()) {
        if (password_verify($_POST['senha'], $user['senha'])) {
            // Verificar status da conta
            if (($user['status'] ?? 'ativo') !== 'ativo') {
                $erro = "Sua conta está inativa. Entre em contato com o suporte.";
            } else {
                $_SESSION['usuario_id']   = $user['id'];
                $_SESSION['usuario_nome'] = $user['nome'];

                // Registrar login
                $uid = $user['id'];
                $desc = $conn->real_escape_string("Login em " . date('d/m/Y H:i:s'));
                $conn->query("INSERT INTO notificacoes (usuario_id, tipo, titulo, descricao)
                              VALUES ($uid, 'login', 'Login realizado', '$desc')");

                header("Location: quem_e_voce.php");
                exit;
            }
        } else {
            $erro = "Senha incorreta!";
        }
    } else {
        $erro = "E-mail não encontrado!";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <title>Login - FamilyHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-body:#F3F4F6; --sidebar-bg:#1e3a8a; --primary-blue:#2563EB;
            --accent-green:#10B981; --text-dark:#1F2937; --text-muted:#6B7280; --white:#ffffff;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            background:linear-gradient(135deg, var(--sidebar-bg) 0%, var(--primary-blue) 100%);
            min-height:100vh; display:flex; align-items:center; justify-content:center;
            font-family:'Inter','Segoe UI',Tahoma,Geneva,Verdana,sans-serif; padding:20px;
        }
        .login-container { width:100%; max-width:420px; }
        .login-card {
            background:var(--white); border-radius:16px;
            box-shadow:0 20px 60px rgba(0,0,0,.3); overflow:hidden; animation:slideUp .5s ease-out;
        }
        @keyframes slideUp { from{opacity:0;transform:translateY(30px)} to{opacity:1;transform:translateY(0)} }
        .login-header {
            background:linear-gradient(135deg, var(--sidebar-bg) 0%, var(--primary-blue) 100%);
            color:var(--white); padding:40px 20px; text-align:center;
        }
        .login-header i  { font-size:3rem; margin-bottom:15px; display:block; }
        .login-header h2 { font-size:28px; font-weight:700; margin:0; }
        .login-body { padding:35px 30px; }
        .form-control {
            border:2px solid #e5e7eb; border-radius:10px;
            padding:12px 16px; font-size:15px; transition:all .3s; background:#F3F4F6;
        }
        .form-control:focus {
            border-color:var(--primary-blue); background:var(--white);
            box-shadow:0 0 0 3px rgba(37,99,235,.12); outline:none;
        }
        .btn-login {
            background:linear-gradient(135deg, var(--primary-blue) 0%, var(--accent-green) 100%);
            border:none; border-radius:10px; padding:14px; font-size:16px; font-weight:700;
            color:var(--white); width:100%; cursor:pointer; transition:all .3s; margin-top:8px;
        }
        .btn-login:hover { transform:translateY(-2px); box-shadow:0 10px 25px rgba(37,99,235,.4); }
        .alert { border-radius:10px; border:none; margin-bottom:20px; }
        .alert-warning { background:#fffbeb; color:#92400e; border:1px solid #fcd34d; }
        .login-footer { padding:0 30px 25px; text-align:center; }
        .login-footer a { color:var(--primary-blue); text-decoration:none; font-weight:600; }
        .login-footer a:hover { color:var(--accent-green); }
        .divider { color:#ddd; margin:15px 0; }
        .mb-3 { margin-bottom:18px; }
    </style>
</head>
<body>
<div class="login-container">
    <div class="login-card">
        <div class="login-header">
            <i class="fas fa-users"></i>
            <h2>FamilyHub</h2>
        </div>
        <div class="login-body">
            <?php if ($erro): ?>
                <div class="alert <?= str_contains($erro,'aguardando') ? 'alert-warning' : 'alert-danger' ?>">
                    <?= htmlspecialchars($erro) ?>
                </div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <input type="email" name="email" class="form-control"
                           placeholder="📧 E-mail" required
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <input type="password" name="senha" class="form-control" placeholder="🔒 Senha" required>
                </div>
                <button type="submit" class="btn-login">ENTRAR</button>
            </form>
        </div>
        <div class="login-footer">
            <p class="divider">Não tem conta?</p>
            <a href="cadastrar.php"><i class="fas fa-user-plus me-1"></i> Criar conta nova</a>
        </div>
    </div>
</div>
</body>
</html>
