/**
 * my.sql — Banco de Dados Completo do FamilyHub v2
 * ═══════════════════════════════════════════════════
 * Schema SQL com sistema de CONTAS e MEMBROS
 * 
 * Tabelas principais:
 *  1. contas: Grupos familiares (admin pode ter vários)
 *  2. usuarios: Usuários que fazem login (email/senha)
 *  3. membros_familia: Membros dentro de cada conta
 *  4. atividades: Eventos/calendários das contas
 *  5. pendencias_membros: Solicitações de novos membros
 *  6. notificacoes: Histórico de notificações
 * 
 * Modelo:
 *  - QUALQUER UM pode criar CONTA (ativa automaticamente)
 *  - Dentro de uma conta, APENAS admin pode criar membro direto
 *  - Outros podem solicitar membro → admin aprova/rejeita
 */
CREATE DATABASE IF NOT EXISTS familyhub;
USE familyhub;

-- ════════════════════════════════════
-- 1. TABELA DE CONTAS (Famílias/Grupos)
-- ════════════════════════════════════
CREATE TABLE IF NOT EXISTS contas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    admin_id INT NOT NULL COMMENT 'Quem criou a conta',
    status ENUM('ativa', 'inativa') DEFAULT 'ativa',
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_admin (admin_id),
    KEY idx_status (status)
);

-- ════════════════════════════════════
-- 2. TABELA DE USUÁRIOS (LOGIN)
-- ════════════════════════════════════
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    papel ENUM('Pai', 'Mãe', 'Filho') NOT NULL,
    status ENUM('ativo', 'inativo') DEFAULT 'ativo',
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_email (email),
    KEY idx_status (status)
);


-- ════════════════════════════════════
-- 3. TABELA DE MEMBROS DA FAMÍLIA
-- ════════════════════════════════════
CREATE TABLE IF NOT EXISTS membros_familia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conta_id INT NOT NULL COMMENT 'Qual conta/família este membro pertence',
    usuario_id INT NOT NULL COMMENT 'Qual usuário fez login para este membro',
    nome VARCHAR(100) NOT NULL,
    papel ENUM('Pai', 'Mãe', 'Filho', 'Filha') NOT NULL,
    senha VARCHAR(255) NOT NULL,
    eh_admin BOOLEAN DEFAULT FALSE COMMENT 'Admin da conta?',
    status ENUM('ativo', 'pendente', 'inativo') DEFAULT 'ativo',
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_aprovacao TIMESTAMP NULL,
    FOREIGN KEY (conta_id) REFERENCES contas(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    UNIQUE KEY unique_membro_em_conta (conta_id, nome),
    KEY idx_conta (conta_id),
    KEY idx_usuario (usuario_id),
    KEY idx_status (status)
);

-- ════════════════════════════════════
-- 4. TABELA DE ATIVIDADES (Eventos)
-- ════════════════════════════════════
CREATE TABLE IF NOT EXISTS atividades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conta_id INT NOT NULL,
    usuario_id INT NOT NULL,
    criado_por_membro_id INT NULL COMMENT 'Qual membro criou este evento',
    titulo VARCHAR(150) NOT NULL,
    data_evento DATE NOT NULL,
    hora_evento TIME NULL,
    tipo ENUM('Escola', 'Esporte', 'Social', 'Saúde') NOT NULL,
    cor_hex VARCHAR(7) DEFAULT '#3b82f6',
    descricao TEXT,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conta_id) REFERENCES contas(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (criado_por_membro_id) REFERENCES membros_familia(id) ON DELETE SET NULL,
    KEY idx_conta (conta_id),
    KEY idx_usuario (usuario_id),
    KEY idx_data_evento (data_evento)
);

-- ════════════════════════════════════
-- 5. TABELA DE ALERTAS
-- ════════════════════════════════════
CREATE TABLE IF NOT EXISTS alertas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    atividade_id INT NOT NULL,
    tipo_alerta ENUM('1_dia', '3_dias', '1_semana') DEFAULT '1_dia',
    enviado BOOLEAN DEFAULT FALSE,
    data_alerta TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (atividade_id) REFERENCES atividades(id) ON DELETE CASCADE,
    KEY idx_usuario (usuario_id)
);

-- ════════════════════════════════════
-- 6. TABELA DE NOTIFICAÇÕES
-- ════════════════════════════════════
CREATE TABLE IF NOT EXISTS notificacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    tipo ENUM('login', 'evento_criado', 'evento_proximo', 'solicitacao_membro', 'outro') NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    descricao TEXT,
    referencia_id INT,
    lida BOOLEAN DEFAULT FALSE,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    KEY idx_usuario_notif (usuario_id),
    KEY idx_data_notif (data_criacao)
);

-- ════════════════════════════════════
-- 7. TABELA DE SOLICITAÇÕES DE MEMBROS
-- ════════════════════════════════════
CREATE TABLE IF NOT EXISTS pendencias_membros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conta_id INT NOT NULL COMMENT 'Qual conta solicitou o novo membro',
    usuario_id INT NOT NULL COMMENT 'Quem fez a solicitação',
    nome_membro VARCHAR(100) NOT NULL,
    papel ENUM('Pai', 'Mãe', 'Filho', 'Filha') NOT NULL,
    tipo ENUM('criar', 'editar', 'excluir') DEFAULT 'criar',
    status ENUM('pendente', 'aprovado', 'rejeitado') DEFAULT 'pendente',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    respondido_em TIMESTAMP NULL,
    respondido_por INT NULL COMMENT 'ID do usuario admin que respondeu',
    FOREIGN KEY (conta_id) REFERENCES contas(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (respondido_por) REFERENCES usuarios(id) ON DELETE SET NULL,
    KEY idx_conta (conta_id),
    KEY idx_usuario (usuario_id),
    KEY idx_status (status)
);

-- ════════════════════════════════════
-- 8. TABELA DE VISIBILIDADE DE EVENTOS
-- ════════════════════════════════════
CREATE TABLE IF NOT EXISTS visibilidade_evento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evento_id INT NOT NULL,
    membro_id INT NOT NULL,
    FOREIGN KEY (evento_id) REFERENCES atividades(id) ON DELETE CASCADE,
    FOREIGN KEY (membro_id) REFERENCES membros_familia(id) ON DELETE CASCADE,
    UNIQUE KEY unique_evento_membro (evento_id, membro_id)
);

-- ════════════════════════════════════
-- 9. TABELA DE STATUS DE EVENTOS
-- ════════════════════════════════════
CREATE TABLE IF NOT EXISTS status_evento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evento_id INT NOT NULL,
    membro_id INT NOT NULL,
    status ENUM('pendente', 'em_progresso', 'feito', 'adiado', 'cancelado', 'atrasado') DEFAULT 'pendente',
    data_conclusao TIMESTAMP NULL,
    notas TEXT,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (evento_id) REFERENCES atividades(id) ON DELETE CASCADE,
    FOREIGN KEY (membro_id) REFERENCES membros_familia(id) ON DELETE CASCADE,
    UNIQUE KEY unique_evento_membro (evento_id, membro_id),
    KEY idx_status (status)
);

-- ════════════════════════════════════
-- DADOS DE TESTE (opcional)
-- ════════════════════════════════════
-- Criar demo user: email=teste@teste.com, senha=123456
INSERT INTO usuarios (id, nome, email, senha, papel, status) VALUES 
(1, 'Admin Teste', 'teste@teste.com', '$2y$10$YQv8R9qZFJ2C3v9Z8x9K2OE1Z4v9Z8x9K2OE1Z4v9Z8x9K2OE1Z4', 'Pai', 'ativo')
ON DUPLICATE KEY UPDATE id=id;

-- Criar conta de teste
INSERT INTO contas (id, nome, admin_id, status) VALUES 
(1, 'Minha Família', 1, 'ativa')
ON DUPLICATE KEY UPDATE id=id;

-- Criar membro admin para a conta
INSERT INTO membros_familia (conta_id, usuario_id, nome, papel, senha, eh_admin, status) VALUES 
(1, 1, 'Admin Teste', 'Pai', '$2y$10$YQv8R9qZFJ2C3v9Z8x9K2OE1Z4v9Z8x9K2OE1Z4v9Z8x9K2OE1Z4', 1, 'ativo')
ON DUPLICATE KEY UPDATE id=id;

