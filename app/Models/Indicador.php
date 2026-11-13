<?php

declare(strict_types=1);

final class Indicador
{
    public function __construct(private PDO $conexao)
    {
    }

    /**
     * Lista todos os indicadores, inclusive os que ainda não têm resultados.
     */
    public function listar(): array
    {
        $sql = 'SELECT id, nome, descricao, criado_em FROM indicadores ORDER BY id DESC';
        return $this->conexao->query($sql)->fetchAll();
    }

    /**
     * Insere um indicador com SQL parametrizado (PDO).
     */
    public function criar(string $nome, ?string $descricao): int
    {
        $sql = 'INSERT INTO indicadores (nome, descricao) VALUES (:nome, :descricao)';
        $comando = $this->conexao->prepare($sql);
        $comando->bindValue(':nome', $nome, PDO::PARAM_STR);
        $comando->bindValue(
            ':descricao',
            $descricao,
            $descricao === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $comando->execute();

        return (int) $this->conexao->lastInsertId();
    }

    public function listarResultados(): array
    {
        $sql = <<<SQL
            SELECT
                i.nome,
                DATE_FORMAT(r.competencia, '%m/%Y') AS competencia,
                r.meta,
                r.realizado,
                ROUND(100 * (r.realizado - r.meta) / NULLIF(r.meta, 0), 1) AS variacao
            FROM resultados AS r
            INNER JOIN indicadores AS i ON i.id = r.indicador_id
            ORDER BY r.competencia DESC, i.nome ASC
        SQL;

        return $this->conexao->query($sql)->fetchAll();
    }
}
