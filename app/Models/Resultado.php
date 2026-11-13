<?php

declare(strict_types=1);

final class Resultado
{
    public function __construct(private PDO $conexao)
    {
    }

    public function indicadorExiste(int $indicadorId): bool
    {
        $comando = $this->conexao->prepare(
            'SELECT 1 FROM indicadores WHERE id = :indicador_id LIMIT 1'
        );
        $comando->bindValue(':indicador_id', $indicadorId, PDO::PARAM_INT);
        $comando->execute();

        return $comando->fetchColumn() !== false;
    }

    /**
     * A competencia sempre corresponde ao PRIMEIRO dia do mes (AAAA-MM-01).
     * Valores monetarios/decimais sao passados como strings para evitar
     * arredondamentos desnecessarios com float.
     */
    public function criar(int $indicadorId, string $competencia, string $meta, string $realizado): int
    {
        $sql = <<<'SQL'
            INSERT INTO resultados (indicador_id, competencia, meta, realizado)
            VALUES (:indicador_id, :competencia, :meta, :realizado)
        SQL;

        $comando = $this->conexao->prepare($sql);
        $comando->bindValue(':indicador_id', $indicadorId, PDO::PARAM_INT);
        $comando->bindValue(':competencia', $competencia, PDO::PARAM_STR);
        $comando->bindValue(':meta', $meta, PDO::PARAM_STR);
        $comando->bindValue(':realizado', $realizado, PDO::PARAM_STR);
        $comando->execute();

        return (int) $this->conexao->lastInsertId();
    }
}
