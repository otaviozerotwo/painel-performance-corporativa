import tempfile
import unittest
from decimal import Decimal
from pathlib import Path
import sys
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from validacao_csv import ErroCSV, carregar_csv, decimal_valido, mes_valido


class TestCSV(unittest.TestCase):
    def arquivo(self, conteudo: str, encoding="utf-8"):
        diretorio = tempfile.TemporaryDirectory()
        self.addCleanup(diretorio.cleanup)
        p = Path(diretorio.name) / "test.csv"
        p.write_text(conteudo, encoding=encoding)
        return p

    def test_amostra_com_acentos(self):
        p = self.arquivo(
            "indicador;competencia;meta;realizado\n"
            "Cadastros concluídos;2026-08;180;175,25\n"
        )
        linhas = carregar_csv(p)
        self.assertEqual(len(linhas), 1)
        self.assertEqual(linhas[0].indicador, "Cadastros concluídos")
        self.assertEqual(linhas[0].meta, Decimal("180.00"))
        self.assertEqual(linhas[0].realizado, Decimal("175.25"))

    def test_utf8_com_bom(self):
        p = self.arquivo(
            "indicador;competencia;meta;realizado\n"
            "Atendimentos;2026-08;0;0\n", encoding="utf-8-sig",
        )
        self.assertEqual(carregar_csv(p)[0].meta, Decimal("0.00"))

    def test_duplicado_interno(self):
        p = self.arquivo(
            "indicador;competencia;meta;realizado\n"
            "A;2026-08;1;2\n"
            "a;2026-08;3;4\n"
        )
        with self.assertRaisesRegex(ErroCSV, "repetidos"):
            carregar_csv(p)

    def test_linha_com_coluna_extra(self):
        p = self.arquivo(
            "indicador;competencia;meta;realizado\n"
            "A;2026-08;1;2;EXTRA\n"
        )
        with self.assertRaisesRegex(ErroCSV, "quantidade incorreta"):
            carregar_csv(p)

    def test_sem_nome(self):
        p = self.arquivo("indicador;competencia;meta;realizado\n;2026-08;1;2\n")
        with self.assertRaisesRegex(ErroCSV, "indicador vazio"):
            carregar_csv(p)

    def test_mes_invalido(self):
        with self.assertRaises(ValueError):
            mes_valido("2026-13")
        with self.assertRaises(ValueError):
            mes_valido("26-01")

    def test_decimal_invalido(self):
        for valor in ["-1", "1.234,50", "1.234", "1,999", "abc", ""]:
            with self.subTest(valor=valor):
                with self.assertRaises(ValueError):
                    decimal_valido(valor)

    def test_decimal_valido(self):
        for entrada, esperado in [
            ("0", "0.00"), ("15,5", "15.50"), ("25.50", "25.50"),
            ("9999999999,99", "9999999999.99"),
        ]:
            with self.subTest(entrada=entrada):
                self.assertEqual(decimal_valido(entrada), Decimal(esperado))

    def test_csv_invalid_utf8(self):
        p = self.arquivo("indicador;competencia;meta;realizado\nA;2026-08;1;2\n")
        p.write_bytes(b"indicador;competencia;meta;realizado\n\xff;2026-08;1;2\n")
        with self.assertRaisesRegex(ErroCSV, "UTF-8"):
            carregar_csv(p)


if __name__ == "__main__":
    unittest.main()
