"""Conexão com o mesmo MySQL utilizado pela aplicação PHP."""
import os



def conectar():
    import pymysql
    from pymysql.cursors import DictCursor

    obrigatorias = ("DB_HOST", "DB_NAME", "DB_USER", "DB_PASSWORD")
    ausentes = [chave for chave in obrigatorias if not os.getenv(chave)]
    if ausentes:
        raise RuntimeError(
            "Variáveis obrigatórias não configuradas: " + ", ".join(ausentes)
        )

    return pymysql.connect(
        host=os.environ["DB_HOST"],
        port=3306,
        user=os.environ["DB_USER"],
        password=os.environ["DB_PASSWORD"],
        database=os.environ["DB_NAME"],
        charset="utf8mb4",
        use_unicode=True,
        cursorclass=DictCursor,
        autocommit=False,
        connect_timeout=10,
        read_timeout=20,
        write_timeout=20,
    )
