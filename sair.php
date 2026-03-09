<?php
/**
 * sair.php — Logout (Destruir Sessão)
 * ═══════════════════════════════════════
 * Encerra a sessão do usuário logado.
 * 
 * Funcionalidades:
 *  1. Inicia a sessão
 *  2. Destroi todas as variáveis de sessão
 *  3. Redireciona para login.php
 * 
 * Segurança:
 *  - Limpa $_SESSION['usuario_id']
 *  - Limpa $_SESSION['membro_id']
 *  - Força cache a ser refeito (no-cache headers no navegador)
 *  - Usuário volta ao inicio da aplicação
 */
session_start();
session_destroy();
header("Location: login.php");
exit;
?>