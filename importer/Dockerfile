FROM python:3.12-slim

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1

WORKDIR /srv/importador
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt
COPY . .

# Porta interna da rede Docker: nao publicar para o computador.
EXPOSE 8000
CMD ["python", "api.py"]
