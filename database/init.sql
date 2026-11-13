SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS indicadores (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  descricao VARCHAR(255) NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS resultados (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  indicador_id INT UNSIGNED NOT NULL,
  competencia DATE NOT NULL,
  meta DECIMAL(12,2) NOT NULL,
  realizado DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_resultados_indicador
    FOREIGN KEY (indicador_id) REFERENCES indicadores(id),
  CONSTRAINT uq_indicador_competencia UNIQUE (indicador_id, competencia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO indicadores (nome, descricao) VALUES
  ('Atendimentos', 'Quantidade de atendimentos no mês'),
  ('Cadastros concluídos', 'Cadastros finalizados no mês');

INSERT INTO resultados (indicador_id, competencia, meta, realizado) VALUES
  (1, '2026-10-01', 500, 535),
  (1, '2026-11-01', 550, 510),
  (2, '2026-10-01', 200, 218),
  (2, '2026-11-01', 220, 235);