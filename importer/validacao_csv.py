"""Validação de CSV independente do banco de dados (fácil de testar)."""
import csv
import re
import unicodedata
from dataclasses import dataclass
from datetime import date
from decimal import Decimal
from pathlib import Path

CAMPOS = ("indicador", "competencia", "meta", "realizado")
RE_MES = re.compile(r"^(1[0-9]{3}|[2-9][0-9]{3})-(0[1-9]|1[0-2])$")
RE_DECIMAL = re.compile(r"^(?:0|[1-9][0-9]{0,9})(?:[.,][0-9]{1,2})?$")
MAX_LINHAS = 5000
MAX_BYTES = 2_000_000


class ErroCSV(ValueError):
    """Problema no formato ou no conteúdo do arquivo CSV."""


@dataclass(frozen=True)
class RegistroCSV:
    linha: int
    indicador: str
    competencia: date
    meta: Decimal
    realizado: Decimal


def decimal_valido(valor: str) -> Decimal:
    """Mesmo limite DECIMAL(12,2) e regra de não-negatividade do formulário PHP."""
    if not RE_DECIMAL.fullmatch(valor):
        raise ValueError("deve ser positivo ou zero, sem milhar e com até 2 casas decimais")
    return Decimal(valor.replace(",", ".")).quantize(Decimal("0.01"))


def mes_valido(valor: str) -> date:
    if not RE_MES.fullmatch(valor):
        raise ValueError("competencia deve estar no formato AAAA-MM (ex.: 2026-08)")
    ano, mes = map(int, valor.split("-"))
    return date(ano, mes, 1)


def carregar_csv(caminho: Path) -> list[RegistroCSV]:
    if not caminho.is_file():
        raise ErroCSV(f"Arquivo não encontrado: {caminho}")

    if caminho.stat().st_size > MAX_BYTES:
        raise ErroCSV("Arquivo muito grande (máximo 2 MB nesta versão didática).")

    registros: list[RegistroCSV] = []
    chaves: set[tuple[str, date]] = set()
    erros: list[str] = []

    try:
        # utf-8-sig aceita UTF-8 comum e UTF-8 com BOM do Excel.
        with caminho.open("r", encoding="utf-8-sig", newline="") as arquivo:
            leitor = csv.DictReader(arquivo, delimiter=";", strict=True)
            cabecalho = leitor.fieldnames
            if cabecalho is None or [c.strip() for c in cabecalho] != list(CAMPOS):
                raise ErroCSV(
                    "Cabeçalho esperado: indicador;competencia;meta;realizado "
                    "(nesta ordem; separador ponto e vírgula)."
                )

            for row in leitor:
                numero = leitor.line_num
                if len(registros) >= MAX_LINHAS:
                    erros.append(f"Linha {numero}: máximo de {MAX_LINHAS} registros.")
                    break
                if None in row or any(row.get(k) is None for k in CAMPOS):
                    erros.append(f"Linha {numero}: quantidade incorreta de colunas.")
                    continue

                nome = unicodedata.normalize("NFC", row["indicador"].strip())
                competencia_texto = row["competencia"].strip()
                meta_texto = row["meta"].strip()
                realizado_texto = row["realizado"].strip()

                if not nome or len(nome) > 120 or any(ord(c) < 32 for c in nome):
                    erros.append(f"Linha {numero}: indicador vazio, longo ou com caracteres de controle.")
                    continue

                try:
                    competencia = mes_valido(competencia_texto)
                    meta = decimal_valido(meta_texto)
                    realizado = decimal_valido(realizado_texto)
                except ValueError as exc:
                    erros.append(f"Linha {numero}: {exc}")
                    continue

                chave = (nome.casefold(), competencia)
                if chave in chaves:
                    erros.append(
                        f"Linha {numero}: indicador e competência repetidos no próprio CSV."
                    )
                    continue
                chaves.add(chave)
                registros.append(RegistroCSV(numero, nome, competencia, meta, realizado))
    except (UnicodeDecodeError, csv.Error) as exc:
        raise ErroCSV("O arquivo não é um CSV UTF-8 válido: " + str(exc)) from exc

    if erros:
        raise ErroCSV("Corrija o CSV antes de importar:\n- " + "\n- ".join(erros[:20]))
    if not registros:
        raise ErroCSV("O CSV está vazio: informe ao menos uma linha de dados.")
    return registros
