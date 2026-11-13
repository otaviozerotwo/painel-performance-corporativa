import unittest
from datetime import date
from decimal import Decimal
from pathlib import Path
import sys
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from importar_csv import validar_e_classificar
from validacao_csv import RegistroCSV


class CursorFalso:
    def __init__(self, registros):
        self.registros = registros
        self.resultado = None

    def execute(self, sql, parametros=None):
        if "SELECT id, nome FROM indicadores" in sql:
            self.resultado = [
                {"id": 1, "nome": "Atendimentos"},
                {"id": 2, "nome": "Cadastros concluídos"},
            ]
        elif "SELECT meta, realizado FROM resultados" in sql:
            self.resultado = self.registros.get(tuple(parametros))
        else:
            raise AssertionError("Consulta inesperada: " + sql)

    def fetchall(self):
        return self.resultado

    def fetchone(self):
        return self.resultado


def registro(nome="Atendimentos", meta="10", realizado="11"):
    return RegistroCSV(
        linha=2,
        indicador=nome,
        competencia=date(2026, 8, 1),
        meta=Decimal(meta),
        realizado=Decimal(realizado),
    )


class TestImportador(unittest.TestCase):
    def test_novo(self):
        novos, iguais, erros = validar_e_classificar(CursorFalso({}), [registro()])
        self.assertEqual(len(novos), 1)
        self.assertEqual(iguais, 0)
        self.assertEqual(erros, [])

    def test_ja_existe_igual_ignora(self):
        db = {(1, date(2026, 8, 1)): {
            "meta": Decimal("10.00"), "realizado": Decimal("11.00")
        }}
        novos, iguais, erros = validar_e_classificar(CursorFalso(db), [registro()])
        self.assertEqual(novos, [])
        self.assertEqual(iguais, 1)
        self.assertEqual(erros, [])

    def test_conflito_nao_sobrescreve(self):
        db = {(1, date(2026, 8, 1)): {
            "meta": Decimal("15.00"), "realizado": Decimal("11.00")
        }}
        novos, iguais, erros = validar_e_classificar(CursorFalso(db), [registro()])
        self.assertEqual(novos, [])
        self.assertEqual(iguais, 0)
        self.assertTrue(any("DIFERENTE" in erro for erro in erros))

    def test_indicador_ausente(self):
        novos, iguais, erros = validar_e_classificar(
            CursorFalso({}), [registro(nome="Indicador desconhecido")]
        )
        self.assertEqual(novos, [])
        self.assertEqual(iguais, 0)
        self.assertTrue(any("não encontrado" in erro for erro in erros))

    def test_acentuacao(self):
        novos, iguais, erros = validar_e_classificar(
            CursorFalso({}), [registro(nome="Cadastros concluídos")]
        )
        self.assertEqual(len(novos), 1)
        self.assertEqual(novos[0][0], 2)
        self.assertEqual(erros, [])


if __name__ == "__main__":
    unittest.main()
