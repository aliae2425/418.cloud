FROM python:3.13-slim

# Pas de root. Si quelqu'un trouve un trou dans le service, autant qu'il ne
# tombe pas sur un conteneur privilégié.
RUN useradd --system --no-create-home --uid 10418 cloud

WORKDIR /srv
COPY requirements.txt ./
RUN pip install --no-cache-dir -r requirements.txt

COPY app/ ./app/
COPY site/ ./site/
COPY data/catalogue.json ./data/
USER cloud

ENV PORT=8418 \
    PYTHONUNBUFFERED=1

EXPOSE 8418

# `/api/sante` relit le catalogue : un JSON cassé fait tomber le conteneur au
# lieu de servir une liste vide en silence.
HEALTHCHECK --interval=30s --timeout=3s --start-period=10s --retries=3 \
  CMD python -c "import urllib.request,os;urllib.request.urlopen('http://127.0.0.1:'+os.environ['PORT']+'/api/sante',timeout=2)"

# Derrière Traefik : --proxy-headers pour que les journaux voient le vrai
# client et le vrai schéma, pas l'adresse du proxy.
CMD ["sh", "-c", "exec uvicorn app.main:app --host 0.0.0.0 --port $PORT --proxy-headers --forwarded-allow-ips='*'"]
