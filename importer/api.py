"""API HTTP local (apenas rede Docker) para prévia e importação de CSV.
Nenhuma porta deste serviço é publicada no host.
"""
from __future__ import annotations

import json
import logging
import tempfile
from decimal import Decimal
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path

from db import conectar
from importar_csv import validar_e_classificar
from validacao_csv import ErroCSV, MAX_BYTES, carregar_csv

logging.basicConfig(level=logging.INFO, format="%(levelname)s %(message)s")
log = logging.getLogger("importador")


def processar_csv(conteudo: bytes, aplicar: bool, conectar_db=conectar) -> dict:
    """Processa um arquivo. Aplica apenas quando 'aplicar' é True.
    Retorno é sempre JSON-serializável; sem operações parciais.
    """
    if not conteudo or len(conteudo) > MAX_BYTES:
        return {"ok": False, "erros": [f"CSV vazio ou maior que {MAX_BYTES} bytes."]}
    temporario = None
    try:
        with tempfile.NamedTemporaryFile(suffix=".csv", delete=False) as tmp:
            tmp.write(conteudo)
            temporario = Path(tmp.name)
        try:
            registros = carregar_csv(temporario)
        except ErroCSV as erro:
            return {"ok": False, "erros": str(erro).splitlines()[:21]}

        conexao = conectar_db()
        try:
            conexao.begin()
            with conexao.cursor() as cursor:
                novos, iguais, erros = validar_e_classificar(cursor, registros)
                if erros:
                    conexao.rollback()
                    return {"ok": False, "erros": erros[:20]}

                novas_linhas = {registro.linha for _, registro in novos}
                amostra = [
                    {
                        "linha": r.linha,
                        "indicador": r.indicador,
                        "competencia": r.competencia.strftime("%Y-%m"),
                        "meta": str(r.meta),
                        "realizado": str(r.realizado),
                        "situacao": "novo" if r.linha in novas_linhas else "idêntico",
                    }
                    for r in registros[:12]
                ]
                if aplicar:
                    for indicador_id, registro in novos:
                        cursor.execute(
                            """
                            INSERT INTO resultados (indicador_id, competencia, meta, realizado)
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
                else:
                    # A prévia NUNCA grava dados.
                    conexao.rollback()

                return {
                    "ok": True,
                    "modo": "aplicado" if aplicar else "previa",
                    "total": len(registros),
                    "novos": len(novos),
                    "identicos": iguais,
                    "amostra": amostra,
                }
        except Exception:
            conexao.rollback()
            log.exception("Falha no processamento ou conflito concorrente")
            return {
                "ok": False,
                "erros": [
                    "Falha ao acessar ou gravar o MySQL. Nenhum novo registro foi confirmado. "
                    "Verifique os logs do importador e execute uma nova prévia."
                ],
            }
        finally:
            conexao.close()
    except Exception:
        log.exception("Falha durante leitura/importação")
        return {"ok": False, "erros": ["Não foi possível processar o CSV. Verifique os logs do importador."]}
    finally:
        if temporario is not None:
            temporario.unlink(missing_ok=True)


class Handler(BaseHTTPRequestHandler):
    server_version = "ImportadorDidatico/1.0"

    def responder(self, status: int, dados: dict) -> None:
        body = json.dumps(dados, ensure_ascii=False).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Cache-Control", "no-store")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def do_GET(self) -> None:
        if self.path == "/health":
            self.responder(200, {"ok": True})
        else:
            self.responder(404, {"ok": False, "erros": ["Rota não encontrada."]})

    def do_POST(self) -> None:
        if self.path not in ("/previa", "/aplicar"):
            self.responder(404, {"ok": False, "erros": ["Rota não encontrada."]})
            return

        if self.headers.get("Transfer-Encoding"):
            self.responder(400, {"ok": False, "erros": ["Envie Content-Length."]})
            return
        try:
            tamanho = int(self.headers.get("Content-Length", ""))
        except ValueError:
            self.responder(411, {"ok": False, "erros": ["Content-Length é obrigatório."]})
            return
        if not (0 < tamanho <= MAX_BYTES):
            self.responder(413, {"ok": False, "erros": [f"Tamanho inválido (máximo {MAX_BYTES} bytes)."]})
            return

        if not self.headers.get("Content-Type", "").lower().startswith("text/csv"):
            self.responder(415, {"ok": False, "erros": ["Envie conteúdo text/csv em UTF-8."]})
            return

        conteudo = self.rfile.read(tamanho)
        resultado = processar_csv(conteudo, self.path == "/aplicar")
        self.responder(200 if resultado["ok"] else 422, resultado)

    def log_message(self, formato: str, *args) -> None:
        log.info("%s - %s", self.address_string(), formato % args)


if __name__ == "__main__":
    servidor = ThreadingHTTPServer(("0.0.0.0", 8000), Handler)
    log.info("Importador iniciado na porta interna 8000")
    servidor.serve_forever()
