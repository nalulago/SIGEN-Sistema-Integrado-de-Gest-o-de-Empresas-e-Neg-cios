
-- Altere aqui o nome da empresa inicial, se quiser (só é usado se ainda não houver empresa):
SET @nome_empresa_inicial = 'Casa & Cia Utilidades';

-- Necessário no MySQL Workbench (modo de atualização segura):
SET SQL_SAFE_UPDATES = 0;

SELECT IF(DATABASE() IS NULL,
          'ERRO: nenhum banco selecionado. Selecione o banco e importe de novo.',
          CONCAT('Migrando o banco: ', DATABASE())) AS aviso;

-- ----------------------------------------------------------------------------
-- PASSO 1: tabela de empresas e empresa inicial
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS empresas (
    id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome                  VARCHAR(120) NOT NULL,
    cnpj                  CHAR(14) NULL,
    proximo_numero_venda  INT UNSIGNED NOT NULL DEFAULT 1,
    criado_em             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_empresas_cnpj (cnpj)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO empresas (nome) SELECT @nome_empresa_inicial FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM empresas);

SET @empresa_inicial = (SELECT MIN(id) FROM empresas);

-- ----------------------------------------------------------------------------
-- PASSO 2: coluna empresa_id (e vendas.numero) em cada tabela
-- ----------------------------------------------------------------------------
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE usuarios ADD COLUMN empresa_id INT UNSIGNED NULL AFTER id', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'empresa_id');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE categorias ADD COLUMN empresa_id INT UNSIGNED NULL AFTER id', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categorias' AND COLUMN_NAME = 'empresa_id');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE produtos ADD COLUMN empresa_id INT UNSIGNED NULL AFTER id', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produtos' AND COLUMN_NAME = 'empresa_id');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE vendas ADD COLUMN empresa_id INT UNSIGNED NULL AFTER id', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendas' AND COLUMN_NAME = 'empresa_id');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE itens_venda ADD COLUMN empresa_id INT UNSIGNED NULL AFTER id', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'itens_venda' AND COLUMN_NAME = 'empresa_id');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE movimentacoes ADD COLUMN empresa_id INT UNSIGNED NULL AFTER id', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movimentacoes' AND COLUMN_NAME = 'empresa_id');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE documentos ADD COLUMN empresa_id INT UNSIGNED NULL AFTER id', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'documentos' AND COLUMN_NAME = 'empresa_id');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE vendas ADD COLUMN numero INT UNSIGNED NULL AFTER empresa_id', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendas' AND COLUMN_NAME = 'numero');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- PASSO 3: vincula os registros existentes à empresa inicial
-- ----------------------------------------------------------------------------
UPDATE usuarios   SET empresa_id = @empresa_inicial WHERE empresa_id IS NULL;
UPDATE categorias SET empresa_id = @empresa_inicial WHERE empresa_id IS NULL;
UPDATE produtos   SET empresa_id = @empresa_inicial WHERE empresa_id IS NULL;
UPDATE vendas     SET empresa_id = @empresa_inicial WHERE empresa_id IS NULL;

-- Tabelas "filhas" herdam a empresa do registro de origem (garante consistência):
UPDATE itens_venda i
  INNER JOIN vendas v ON v.id = i.venda_id
  SET i.empresa_id = v.empresa_id
  WHERE i.empresa_id IS NULL;

UPDATE movimentacoes m
  INNER JOIN produtos p ON p.id = m.produto_id
  SET m.empresa_id = p.empresa_id
  WHERE m.empresa_id IS NULL;

UPDATE documentos d
  LEFT JOIN vendas v ON v.id = d.venda_id
  LEFT JOIN movimentacoes m ON m.id = d.movimentacao_id
  SET d.empresa_id = COALESCE(v.empresa_id, m.empresa_id)
  WHERE d.empresa_id IS NULL;

-- ----------------------------------------------------------------------------
-- PASSO 4: numeração das vendas por empresa
-- ----------------------------------------------------------------------------
-- As vendas existentes mantêm o número que já tinham (o antigo id).
UPDATE vendas SET numero = id WHERE numero IS NULL;

-- O contador de cada empresa fica no próximo número livre.
UPDATE empresas e
  SET e.proximo_numero_venda = GREATEST(
        e.proximo_numero_venda,
        COALESCE((SELECT MAX(v.numero) FROM vendas v WHERE v.empresa_id = e.id), 0) + 1);

-- ----------------------------------------------------------------------------
-- PASSO 5: empresa_id e numero passam a ser obrigatórios
-- ----------------------------------------------------------------------------
ALTER TABLE usuarios MODIFY empresa_id INT UNSIGNED NOT NULL;
ALTER TABLE categorias MODIFY empresa_id INT UNSIGNED NOT NULL;
ALTER TABLE produtos MODIFY empresa_id INT UNSIGNED NOT NULL;
ALTER TABLE vendas MODIFY empresa_id INT UNSIGNED NOT NULL;
ALTER TABLE itens_venda MODIFY empresa_id INT UNSIGNED NOT NULL;
ALTER TABLE movimentacoes MODIFY empresa_id INT UNSIGNED NOT NULL;
ALTER TABLE documentos MODIFY empresa_id INT UNSIGNED NOT NULL;
ALTER TABLE vendas MODIFY numero INT UNSIGNED NOT NULL;

-- ----------------------------------------------------------------------------
-- PASSO 6: chaves únicas e índices (por empresa)
-- ----------------------------------------------------------------------------
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE usuarios ADD UNIQUE KEY uq_usuarios_empresa_id (empresa_id, id)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND INDEX_NAME = 'uq_usuarios_empresa_id');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) > 0, 'ALTER TABLE categorias DROP INDEX uq_categorias_nome', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categorias' AND INDEX_NAME = 'uq_categorias_nome');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE categorias ADD UNIQUE KEY uq_categorias_empresa_nome (empresa_id, nome)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categorias' AND INDEX_NAME = 'uq_categorias_empresa_nome');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE categorias ADD UNIQUE KEY uq_categorias_empresa_id (empresa_id, id)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categorias' AND INDEX_NAME = 'uq_categorias_empresa_id');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) > 0, 'ALTER TABLE produtos DROP INDEX uq_produtos_codigo', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produtos' AND INDEX_NAME = 'uq_produtos_codigo');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE produtos ADD UNIQUE KEY uq_produtos_empresa_codigo (empresa_id, codigo)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produtos' AND INDEX_NAME = 'uq_produtos_empresa_codigo');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE produtos ADD UNIQUE KEY uq_produtos_empresa_id (empresa_id, id)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produtos' AND INDEX_NAME = 'uq_produtos_empresa_id');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE produtos ADD KEY idx_produtos_emp_nome (empresa_id, nome)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produtos' AND INDEX_NAME = 'idx_produtos_emp_nome');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE produtos ADD KEY idx_produtos_emp_categoria (empresa_id, categoria_id)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produtos' AND INDEX_NAME = 'idx_produtos_emp_categoria');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE vendas ADD UNIQUE KEY uq_vendas_empresa_numero (empresa_id, numero)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendas' AND INDEX_NAME = 'uq_vendas_empresa_numero');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE vendas ADD UNIQUE KEY uq_vendas_empresa_id (empresa_id, id)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendas' AND INDEX_NAME = 'uq_vendas_empresa_id');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE vendas ADD KEY idx_vendas_emp_data (empresa_id, data_venda)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendas' AND INDEX_NAME = 'idx_vendas_emp_data');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE vendas ADD KEY idx_vendas_emp_usuario (empresa_id, usuario_id)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendas' AND INDEX_NAME = 'idx_vendas_emp_usuario');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE itens_venda ADD KEY idx_itens_venda_emp_venda (empresa_id, venda_id)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'itens_venda' AND INDEX_NAME = 'idx_itens_venda_emp_venda');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE itens_venda ADD KEY idx_itens_venda_emp_produto (empresa_id, produto_id)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'itens_venda' AND INDEX_NAME = 'idx_itens_venda_emp_produto');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE movimentacoes ADD UNIQUE KEY uq_mov_empresa_id (empresa_id, id)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movimentacoes' AND INDEX_NAME = 'uq_mov_empresa_id');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE movimentacoes ADD KEY idx_mov_emp_produto_data (empresa_id, produto_id, data_movimentacao)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movimentacoes' AND INDEX_NAME = 'idx_mov_emp_produto_data');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE movimentacoes ADD KEY idx_mov_emp_usuario (empresa_id, usuario_id)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movimentacoes' AND INDEX_NAME = 'idx_mov_emp_usuario');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE movimentacoes ADD KEY idx_mov_emp_venda (empresa_id, venda_id)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movimentacoes' AND INDEX_NAME = 'idx_mov_emp_venda');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE documentos ADD KEY idx_documentos_emp_usuario (empresa_id, usuario_id)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'documentos' AND INDEX_NAME = 'idx_documentos_emp_usuario');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE documentos ADD KEY idx_documentos_emp_venda (empresa_id, venda_id)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'documentos' AND INDEX_NAME = 'idx_documentos_emp_venda');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE documentos ADD KEY idx_documentos_emp_mov (empresa_id, movimentacao_id)', 'DO 0') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'documentos' AND INDEX_NAME = 'idx_documentos_emp_mov');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- PASSO 7: remove as 10 chaves estrangeiras simples antigas
-- ----------------------------------------------------------------------------
SET @sql = (SELECT IF(COUNT(*) > 0, 'ALTER TABLE produtos DROP FOREIGN KEY fk_produtos_categoria', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produtos' AND CONSTRAINT_NAME = 'fk_produtos_categoria' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) > 0, 'ALTER TABLE vendas DROP FOREIGN KEY fk_vendas_usuario', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendas' AND CONSTRAINT_NAME = 'fk_vendas_usuario' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) > 0, 'ALTER TABLE itens_venda DROP FOREIGN KEY fk_itens_venda_venda', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'itens_venda' AND CONSTRAINT_NAME = 'fk_itens_venda_venda' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) > 0, 'ALTER TABLE itens_venda DROP FOREIGN KEY fk_itens_venda_produto', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'itens_venda' AND CONSTRAINT_NAME = 'fk_itens_venda_produto' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) > 0, 'ALTER TABLE movimentacoes DROP FOREIGN KEY fk_mov_produto', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movimentacoes' AND CONSTRAINT_NAME = 'fk_mov_produto' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) > 0, 'ALTER TABLE movimentacoes DROP FOREIGN KEY fk_mov_usuario', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movimentacoes' AND CONSTRAINT_NAME = 'fk_mov_usuario' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) > 0, 'ALTER TABLE movimentacoes DROP FOREIGN KEY fk_mov_venda', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movimentacoes' AND CONSTRAINT_NAME = 'fk_mov_venda' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) > 0, 'ALTER TABLE documentos DROP FOREIGN KEY fk_documentos_usuario', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'documentos' AND CONSTRAINT_NAME = 'fk_documentos_usuario' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) > 0, 'ALTER TABLE documentos DROP FOREIGN KEY fk_documentos_venda', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'documentos' AND CONSTRAINT_NAME = 'fk_documentos_venda' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) > 0, 'ALTER TABLE documentos DROP FOREIGN KEY fk_documentos_movimentacao', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'documentos' AND CONSTRAINT_NAME = 'fk_documentos_movimentacao' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- PASSO 8: chaves estrangeiras de empresa e chaves COMPOSTAS (empresa_id, id)
-- ----------------------------------------------------------------------------
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE usuarios ADD CONSTRAINT fk_usuarios_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND CONSTRAINT_NAME = 'fk_usuarios_empresa' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE categorias ADD CONSTRAINT fk_categorias_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categorias' AND CONSTRAINT_NAME = 'fk_categorias_empresa' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE produtos ADD CONSTRAINT fk_produtos_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produtos' AND CONSTRAINT_NAME = 'fk_produtos_empresa' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE vendas ADD CONSTRAINT fk_vendas_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendas' AND CONSTRAINT_NAME = 'fk_vendas_empresa' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE itens_venda ADD CONSTRAINT fk_itens_venda_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'itens_venda' AND CONSTRAINT_NAME = 'fk_itens_venda_empresa' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE movimentacoes ADD CONSTRAINT fk_mov_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movimentacoes' AND CONSTRAINT_NAME = 'fk_mov_empresa' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE documentos ADD CONSTRAINT fk_documentos_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'documentos' AND CONSTRAINT_NAME = 'fk_documentos_empresa' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE produtos ADD CONSTRAINT fk_produtos_categoria_emp FOREIGN KEY (empresa_id, categoria_id) REFERENCES categorias (empresa_id, id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produtos' AND CONSTRAINT_NAME = 'fk_produtos_categoria_emp' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE vendas ADD CONSTRAINT fk_vendas_usuario_emp FOREIGN KEY (empresa_id, usuario_id) REFERENCES usuarios (empresa_id, id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendas' AND CONSTRAINT_NAME = 'fk_vendas_usuario_emp' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE itens_venda ADD CONSTRAINT fk_itens_venda_venda_emp FOREIGN KEY (empresa_id, venda_id) REFERENCES vendas (empresa_id, id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'itens_venda' AND CONSTRAINT_NAME = 'fk_itens_venda_venda_emp' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE itens_venda ADD CONSTRAINT fk_itens_venda_produto_emp FOREIGN KEY (empresa_id, produto_id) REFERENCES produtos (empresa_id, id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'itens_venda' AND CONSTRAINT_NAME = 'fk_itens_venda_produto_emp' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE movimentacoes ADD CONSTRAINT fk_mov_produto_emp FOREIGN KEY (empresa_id, produto_id) REFERENCES produtos (empresa_id, id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movimentacoes' AND CONSTRAINT_NAME = 'fk_mov_produto_emp' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE movimentacoes ADD CONSTRAINT fk_mov_usuario_emp FOREIGN KEY (empresa_id, usuario_id) REFERENCES usuarios (empresa_id, id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movimentacoes' AND CONSTRAINT_NAME = 'fk_mov_usuario_emp' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE movimentacoes ADD CONSTRAINT fk_mov_venda_emp FOREIGN KEY (empresa_id, venda_id) REFERENCES vendas (empresa_id, id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movimentacoes' AND CONSTRAINT_NAME = 'fk_mov_venda_emp' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE documentos ADD CONSTRAINT fk_documentos_usuario_emp FOREIGN KEY (empresa_id, usuario_id) REFERENCES usuarios (empresa_id, id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'documentos' AND CONSTRAINT_NAME = 'fk_documentos_usuario_emp' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE documentos ADD CONSTRAINT fk_documentos_venda_emp FOREIGN KEY (empresa_id, venda_id) REFERENCES vendas (empresa_id, id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'documentos' AND CONSTRAINT_NAME = 'fk_documentos_venda_emp' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE documentos ADD CONSTRAINT fk_documentos_mov_emp FOREIGN KEY (empresa_id, movimentacao_id) REFERENCES movimentacoes (empresa_id, id)', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'documentos' AND CONSTRAINT_NAME = 'fk_documentos_mov_emp' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- PASSO 9: VERIFICAÇÃO (confira os resultados)
-- ----------------------------------------------------------------------------
-- 9.1  Registros sem empresa: todos os valores devem ser 0.
SELECT 'usuarios' AS tabela, COUNT(*) AS sem_empresa FROM usuarios WHERE empresa_id IS NULL
UNION ALL SELECT 'categorias', COUNT(*) FROM categorias WHERE empresa_id IS NULL
UNION ALL SELECT 'produtos', COUNT(*) FROM produtos WHERE empresa_id IS NULL
UNION ALL SELECT 'vendas', COUNT(*) FROM vendas WHERE empresa_id IS NULL
UNION ALL SELECT 'itens_venda', COUNT(*) FROM itens_venda WHERE empresa_id IS NULL
UNION ALL SELECT 'movimentacoes', COUNT(*) FROM movimentacoes WHERE empresa_id IS NULL
UNION ALL SELECT 'documentos', COUNT(*) FROM documentos WHERE empresa_id IS NULL;

-- 9.2  Misturas entre empresas: o resultado deve ser 0.
SELECT (SELECT COUNT(*) FROM produtos p INNER JOIN categorias c ON c.id = p.categoria_id WHERE c.empresa_id <> p.empresa_id)
     + (SELECT COUNT(*) FROM itens_venda i INNER JOIN vendas v ON v.id = i.venda_id WHERE v.empresa_id <> i.empresa_id)
     + (SELECT COUNT(*) FROM itens_venda i INNER JOIN produtos p ON p.id = i.produto_id WHERE p.empresa_id <> i.empresa_id)
     + (SELECT COUNT(*) FROM movimentacoes m INNER JOIN produtos p ON p.id = m.produto_id WHERE p.empresa_id <> m.empresa_id)
     + (SELECT COUNT(*) FROM vendas v INNER JOIN usuarios u ON u.id = v.usuario_id WHERE u.empresa_id <> v.empresa_id)
       AS misturas_entre_empresas;

-- 9.3  Chaves estrangeiras: o resultado esperado é 17 (7 de empresa + 10 compostas).
SELECT COUNT(*) AS chaves_estrangeiras
FROM information_schema.TABLE_CONSTRAINTS
WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'FOREIGN KEY';

-- 9.4  Empresas, contador de vendas e quantidade de registros (os totais devem bater
--      com os do banco ANTES da migração).
SELECT e.id, e.nome, e.proximo_numero_venda,
       (SELECT COUNT(*) FROM usuarios u WHERE u.empresa_id = e.id) AS usuarios,
       (SELECT COUNT(*) FROM categorias c WHERE c.empresa_id = e.id) AS categorias,
       (SELECT COUNT(*) FROM produtos p WHERE p.empresa_id = e.id) AS produtos,
       (SELECT COUNT(*) FROM vendas v WHERE v.empresa_id = e.id) AS vendas,
       (SELECT COUNT(*) FROM movimentacoes m WHERE m.empresa_id = e.id) AS movimentacoes,
       (SELECT COUNT(*) FROM documentos d WHERE d.empresa_id = e.id) AS documentos
FROM empresas e;

SET SQL_SAFE_UPDATES = 1;
SELECT 'Migração 001 concluída. Confira os resultados do PASSO 9.' AS fim;
