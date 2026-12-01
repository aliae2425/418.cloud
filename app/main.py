"""L'application : l'API sous `/api`, le site à la racine.

    uvicorn app.main:app --port 8418

Les anciennes adresses restent servies : des postes déployés les ont en dur.
"""
from fastapi import FastAPI, Request
from fastapi.middleware.cors import CORSMiddleware
from fastapi.staticfiles import StaticFiles

from . import api, config, site

app = FastAPI(title='418.cloud',
              description="Catalogue et nouveautés de 418.extension.",
              docs_url='/api/docs', redoc_url=None,
              openapi_url='/api/openapi.json')

app.add_middleware(
    CORSMiddleware,
    allow_origins=[config.ORIGINE],
    allow_methods=['GET', 'HEAD'],
    allow_headers=['if-none-match'],
    # L'ETag doit être LISIBLE par la page, sinon le 304 ne sert à rien :
    # sans ça, le navigateur le cache au script.
    expose_headers=['etag'],
    max_age=86400,
)

app.include_router(api.routeur)
app.include_router(site.routeur)
app.mount('/assets', StaticFiles(directory=config.SITE / 'assets'), name='assets')


# --- Compatibilité : adresses d'avant la réorganisation ----------------------
# Servies directement, pas redirigées : un client qui ne suit pas les
# redirections (ou qui perd son ETag au passage) continue de marcher.

@app.get('/api.json', include_in_schema=False)
def ancien_catalogue(request: Request):
    return api.catalogue(request)


@app.api_route('/sante', methods=['GET', 'HEAD'], include_in_schema=False)
def ancienne_sante():
    return api.sante()
