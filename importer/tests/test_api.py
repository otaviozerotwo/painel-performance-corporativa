"""Testes da API sem Docker/MySQL: isolamento via repositório falso."""
import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from api import processar_csv


class CursorFalso:
    def __init__(self, conn):
        self.conn = conn
        self.resposta = None

    def __enter__(self):
        return self

    def __exit__(self, *args):
        return False

    def execute(self, sql, params=None):
        sql_normal = " ".join(sql.lower().split())
        if sql_normal.startswith("select id, nome from indicadores"):
            self.resposta = list(self.conn.indicadores)
        elif sql_normal.startswith("select meta, realizado from resultados"):
            key = (params[0], params[1].isoformat())
            self.resposta = self.conn.pendentes.get(key, self.conn.registros.get(key))
        elif sql_normal.startswith("insert into resultados"):
            key = (params[0], params[1].isoformat())
            self.conn.pendentes[key] = {"meta": params[2], "realizado": params[3]}
        else:
            raise ValueError("SQL inesperado: " + sql_normal)

    def fetchall(self):
        return self.resposta

    def fetchone(self):
        return self.resposta


class ConexaoFalsa:
    def __init__(self):
        self.indicadores = [
            {"id": 1, "nome": "Atendimentos"},
            {"id": 2, "nome": "Cadastros concluídos"},
        ]
        self.registros = {}
        self.pendentes = {}
        self.commits = 0

    def cursor(self):
        return CursorFalso(self)

    def begin(self):
        self.pendentes = {}

    def commit(self):
        self.registros.update(self.pendentes)
        self.pendentes = {}
        self.commits += 1

    def rollback(self):
        self.pendentes = {}

    def close(self):
        pass


class TestarAPI(unittest.TestCase):
    def setUp(self):
        self.db = ConexaoFalsa()
        self.conectar = lambda: self.db

    def csv(self, linhas):
        return ("indicador;competencia;meta;realizado\n" + linhas).encode("utf-8")

    def test_previa_nao_grava_e_aceita_acentos(self):
        dados = self.csv("Cadastros concluídos;2026-07;200;210\n")
        resultado = processar_csv(dados, False, self.conectar)
        self.assertTrue(resultado["ok"])
        self.assertEqual(resultado["novos"], 1)
        self.assertEqual(resultado["amostra"][0]["indicador"], "Cadastros concluídos")
        self.assertEqual(self.db.registros, {})

    def test_confirmacao_grava_e_reimportacao_e_idempotente(self):
        dados = self.csv("Atendimentos;2026-07;100,50;101.75\n")
        resultado = processar_csv(dados, True, self.conectar)
        self.assertTrue(resultado["ok"])
        self.assertEqual(resultado["novos"], 1)
        self.assertEqual(self.db.commits, 1)
        repeticao = processar_csv(dados, True, self.conectar)
        self.assertTrue(repeticao["ok"])
        self.assertEqual(repeticao["novos"], 0)
        self.assertEqual(repeticao["identicos"], 1)
        self.assertEqual(len(self.db.registros), 1)

    def test_conflito_nao_sobrescreve_resultados(self):
        primeiro = self.csv("Atendimentos;2026-07;100;110\n")
        segundo = self.csv("Atendimentos;2026-07;100;130\n")
        self.assertTrue(processar_csv(primeiro, True, self.conectar)["ok"])
        erro = processar_csv(segundo, True, self.conectar)
        self.assertFalse(erro["ok"])
        self.assertEqual(next(iter(self.db.registros.values()))["realizado"], "110.00")

    def test_arquivo_invalido_nao_grava(self):
        invalido = self.csv("Atendimentos;2026-13;100;110\n")
        resultado = processar_csv(invalido, True, self.conectar)
        self.assertFalse(resultado["ok"])
        self.assertFalse(self.db.registros)

    def test_indicador_inexistente(self):
        dados = self.csv("Outro indicador;2026-07;100;110\n")
        resultado = processar_csv(dados, True, self.conectar)
        self.assertFalse(resultado["ok"])
        self.assertIn("não encontrado", " ".join(resultado["erros"]))

    def test_multiplos_registros_falha_atomica(self):
        dados = self.csv("Atendimentos;2026-07;100;110\nOutro;2026-07;55;54\n")
        resultado = processar_csv(dados, True, self.conectar)
        self.assertFalse(resultado["ok"])
        self.assertFalse(self.db.registros)

    def test_csv_com_acento_e_bom(self):
        dados = b"\xef\xbb\xbf" + self.csv("Cadastros concluídos;2026-08;250;260\n")
        resultado = processar_csv(dados, False, self.conectar)
        self.assertTrue(resultado["ok"])

    def test_windows_1252_rejeitado(self):
        dados = b"indicador;competencia;meta;realizado\nCadastros conclu\xeddos;2026-08;250;260\n"
        resultado = processar_csv(dados, False, self.conectar)
        self.assertFalse(resultado["ok"])

    def test_arquivo_grande_rejeitado(self):
        resultado = processar_csv(b"x" * 2_000_001, True, self.conectar)
        self.assertFalse(resultado["ok"])


if __name__ == "__main__":
    unittest.main()
