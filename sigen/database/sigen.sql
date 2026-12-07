CREATE DATABASE IF NOT EXISTS sigen CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sigen;
SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS documentos;
DROP TABLE IF EXISTS movimentacoes;
DROP TABLE IF EXISTS itens_venda;
DROP TABLE IF EXISTS vendas;
DROP TABLE IF EXISTS produtos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS empresas;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- empresas: cada empresa tem o seu próprio ambiente de dados
-- ----------------------------------------------------------------------------
CREATE TABLE empresas (
    id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome                  VARCHAR(120) NOT NULL,
    cnpj                  CHAR(14) NULL,                      -- opcional, só os 14 números
    proximo_numero_venda  INT UNSIGNED NOT NULL DEFAULT 1,    -- contador de vendas da empresa
    criado_em             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_empresas_cnpj (cnpj)                        -- vários NULL são permitidos
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- usuarios: quem acessa o sistema (sempre de UMA empresa)
-- ----------------------------------------------------------------------------
CREATE TABLE usuarios (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id  INT UNSIGNED NOT NULL,
    nome        VARCHAR(100) NOT NULL,
    email       VARCHAR(120) NOT NULL,
    senha_hash  VARCHAR(255) NOT NULL,                       -- password_hash() do PHP
    perfil      ENUM('admin','operador') NOT NULL DEFAULT 'operador',
    ativo       TINYINT(1) NOT NULL DEFAULT 1,
    criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_email (email),                    -- único no sistema inteiro
    UNIQUE KEY uq_usuarios_empresa_id (empresa_id, id),      -- alvo das chaves compostas
    CONSTRAINT fk_usuarios_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- categorias: agrupam os produtos (nome único DENTRO da empresa)
-- ----------------------------------------------------------------------------
CREATE TABLE categorias (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id  INT UNSIGNED NOT NULL,
    nome        VARCHAR(80) NOT NULL,
    descricao   VARCHAR(255) NULL,
    ativo       TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categorias_empresa_nome (empresa_id, nome),
    UNIQUE KEY uq_categorias_empresa_id (empresa_id, id),
    CONSTRAINT fk_categorias_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- produtos: cada produto pertence a uma categoria DA MESMA empresa.
-- A foto é opcional: o arquivo fica em storage/produtos/<empresa_id>/ e o banco guarda só o nome.
-- estoque_atual é UNSIGNED: o banco recusa saldo negativo mesmo se o PHP falhar.
-- ----------------------------------------------------------------------------
CREATE TABLE produtos (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id      INT UNSIGNED NOT NULL,
    categoria_id    INT UNSIGNED NOT NULL,
    codigo          VARCHAR(30) NOT NULL,
    nome            VARCHAR(120) NOT NULL,
    descricao       VARCHAR(255) NULL,
    imagem          VARCHAR(80) NULL,                       -- nome do arquivo da foto (nunca o binário), NULL = imagem padrão
    preco_custo     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    preco_venda     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    estoque_atual   INT UNSIGNED NOT NULL DEFAULT 0,
    estoque_minimo  INT UNSIGNED NOT NULL DEFAULT 0,
    ativo           TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_produtos_empresa_codigo (empresa_id, codigo),
    UNIQUE KEY uq_produtos_empresa_id (empresa_id, id),
    KEY idx_produtos_emp_nome (empresa_id, nome),
    KEY idx_produtos_emp_categoria (empresa_id, categoria_id),
    CONSTRAINT fk_produtos_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id),
    CONSTRAINT fk_produtos_categoria_emp FOREIGN KEY (empresa_id, categoria_id) REFERENCES categorias (empresa_id, id)
    -- Regras CHECK: aplicadas só em servidores que as suportam (MySQL 8.0.16+ ou MariaDB 10.2.1+).
    /*!80016 ,
    CONSTRAINT ck_produtos_precos CHECK (preco_custo >= 0 AND preco_venda >= 0)
    */
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- vendas: só existem vendas finalizadas ou canceladas (o carrinho do PDV fica na
-- sessão e só vira venda quando é finalizado).
-- id  = identificador interno (único no banco),
-- numero = número que o usuário enxerga, sequencial POR EMPRESA.
-- ----------------------------------------------------------------------------
CREATE TABLE vendas (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id           INT UNSIGNED NOT NULL,
    numero               INT UNSIGNED NOT NULL,
    usuario_id           INT UNSIGNED NOT NULL,
    total                DECIMAL(10,2) NOT NULL,
    forma_pagamento      ENUM('dinheiro','pix','debito','credito') NOT NULL,
    status               ENUM('finalizada','cancelada') NOT NULL DEFAULT 'finalizada',
    data_venda           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cancelada_em         DATETIME NULL,
    motivo_cancelamento  VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vendas_empresa_numero (empresa_id, numero),
    UNIQUE KEY uq_vendas_empresa_id (empresa_id, id),
    KEY idx_vendas_emp_data (empresa_id, data_venda),
    KEY idx_vendas_emp_usuario (empresa_id, usuario_id),
    CONSTRAINT fk_vendas_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id),
    CONSTRAINT fk_vendas_usuario_emp FOREIGN KEY (empresa_id, usuario_id) REFERENCES usuarios (empresa_id, id)
    -- Regras CHECK: aplicadas só em servidores que as suportam (MySQL 8.0.16+ ou MariaDB 10.2.1+).
    -- venda cancelada tem data de cancelamento, venda finalizada não tem.
    /*!80016 ,
    CONSTRAINT ck_vendas_total CHECK (total >= 0),
    CONSTRAINT ck_vendas_cancelamento CHECK (
        (status = 'finalizada' AND cancelada_em IS NULL)
        OR (status = 'cancelada' AND cancelada_em IS NOT NULL)
    )
    */
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- itens_venda: produtos de cada venda. preco_unitario guarda o preço NO MOMENTO
-- da venda (mudar o preço do produto depois não altera vendas antigas).
-- Cada produto aparece uma única vez por venda (a quantidade é somada).
-- ----------------------------------------------------------------------------
CREATE TABLE itens_venda (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id      INT UNSIGNED NOT NULL,
    venda_id        INT UNSIGNED NOT NULL,
    produto_id      INT UNSIGNED NOT NULL,
    quantidade      INT UNSIGNED NOT NULL,
    preco_unitario  DECIMAL(10,2) NOT NULL,
    subtotal        DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_itens_venda_produto (venda_id, produto_id),
    KEY idx_itens_venda_emp_venda (empresa_id, venda_id),
    KEY idx_itens_venda_emp_produto (empresa_id, produto_id),
    CONSTRAINT fk_itens_venda_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id),
    CONSTRAINT fk_itens_venda_venda_emp FOREIGN KEY (empresa_id, venda_id) REFERENCES vendas (empresa_id, id),
    CONSTRAINT fk_itens_venda_produto_emp FOREIGN KEY (empresa_id, produto_id) REFERENCES produtos (empresa_id, id)
    -- Regras CHECK: aplicadas só em servidores que as suportam (MySQL 8.0.16+ ou MariaDB 10.2.1+).
    /*!80016 ,
    CONSTRAINT ck_itens_venda_quantidade CHECK (quantidade > 0),
    CONSTRAINT ck_itens_venda_subtotal CHECK (subtotal = quantidade * preco_unitario)
    */
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- movimentacoes: histórico de TODA alteração de estoque.
--   quantidade = valor movimentado (sempre positivo), a direção de um ajuste se
--   vê comparando saldo_anterior e saldo_posterior.
--   origem 'manual'       -> lançamento feito na tela de estoque (sem venda)
--   origem 'venda'        -> baixa gerada ao finalizar uma venda (tipo saida)
--   origem 'cancelamento' -> devolução gerada ao cancelar a venda (tipo entrada)
--
-- Proteção contra duplicidade: a chave UNIQUE (venda_id, produto_id, origem)
-- impede, no próprio banco, duas baixas do mesmo produto na mesma venda e duas
-- devoluções no cancelamento. (Movimentações manuais têm venda_id NULL, e o
-- UNIQUE aceita vários NULL.)
-- ----------------------------------------------------------------------------
CREATE TABLE movimentacoes (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id         INT UNSIGNED NOT NULL,
    produto_id         INT UNSIGNED NOT NULL,
    usuario_id         INT UNSIGNED NOT NULL,                 -- responsável pela movimentação
    venda_id           INT UNSIGNED NULL,
    tipo               ENUM('entrada','saida','ajuste') NOT NULL,
    origem             ENUM('manual','venda','cancelamento') NOT NULL DEFAULT 'manual',
    quantidade         INT UNSIGNED NOT NULL,
    saldo_anterior     INT UNSIGNED NOT NULL,
    saldo_posterior    INT UNSIGNED NOT NULL,
    observacao         VARCHAR(255) NULL,
    data_movimentacao  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_mov_venda_produto_origem (venda_id, produto_id, origem),
    UNIQUE KEY uq_mov_empresa_id (empresa_id, id),
    KEY idx_mov_emp_produto_data (empresa_id, produto_id, data_movimentacao),
    KEY idx_mov_emp_usuario (empresa_id, usuario_id),
    KEY idx_mov_emp_venda (empresa_id, venda_id),
    CONSTRAINT fk_mov_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id),
    CONSTRAINT fk_mov_produto_emp FOREIGN KEY (empresa_id, produto_id) REFERENCES produtos (empresa_id, id),
    CONSTRAINT fk_mov_usuario_emp FOREIGN KEY (empresa_id, usuario_id) REFERENCES usuarios (empresa_id, id),
    CONSTRAINT fk_mov_venda_emp FOREIGN KEY (empresa_id, venda_id) REFERENCES vendas (empresa_id, id)
    -- Regras CHECK: aplicadas só em servidores que as suportam (MySQL 8.0.16+ ou MariaDB 10.2.1+).
    -- origem, tipo e venda precisam ser coerentes entre si.
    -- a quantidade precisa explicar exatamente a diferença entre os saldos.
    /*!80016 ,
    CONSTRAINT ck_mov_quantidade CHECK (quantidade > 0),
    CONSTRAINT ck_mov_origem CHECK (
        (origem = 'manual' AND venda_id IS NULL)
        OR (origem = 'venda' AND venda_id IS NOT NULL AND tipo = 'saida')
        OR (origem = 'cancelamento' AND venda_id IS NOT NULL AND tipo = 'entrada')
    ),
    CONSTRAINT ck_mov_saldos CHECK (
        (tipo = 'entrada' AND saldo_posterior = saldo_anterior + quantidade)
        OR (tipo = 'saida' AND saldo_anterior = saldo_posterior + quantidade)
        OR (tipo = 'ajuste' AND (saldo_posterior = saldo_anterior + quantidade
                                 OR saldo_anterior = saldo_posterior + quantidade))
    )
    */
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- documentos: arquivos anexados a UMA venda OU a UMA movimentação (da mesma empresa).
-- O CHECK garante que exatamente um dos dois vínculos esteja preenchido
-- (nunca os dois, nunca nenhum).
-- ----------------------------------------------------------------------------
CREATE TABLE documentos (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id       INT UNSIGNED NOT NULL,
    usuario_id       INT UNSIGNED NOT NULL,
    venda_id         INT UNSIGNED NULL,
    movimentacao_id  INT UNSIGNED NULL,
    nome_original    VARCHAR(150) NOT NULL,
    nome_arquivo     VARCHAR(80) NOT NULL,                   -- nome aleatório gravado em storage/uploads
    tipo_mime        VARCHAR(80) NOT NULL,
    tamanho_bytes    INT UNSIGNED NOT NULL,
    enviado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_documentos_arquivo (nome_arquivo),
    KEY idx_documentos_emp_usuario (empresa_id, usuario_id),
    KEY idx_documentos_emp_venda (empresa_id, venda_id),
    KEY idx_documentos_emp_mov (empresa_id, movimentacao_id),
    CONSTRAINT fk_documentos_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id),
    CONSTRAINT fk_documentos_usuario_emp FOREIGN KEY (empresa_id, usuario_id) REFERENCES usuarios (empresa_id, id),
    CONSTRAINT fk_documentos_venda_emp FOREIGN KEY (empresa_id, venda_id) REFERENCES vendas (empresa_id, id),
    CONSTRAINT fk_documentos_mov_emp FOREIGN KEY (empresa_id, movimentacao_id) REFERENCES movimentacoes (empresa_id, id)
    -- Regras CHECK: aplicadas só em servidores que as suportam (MySQL 8.0.16+ ou MariaDB 10.2.1+).
    /*!80016 ,
    CONSTRAINT ck_documentos_vinculo CHECK (
        (venda_id IS NOT NULL AND movimentacao_id IS NULL)
        OR (venda_id IS NULL AND movimentacao_id IS NOT NULL)
    )
    */
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- DADOS FICTÍCIOS PARA DEMONSTRAÇÃO (duas empresas independentes)
-- As datas são relativas ao dia da importação, então o painel sempre tem dados recentes.
-- Os saldos de estoque abaixo são exatamente o resultado das movimentações.
-- ============================================================================

INSERT INTO empresas (id, nome, cnpj, proximo_numero_venda, criado_em) VALUES
  (1, 'Casa & Cia Utilidades', NULL, 7, CONCAT(DATE_SUB(CURDATE(), INTERVAL 22 DAY), ' 08:00:00')),
  (2, 'Papelaria Horizonte', NULL, 4, CONCAT(DATE_SUB(CURDATE(), INTERVAL 22 DAY), ' 08:00:00'));

INSERT INTO usuarios (id, empresa_id, nome, email, senha_hash, perfil, ativo, criado_em) VALUES
  (1, 1, 'Marina Duarte', 'admin@sigen.com', '$2y$10$DxnQOpgYb/A5htxOpVW0iepobmqJPBrER21kq66EIy67Po3sG1iWa', 'admin', 1, CONCAT(DATE_SUB(CURDATE(), INTERVAL 21 DAY), ' 08:00:00')),
  (2, 1, 'João Pereira', 'operador@sigen.com', '$2y$10$z4HptDSkUQO1Oh1.i9WP/OfALnAjvDOdleVouoopE.2c8/jSsC2sO', 'operador', 1, CONCAT(DATE_SUB(CURDATE(), INTERVAL 21 DAY), ' 08:00:00')),
  (3, 2, 'Camila Ferraz', 'gerente@horizonte.com', '$2y$10$I8tkX5ooNPf2hnHwSY0iBuoCc/23AggbIwKqhKr1.Tni2YY7..B6S', 'admin', 1, CONCAT(DATE_SUB(CURDATE(), INTERVAL 21 DAY), ' 08:00:00'));

INSERT INTO categorias (id, empresa_id, nome, descricao, ativo) VALUES
  (1, 1, 'Cozinha', 'Utensílios e acessórios de cozinha', 1),
  (2, 1, 'Limpeza', 'Produtos de limpeza doméstica', 1),
  (3, 1, 'Papelaria', 'Material escolar e de escritório', 1),
  (4, 1, 'Organização', 'Caixas, cabides e organizadores', 1),
  (5, 1, 'Bazar', 'Copos, jarras e itens de mesa', 1),
  (6, 1, 'Linha de Natal', 'Categoria sazonal, desativada fora da época', 0),
  (7, 2, 'Escritório', 'Papel, canetas e acessórios de mesa', 1),
  (8, 2, 'Escolar', 'Material para o ano letivo', 1);

INSERT INTO produtos (id, empresa_id, categoria_id, codigo, nome, descricao, preco_custo, preco_venda, estoque_atual, estoque_minimo, ativo) VALUES
  (1, 1, 1, 'CZ-001', 'Panela de pressão 4,5 L', NULL, 62.00, 109.90, 3, 4, 1),
  (2, 1, 1, 'CZ-002', 'Jogo de facas inox 6 peças', NULL, 28.50, 54.90, 20, 5, 1),
  (3, 1, 1, 'CZ-003', 'Tábua de corte de bambu', NULL, 11.00, 24.90, 25, 8, 1),
  (4, 1, 1, 'CZ-004', 'Garrafa térmica 1 L', NULL, 19.80, 42.00, 13, 5, 1),
  (5, 1, 2, 'LM-001', 'Detergente neutro 500 ml', NULL, 1.60, 3.49, 75, 20, 1),
  (6, 1, 2, 'LM-002', 'Esponja multiuso (pacote com 3)', NULL, 2.10, 5.90, 36, 15, 1),
  (7, 1, 2, 'LM-003', 'Desinfetante 2 L', NULL, 5.40, 11.90, 10, 12, 1),
  (8, 1, 3, 'PP-001', 'Caderno universitário 96 folhas', NULL, 9.30, 18.90, 28, 10, 1),
  (9, 1, 3, 'PP-002', 'Caneta esferográfica azul (caixa com 50)', NULL, 21.00, 39.90, 8, 3, 1),
  (10, 1, 3, 'PP-003', 'Pasta catálogo A4', NULL, 6.80, 14.50, 27, 6, 1),
  (11, 1, 4, 'OR-001', 'Caixa organizadora 30 L', NULL, 24.00, 49.90, 13, 4, 1),
  (12, 1, 4, 'OR-002', 'Cabides plásticos (pacote com 12)', NULL, 6.50, 14.90, 33, 10, 1),
  (13, 1, 5, 'BZ-001', 'Jogo de copos de vidro (6 unidades)', NULL, 14.20, 29.90, 13, 6, 1),
  (14, 1, 6, 'NT-001', 'Enfeite de Natal 2025', NULL, 8.00, 19.90, 10, 0, 0),
  (15, 2, 7, 'ESC-001', 'Resma de papel A4 500 folhas', NULL, 21.50, 32.90, 27, 10, 1),
  (16, 2, 7, 'ESC-002', 'Caneta gel preta', NULL, 1.80, 4.50, 110, 20, 1),
  (17, 2, 7, 'ESC-003', 'Grampeador de mesa', NULL, 12.00, 24.90, 7, 3, 1),
  (18, 2, 8, 'ESL-001', 'Mochila escolar', NULL, 55.00, 99.90, 2, 4, 1),
  (19, 2, 8, 'ESL-002', 'Marcador de texto (caixa com 6)', NULL, 9.00, 19.90, 10, 5, 1);

INSERT INTO vendas (id, empresa_id, numero, usuario_id, total, forma_pagamento, status, data_venda, cancelada_em, motivo_cancelamento) VALUES
  (1, 1, 1, 2, 120.37, 'pix', 'finalizada', CONCAT(DATE_SUB(CURDATE(), INTERVAL 13 DAY), ' 11:20:00'), NULL, NULL),
  (2, 1, 2, 2, 92.20, 'dinheiro', 'finalizada', CONCAT(DATE_SUB(CURDATE(), INTERVAL 12 DAY), ' 15:40:00'), NULL, NULL),
  (3, 1, 3, 1, 133.90, 'credito', 'finalizada', CONCAT(DATE_SUB(CURDATE(), INTERVAL 10 DAY), ' 09:50:00'), NULL, NULL),
  (4, 1, 4, 2, 68.34, 'debito', 'finalizada', CONCAT(DATE_SUB(CURDATE(), INTERVAL 9 DAY), ' 16:05:00'), NULL, NULL),
  (5, 1, 5, 2, 129.60, 'pix', 'cancelada', CONCAT(DATE_SUB(CURDATE(), INTERVAL 6 DAY), ' 10:30:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 14:00:00'), 'Cliente desistiu da compra'),
  (6, 1, 6, 2, 88.70, 'dinheiro', 'finalizada', CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 14:10:00'), NULL, NULL),
  (7, 2, 1, 3, 110.80, 'pix', 'finalizada', CONCAT(DATE_SUB(CURDATE(), INTERVAL 11 DAY), ' 10:10:00'), NULL, NULL),
  (8, 2, 2, 3, 139.70, 'dinheiro', 'finalizada', CONCAT(DATE_SUB(CURDATE(), INTERVAL 8 DAY), ' 16:20:00'), NULL, NULL),
  (9, 2, 3, 3, 57.80, 'credito', 'finalizada', CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 11:45:00'), NULL, NULL);

INSERT INTO itens_venda (empresa_id, venda_id, produto_id, quantidade, preco_unitario, subtotal) VALUES
  (1, 1, 1, 1, 109.90, 109.90),
  (1, 1, 5, 3, 3.49, 10.47),
  (1, 2, 8, 2, 18.90, 37.80),
  (1, 2, 9, 1, 39.90, 39.90),
  (1, 2, 10, 1, 14.50, 14.50),
  (1, 3, 4, 2, 42.00, 84.00),
  (1, 3, 11, 1, 49.90, 49.90),
  (1, 4, 6, 4, 5.90, 23.60),
  (1, 4, 7, 2, 11.90, 23.80),
  (1, 4, 5, 6, 3.49, 20.94),
  (1, 5, 3, 3, 24.90, 74.70),
  (1, 5, 2, 1, 54.90, 54.90),
  (1, 6, 12, 2, 14.90, 29.80),
  (1, 6, 13, 1, 29.90, 29.90),
  (1, 6, 10, 2, 14.50, 29.00),
  (2, 7, 15, 2, 32.90, 65.80),
  (2, 7, 16, 10, 4.50, 45.00),
  (2, 8, 18, 1, 99.90, 99.90),
  (2, 8, 19, 2, 19.90, 39.80),
  (2, 9, 17, 1, 24.90, 24.90),
  (2, 9, 15, 1, 32.90, 32.90);

INSERT INTO movimentacoes (id, empresa_id, produto_id, usuario_id, venda_id, tipo, origem, quantidade, saldo_anterior, saldo_posterior, observacao, data_movimentacao) VALUES
  (1, 1, 1, 1, NULL, 'entrada', 'manual', 5, 0, 5, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), ' 08:00:00')),
  (2, 1, 2, 1, NULL, 'entrada', 'manual', 20, 0, 20, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), ' 08:00:00')),
  (3, 1, 3, 1, NULL, 'entrada', 'manual', 25, 0, 25, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), ' 08:00:00')),
  (4, 1, 4, 1, NULL, 'entrada', 'manual', 15, 0, 15, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), ' 08:00:00')),
  (5, 1, 5, 1, NULL, 'entrada', 'manual', 60, 0, 60, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), ' 08:00:00')),
  (6, 1, 6, 1, NULL, 'entrada', 'manual', 40, 0, 40, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), ' 08:00:00')),
  (7, 1, 7, 1, NULL, 'entrada', 'manual', 12, 0, 12, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), ' 08:00:00')),
  (8, 1, 8, 1, NULL, 'entrada', 'manual', 30, 0, 30, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), ' 08:00:00')),
  (9, 1, 9, 1, NULL, 'entrada', 'manual', 10, 0, 10, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), ' 08:00:00')),
  (10, 1, 10, 1, NULL, 'entrada', 'manual', 18, 0, 18, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), ' 08:00:00')),
  (11, 1, 11, 1, NULL, 'entrada', 'manual', 14, 0, 14, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), ' 08:00:00')),
  (12, 1, 12, 1, NULL, 'entrada', 'manual', 35, 0, 35, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), ' 08:00:00')),
  (13, 1, 13, 1, NULL, 'entrada', 'manual', 16, 0, 16, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), ' 08:00:00')),
  (14, 1, 14, 1, NULL, 'entrada', 'manual', 10, 0, 10, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), ' 08:00:00')),
  (15, 1, 5, 1, NULL, 'entrada', 'manual', 24, 60, 84, 'Reposição de detergente - Distribuidora Aurora', CONCAT(DATE_SUB(CURDATE(), INTERVAL 17 DAY), ' 09:15:00')),
  (16, 1, 13, 2, NULL, 'saida', 'manual', 2, 16, 14, 'Copos quebrados no transporte', CONCAT(DATE_SUB(CURDATE(), INTERVAL 16 DAY), ' 10:00:00')),
  (17, 2, 15, 3, NULL, 'entrada', 'manual', 30, 0, 30, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 15 DAY), ' 09:00:00')),
  (18, 2, 16, 3, NULL, 'entrada', 'manual', 80, 0, 80, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 15 DAY), ' 09:00:00')),
  (19, 2, 17, 3, NULL, 'entrada', 'manual', 8, 0, 8, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 15 DAY), ' 09:00:00')),
  (20, 2, 18, 3, NULL, 'entrada', 'manual', 6, 0, 6, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 15 DAY), ' 09:00:00')),
  (21, 2, 19, 3, NULL, 'entrada', 'manual', 12, 0, 12, 'Estoque inicial', CONCAT(DATE_SUB(CURDATE(), INTERVAL 15 DAY), ' 09:00:00')),
  (22, 1, 9, 1, NULL, 'ajuste', 'manual', 1, 10, 9, 'Inventário: contagem física das canetas', CONCAT(DATE_SUB(CURDATE(), INTERVAL 14 DAY), ' 17:30:00')),
  (23, 1, 1, 2, 1, 'saida', 'venda', 1, 5, 4, 'Venda #1', CONCAT(DATE_SUB(CURDATE(), INTERVAL 13 DAY), ' 11:20:00')),
  (24, 1, 5, 2, 1, 'saida', 'venda', 3, 84, 81, 'Venda #1', CONCAT(DATE_SUB(CURDATE(), INTERVAL 13 DAY), ' 11:20:00')),
  (25, 1, 8, 2, 2, 'saida', 'venda', 2, 30, 28, 'Venda #2', CONCAT(DATE_SUB(CURDATE(), INTERVAL 12 DAY), ' 15:40:00')),
  (26, 1, 9, 2, 2, 'saida', 'venda', 1, 9, 8, 'Venda #2', CONCAT(DATE_SUB(CURDATE(), INTERVAL 12 DAY), ' 15:40:00')),
  (27, 1, 10, 2, 2, 'saida', 'venda', 1, 18, 17, 'Venda #2', CONCAT(DATE_SUB(CURDATE(), INTERVAL 12 DAY), ' 15:40:00')),
  (28, 2, 15, 3, 7, 'saida', 'venda', 2, 30, 28, 'Venda #1', CONCAT(DATE_SUB(CURDATE(), INTERVAL 11 DAY), ' 10:10:00')),
  (29, 2, 16, 3, 7, 'saida', 'venda', 10, 80, 70, 'Venda #1', CONCAT(DATE_SUB(CURDATE(), INTERVAL 11 DAY), ' 10:10:00')),
  (30, 1, 4, 1, 3, 'saida', 'venda', 2, 15, 13, 'Venda #3', CONCAT(DATE_SUB(CURDATE(), INTERVAL 10 DAY), ' 09:50:00')),
  (31, 1, 11, 1, 3, 'saida', 'venda', 1, 14, 13, 'Venda #3', CONCAT(DATE_SUB(CURDATE(), INTERVAL 10 DAY), ' 09:50:00')),
  (32, 2, 18, 3, NULL, 'saida', 'manual', 3, 6, 3, 'Retirada para vitrine de volta às aulas', CONCAT(DATE_SUB(CURDATE(), INTERVAL 9 DAY), ' 10:30:00')),
  (33, 1, 6, 2, 4, 'saida', 'venda', 4, 40, 36, 'Venda #4', CONCAT(DATE_SUB(CURDATE(), INTERVAL 9 DAY), ' 16:05:00')),
  (34, 1, 7, 2, 4, 'saida', 'venda', 2, 12, 10, 'Venda #4', CONCAT(DATE_SUB(CURDATE(), INTERVAL 9 DAY), ' 16:05:00')),
  (35, 1, 5, 2, 4, 'saida', 'venda', 6, 81, 75, 'Venda #4', CONCAT(DATE_SUB(CURDATE(), INTERVAL 9 DAY), ' 16:05:00')),
  (36, 1, 1, 2, NULL, 'saida', 'manual', 1, 4, 3, 'Panela retirada para vitrine', CONCAT(DATE_SUB(CURDATE(), INTERVAL 8 DAY), ' 11:00:00')),
  (37, 2, 18, 3, 8, 'saida', 'venda', 1, 3, 2, 'Venda #2', CONCAT(DATE_SUB(CURDATE(), INTERVAL 8 DAY), ' 16:20:00')),
  (38, 2, 19, 3, 8, 'saida', 'venda', 2, 12, 10, 'Venda #2', CONCAT(DATE_SUB(CURDATE(), INTERVAL 8 DAY), ' 16:20:00')),
  (39, 1, 10, 1, NULL, 'entrada', 'manual', 12, 17, 29, 'Reposição de pastas - Papelaria Central', CONCAT(DATE_SUB(CURDATE(), INTERVAL 7 DAY), ' 09:30:00')),
  (40, 1, 3, 2, 5, 'saida', 'venda', 3, 25, 22, 'Venda #5', CONCAT(DATE_SUB(CURDATE(), INTERVAL 6 DAY), ' 10:30:00')),
  (41, 1, 2, 2, 5, 'saida', 'venda', 1, 20, 19, 'Venda #5', CONCAT(DATE_SUB(CURDATE(), INTERVAL 6 DAY), ' 10:30:00')),
  (42, 2, 16, 3, NULL, 'entrada', 'manual', 40, 70, 110, 'Reposição de canetas', CONCAT(DATE_SUB(CURDATE(), INTERVAL 6 DAY), ' 15:00:00')),
  (43, 1, 3, 1, 5, 'entrada', 'cancelamento', 3, 22, 25, 'Cancelamento da venda #5: Cliente desistiu da compra', CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 14:00:00')),
  (44, 1, 2, 1, 5, 'entrada', 'cancelamento', 1, 19, 20, 'Cancelamento da venda #5: Cliente desistiu da compra', CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 14:00:00')),
  (45, 1, 12, 2, 6, 'saida', 'venda', 2, 35, 33, 'Venda #6', CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 14:10:00')),
  (46, 1, 13, 2, 6, 'saida', 'venda', 1, 14, 13, 'Venda #6', CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 14:10:00')),
  (47, 1, 10, 2, 6, 'saida', 'venda', 2, 29, 27, 'Venda #6', CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 14:10:00')),
  (48, 2, 17, 3, 9, 'saida', 'venda', 1, 8, 7, 'Venda #3', CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 11:45:00')),
  (49, 2, 15, 3, 9, 'saida', 'venda', 1, 28, 27, 'Venda #3', CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 11:45:00'));

-- Tabela documentos: começa vazia. Os documentos são enviados pelo sistema (módulo de upload).
