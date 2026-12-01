"""L'API, sous `/api` : ce que l'extension lit.

    GET /api/catalogue   fournisseurs et modèles
    GET /api/news        les versions qui ont une page de nouveautés
    GET /api/sante       pour les healthchecks
"""
import json

from fastapi import APIRouter, HTTPException, Request

from . import config
from .reponses import avec_cache

routeur = APIRouter(prefix='/api', tags=['api'])


def lire_catalogue() -> bytes:
    """Les octets du catalogue. Lève si le fichier manque ou n'est pas du
    JSON — un service qui répond 200 avec une liste vide est pire qu'un
    service qui dit franchement qu'il n'a rien."""
    brut = config.CATALOGUE.read_bytes()
    json.loads(brut)
    return brut


@routeur.get('/catalogue', summary='Fournisseurs et modèles servis')
def catalogue(request: Request):
    try:
        brut = lire_catalogue()
    except Exception as e:
        raise HTTPException(503, 'catalogue illisible : {0}'.format(e))
    return avec_cache(request, brut, 'application/json; charset=utf-8')


@routeur.get('/news', summary='Versions qui ont une page de nouveautés')
def news():
    pages = sorted((config.SITE / 'news').glob('v*.html'), reverse=True)
    return [{'version': p.stem, 'url': '/news/{0}'.format(p.stem)} for p in pages]


@routeur.api_route('/sante', methods=['GET', 'HEAD'], summary='Healthcheck')
def sante():
    # Relit le catalogue : un JSON cassé fait tomber le conteneur (Docker)
    # et sortir de la rotation (Traefik) au lieu de servir du vide.
    try:
        lire_catalogue()
    except Exception as e:
        raise HTTPException(503, 'catalogue illisible : {0}'.format(e))
    return {'ok': True}
