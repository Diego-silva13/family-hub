<!-- includes/menu.php — Menu Lateral (Sidebar) -->
<nav id="sidebar" class="sidebar">
    <div class="sidebar-header">
        <i class="fas fa-users me-2"></i>FamilyHub
    </div>
    <ul class="list-unstyled components">
        <?php $page = basename($_SERVER['PHP_SELF']); ?>
        
        <li>
            <a href="home.php" class="<?= $page == 'home.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i> Dashboard
            </a>
        </li>
        <li>
            <a href="calendario.php" class="<?= $page == 'calendario.php' ? 'active' : '' ?>">
                <i class="fas fa-calendar-alt"></i> Calendário
            </a>
        </li>
        <li>
            <a href="adicionar.php" class="<?= $page == 'adicionar.php' ? 'active' : '' ?>">
                <i class="fas fa-plus-circle"></i> Nova Atividade
            </a>
        </li>
        <li>
            <a href="eventos.php" class="<?= $page == 'eventos.php' ? 'active' : '' ?>">
                <i class="fas fa-list"></i> Todos os Eventos
            </a>
        </li>
        <li>
            <a href="notificacoes.php" class="<?= $page == 'notificacoes.php' ? 'active' : '' ?>">
                <i class="fas fa-bell"></i> Notificações <span class="badge bg-danger ms-2" id="badge-notif" style="display:none;">0</span>
            </a>
        </li>
        <li>
            <a href="membros.php" class="<?= $page == 'membros.php' ? 'active' : '' ?>">
                <i class="fas fa-users"></i> Membros
            </a>
        </li>

        <!-- ★ NOVAS FUNCIONALIDADES ★ -->
        <li style="margin-top:10px; padding: 6px 20px;">
            <small style="color:rgba(255,255,255,.4); font-size:10px; text-transform:uppercase; letter-spacing:1px;">⭐ Funcionalidades Pro</small>
        </li>
        <li>
            <a href="relatorios.php" class="<?= $page == 'relatorios.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i> Relatórios
            </a>
        </li>
        <li>
            <a href="conquistas.php" class="<?= $page == 'conquistas.php' ? 'active' : '' ?>">
                <i class="fas fa-trophy"></i> Conquistas
            </a>
        </li>
        <li>
            <a href="google_calendar.php" class="<?= $page == 'google_calendar.php' ? 'active' : '' ?>">
                <i class="fas fa-calendar-check"></i> Google Calendar
            </a>
        </li>

        <li class="logout-link">
            <a href="sair.php">
                <i class="fas fa-sign-out-alt"></i> Sair
            </a>
        </li>
    </ul>
</nav>
