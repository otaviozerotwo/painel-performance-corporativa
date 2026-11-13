"""
Importa meta e realizado para indicadores EXISTENTES.

Modo padrão: simulação (sem gravação). Use --aplicar para confirmar.
Toda a operação é atômica: erro ou conflito faz rollback.
"""
import argparse
import sys
from decimal import Decimal
from pathlib import Path

from db import conectar
from validacao_csv import ErroCSV, carregar_csv


def validar_e_classificar(cursor, registros):
    """Retorna as linhas novas e conta as já existentes e idênticas."""
    cursor.execute("SELECT id, nome FROM indicadores ORDER BY id")
    indicadores = {}
    ambiguos = set()

    for item in cursor.fetchall():
        chave = item["nome"].casefold()
        if chave in indicadores:
            ambiguos.add(chave)
        indicadores[chave] = item["id"]

    novos = []
    iguais = 0
    erros = []

    for registro in registros:
        chave = registro.indicador.casefold()
        if chave in ambiguos:
            erros.append(
                f"Linha {registro.linha}: nome de indicador ambíguo no banco "
                f"({registro.indicador})."
            )
            continue
        indicador_id = indicadores.get(chave)
        if indicador_id is None:
            erros.append(
                f"Linha {registro.linha}: indicador não encontrado no banco: "
                f"{registro.indicador!r}. Cadastre-o no painel ou corrija a acentuação."
            )
            continue

        cursor.execute(
            """
            SELECT meta, realizado FROM resultados
            WHERE indicador_id = %s AND competencia = %s
            FOR UPDATE
            """,
            (indicador_id, registro.competencia),
        )
        existente = cursor.fetchone()
        if existente is None:
            novos.append((indicador_id, registro))
        elif (
            Decimal(str(existente["meta"])) == registro.meta
            and Decimal(str(existente["realizado"])) == registro.realizado
        ):
            iguais += 1  # Idempotente: não duplica resultados iguais.
        else:
            erros.append(
                f"Linha {registro.linha}: já existe resultado DIFERENTE para "
                f"{registro.indicador} em {registro.competencia:%Y-%m}. "
                "O importador não sobrescreve dados existentes."
            )
    return novos, iguais, erros


def executar(arquivo: Path, aplicar: bool) -> int:
    try:
        registros = carregar_csv(arquivo)
    except ErroCSV as erro:
        print(f"ERRO NO CSV: {erro}", file=sys.stderr)
        return 2

    conexao = None
    try:
        conexao = conectar()
        conexao.begin()
        with conexao.cursor() as cursor:
            novos, iguais, erros = validar_e_classificar(cursor, registros)
            if erros:
                conexao.rollback()
                print("Importação cancelada. Nenhuma linha foi gravada:", file=sys.stderr)
                for erro in erros[:30]:
                    print(f"- {erro}", file=sys.stderr)
                return 3

            print(f"Arquivo: {arquivo.name}")
            print(f"Registros validados: {len(registros)}")
            print(f"Registros novos: {len(novos)}")
            print(f"Já existentes e idênticos (ignorados): {iguais}")

            if not aplicar:
                conexao.rollback()
                print("SIMULAÇÃO concluída: nenhuma alteração realizada.")
                print("Para gravar: repita o comando com --aplicar")
                return 0

            for indicador_id, registro in novos:
                cursor.execute(
                    """
                    INSERT INTO resultados
                        (indicador_id, competencia, meta, realizado)
                    VALUES (%s, %s, %s, %s)
                    """,
                    (
                        indicador_id,
                        registro.competencia,
                        str(registro.meta),
                        str(registro.realizado),
                    ),
                )

            conexao.commit()
            print(f"SUCESSO: {len(novos)} novo(s) resultado(s) gravado(s).")
            print("Atualize http://localhost:8080/ para conferir os dados.")
            return 0

    except Exception as erro:
        if conexao is not None:
            conexao.rollback()
        print(
            f"Falha de conexão ou gravação; transação revertida: "
            f"{type(erro).__name__}: {erro}",
            file=sys.stderr,
        )
        return 1
    finally:
        if conexao is not None:
            conexao.close()


if __name__ == "__main__":
    parser = argparse.ArgumentParser(
        description="Importação segura de resultados mensais CSV → MySQL."
    )
    parser.add_argument(
        "--arquivo", required=True, type=Path, help="CSV UTF-8 com separador ';'"
    )
    parser.add_argument(
        "--aplicar", action="store_true", help="Confirma gravação; sem isso, apenas simula"
    )
    args = parser.parse_args()
    raise SystemExit(executar(args.arquivo, args.aplicar))
