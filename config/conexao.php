<?php
/**
 * config/conexao.php — Conexão com o Banco de Dados
 * ───────────────────────────────────────────────────
 * Cria e disponibiliza a variável $conn (MySQLi)
 * para todos os arquivos que fizerem require_once deste.
 *
 * ⚠️  Altere as credenciais abaixo conforme seu ambiente:
 *      host     → geralmente "localhost" em hospedagem local
 *      usuário  → usuário do MySQL (ex: "root" ou "familyhub_user")
 *      senha    → senha do usuário MySQL
 *      banco    → nome do banco criado via my.sql
 */

$conn = new mysqli("localhost", "root", "", "familyhub");

// ★ TRATAR ERRO DE CONEXÃO
// Se falhar, exibe mensagem e pára a execução
if ($conn->connect_error) {
    die("Erro de conexão: " . $conn->connect_error);
}

// ★ DEFINIR CHARSET PARA UTF-8
// Garante que textos com acentos sejam salvos e lidos corretamente
$conn->set_charset("utf8mb4");
?>
