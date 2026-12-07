<?php
declare(strict_types=1);

class DocumentoDAO extends TenantDAO
{
    public function inserir(Documento $d): int
    {
        // Garante que o documento esteja ligado a apenas uma venda ou movimentação.
        if (($d->venda_id !== null) === ($d->movimentacao_id !== null)) {
            throw new LogicException('O documento deve estar ligado a uma venda OU a uma movimentação.');
        }

        $st = $this->pdo->prepare(
            'INSERT INTO documentos (empresa_id, usuario_id, venda_id, movimentacao_id, nome_original, nome_arquivo, tipo_mime, tamanho_bytes)
             VALUES (:empresa_id, :usuario_id, :venda_id, :movimentacao_id, :nome_original, :nome_arquivo, :tipo_mime, :tamanho)'
        );
        $st->execute([
            ':empresa_id'      => $this->empresaId,
            ':usuario_id'      => (int) $d->usuario_id,
            ':venda_id'        => $d->venda_id === null ? null : (int) $d->venda_id,
            ':movimentacao_id' => $d->movimentacao_id === null ? null : (int) $d->movimentacao_id,
            ':nome_original'   => $d->nome_original,
            ':nome_arquivo'    => $d->nome_arquivo,
            ':tipo_mime'       => $d->tipo_mime,
            ':tamanho'         => (int) $d->tamanho_bytes,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /** Se o documento for de outra empresa, retorna como se não existisse. */
    public function buscarPorId(int $id): ?Documento
    {
        $st = $this->pdo->prepare('SELECT * FROM documentos WHERE id = :id AND empresa_id = :empresa_id');
        $st->execute([':id' => $id, ':empresa_id' => $this->empresaId]);
        $linha = $st->fetch();
        return $linha ? new Documento($linha) : null;
    }

    /** Filtros disponíveis: nome do arquivo e tipo de vínculo (venda ou movimentação). */
    public function listar(array $filtros = []): array
    {
        $sql = 'SELECT d.*, u.nome AS usuario_nome, v.numero AS venda_numero
                FROM documentos d
                INNER JOIN usuarios u ON u.id = d.usuario_id AND u.empresa_id = d.empresa_id
                LEFT JOIN vendas v ON v.id = d.venda_id AND v.empresa_id = d.empresa_id
                WHERE d.empresa_id = :empresa_id';
        $params = [':empresa_id' => $this->empresaId];

        if (($filtros['busca'] ?? '') !== '') {
            $sql .= ' AND d.nome_original LIKE :busca';
            $params[':busca'] = like_seguro($filtros['busca']);
        }
        if (($filtros['vinculo'] ?? '') === 'venda') {
            $sql .= ' AND d.venda_id IS NOT NULL';
        } elseif (($filtros['vinculo'] ?? '') === 'movimentacao') {
            $sql .= ' AND d.movimentacao_id IS NOT NULL';
        }

        $sql .= ' ORDER BY d.id DESC LIMIT 300';
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function listarPorVenda(int $vendaId): array
    {
        $st = $this->pdo->prepare(
            'SELECT d.id, d.nome_original, d.tipo_mime, d.tamanho_bytes, d.enviado_em
             FROM documentos d WHERE d.venda_id = :id AND d.empresa_id = :empresa_id ORDER BY d.id DESC'
        );
        $st->execute([':id' => $vendaId, ':empresa_id' => $this->empresaId]);
        return $st->fetchAll();
    }
}