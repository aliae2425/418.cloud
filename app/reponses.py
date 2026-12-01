"""Une réponse avec ETag et cache, commune à l'API et au site.

Le client renvoie l'empreinte qu'il a ; si elle n'a pas bougé, 304 et zéro
octet sur le fil. Chaque Revit qui démarre tire le catalogue : c'est là que
ça compte.
"""
import hashlib

from fastapi import Request, Response

from . import config


def empreinte(brut: bytes) -> str:
    return '"{0}"'.format(hashlib.sha256(brut).hexdigest()[:16])


def avec_cache(request: Request, brut: bytes, type_: str) -> Response:
    etag = empreinte(brut)
    entetes = {'ETag': etag,
               'Cache-Control': 'public, max-age={0}'.format(config.DUREE)}
    if request.headers.get('if-none-match') == etag:
        return Response(status_code=304, headers=entetes)
    return Response(brut, media_type=type_, headers=entetes)
