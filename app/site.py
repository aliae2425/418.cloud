"""Le site : pages HTML servies depuis `site/`.

    GET /                 l'accueil
    GET /news/<version>   la page de nouveautés d'une version, ou la page type

`/assets/*` est servi tel quel par `main.py` (StaticFiles).
"""
from fastapi import APIRouter, Path, Request

from . import config
from .reponses import avec_cache

routeur = APIRouter(tags=['site'], include_in_schema=False)

HTML = 'text/html; charset=utf-8'


@routeur.get('/')
def accueil(request: Request):
    return avec_cache(request, (config.SITE / 'index.html').read_bytes(), HTML)


@routeur.get('/news/{version}')
def news(request: Request,
         # Ni `/` ni `..` : rien ne sort de `site/news/`.
         version: str = Path(pattern=r'^[A-Za-z0-9_-][A-Za-z0-9_.-]{0,63}$')):
    page = config.SITE / 'news' / '{0}.html'.format(version)
    # Une version sans page à elle reçoit la page type : la modale de
    # l'extension affiche toujours quelque chose plutôt qu'une erreur.
    if not page.is_file():
        page = config.SITE / 'news' / 'modele.html'
    return avec_cache(request, page.read_bytes(), HTML)
