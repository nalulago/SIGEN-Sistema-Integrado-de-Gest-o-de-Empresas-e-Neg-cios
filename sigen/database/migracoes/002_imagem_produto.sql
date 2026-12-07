-- ============================================================================
-- Adiciona produtos.imagem (nome do arquivo da foto, NULL = imagem padrão).
-- Nenhum dado existente é alterado. Pode ser executada mais de uma vez.
-- ============================================================================

SELECT IF(DATABASE() IS NULL,
          'ERRO: nenhum banco selecionado. Selecione o banco e importe de novo.',
          CONCAT('Migrando o banco: ', DATABASE())) AS aviso;

SET @sql = (SELECT IF(COUNT(*) = 0,
                      'ALTER TABLE produtos ADD COLUMN imagem VARCHAR(80) NULL AFTER descricao',
                      'DO 0')
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produtos' AND COLUMN_NAME = 'imagem');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Verificação: deve mostrar 1 linha (a coluna imagem) e todos os produtos com imagem NULL.
SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produtos' AND COLUMN_NAME = 'imagem';
SELECT COUNT(*) AS produtos, SUM(imagem IS NULL) AS sem_foto FROM produtos;
