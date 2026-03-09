<?php
/**
 * index.php — Página de Boas-vindas (Landing Page)
 * ───────────────────────────────────────────────────
 * Exibe a página inicial do FamilyHub apresentando os recursos
 * da aplicação. Usuários não autenticados veem esta página.
 * 
 * Funcionalidades:
 *  - Mostrar call-to-action para login e cadastro
 *  - Exibir features principais (Calendário, Tarefas, Comunicação)
 *  - Design responsivo e moderno
 * 
 * Nenhuma lógica PHP, apenas HTML/CSS estático.
 */
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <title>Bem-vindo ao FamilyHub</title>
    <?php include 'includes/head.php'; ?>
    <style>
        /* Estilos exclusivos da Landing Page */
        .hero-section {
            background: linear-gradient(135deg, #0d6efd 0%, #0dcaf0 100%);
            color: white;
            padding: 100px 0;
            margin-bottom: 50px;
        }
        .feature-icon {
            font-size: 2.5rem;
            color: #0d6efd;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="#"><i class="fas fa-users"></i> FamilyHub</a>
            <div class="d-flex">
                <a href="login.php" class="btn btn-outline-primary me-2">Entrar</a>
                <a href="cadastrar.php" class="btn btn-primary">Criar Conta</a>
            </div>
        </div>
    </nav>

    <header class="hero-section text-center">
        <div class="container">
            <h1 class="display-4 fw-bold mb-3">Organize sua vida familiar</h1>
            <p class="lead mb-4">Calendário compartilhado, tarefas e avisos em um só lugar.</p>
            <a href="cadastrar.php" class="btn btn-light btn-lg fw-bold px-5 text-primary">Começar Agora</a>
        </div>
    </header>

    <section class="container mb-5">
        <div class="row text-center g-4">
            <div class="col-md-4">
                <div class="p-3">
                    <i class="fas fa-calendar-alt feature-icon"></i>
                    <h3>Calendário Único</h3>
                    <p class="text-muted">Chega de perguntar "que dia é a festa?". Tudo sincronizado para todos.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3">
                    <i class="fas fa-check-circle feature-icon"></i>
                    <h3>Tarefas e Metas</h3>
                    <p class="text-muted">Distribua tarefas domésticas e acompanhe o progresso das crianças.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3">
                    <i class="fas fa-heart feature-icon"></i>
                    <h3>Feito com Amor</h3>
                    <p class="text-muted">Desenvolvido pensando na harmonia e comunicação da sua família.</p>
                </div>
            </div>
        </div>
    </section>

    <footer class="bg-dark text-white text-center py-4 mt-auto">
        <div class="container">
            <p class="mb-0">© 2026 FamilyHub. Todos os direitos reservados.</p>
            <small class="text-white-50">Desenvolvido para o Projeto Integrador</small>
        </div>
    </footer>

</body>
</html>