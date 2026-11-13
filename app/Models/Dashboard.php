<?php

declare(strict_types=1);

/**
 * Model da leitura dos resultados para o dashboard.
 * Filtros são sempre parâmetros vinculados via PDO.
 */
final class Dashboard
{
    public function __construct(private PDO $conexao)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarResultados(
        ?int $indicadorId,
        ?string $inicio,
        ?string $fim
    ): array {
        $sql = <<<'SQL'
            SELECT
                r.id,
                r.indicador_id,
                i.nome AS indicador,
                DATE_FORMAT(r.competencia, '%m/%Y') AS competencia,
                DATE_FORMAT(r.competencia, '%Y-%m') AS mes,
                r.meta,
                r.realizado,
                ROUND(
                    100 * (r.realizado - r.meta) / NULLIF(r.meta, 0),
                    1
                ) AS variacao
            FROM resultados AS r
            INNER JOIN indicadores AS i ON i.id = r.indicador_id
        SQL;

        $condicoes = [];
        $parametros = [];

        if ($indicadorId !== null) {
            $condicoes[] = 'r.indicador_id = :indicador_id';
            $parametros[':indicador_id'] = [$indicadorId, PDO::PARAM_INT];
        }
        if ($inicio !== null) {
            $condicoes[] = 'r.competencia >= :inicio';
            $parametros[':inicio'] = [$inicio . '-01', PDO::PARAM_STR];
        }
        if ($fim !== null) {
            $condicoes[] = 'r.competencia <= :fim';
            $parametros[':fim'] = [$fim . '-01', PDO::PARAM_STR];
        }

        if ($condicoes !== []) {
            $sql .= "\nWHERE " . implode(' AND ', $condicoes);
        }
        $sql .= "\nORDER BY r.competencia DESC, i.nome ASC, r.id DESC";

        $comando = $this->conexao->prepare($sql);
        foreach ($parametros as $nome => [$valor, $tipo]) {
            $comando->bindValue($nome, $valor, $tipo);
        }
        $comando->execute();

        return $comando->fetchAll();
    }
}
