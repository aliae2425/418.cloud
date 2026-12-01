"""Réglages, lus une fois dans l'environnement. Chaque valeur a un défaut qui
marche dans l'image : rien n'est obligatoire pour démarrer."""
import os
from pathlib import Path

RACINE = Path(__file__).resolve().parent.parent

CATALOGUE = Path(os.environ.get('CATALOGUE') or RACINE / 'data' / 'catalogue.json')
SITE = Path(os.environ.get('SITE') or RACINE / 'site')

# Le volet de l'extension tourne sur une origine locale servie par WebView2 ;
# sans CORS, le navigateur refuse de lire la réponse. `*` : tout ce qui est
# servi ici est public.
ORIGINE = os.environ.get('ORIGINE') or '*'

# Un quart d'heure : dix Revit qui démarrent ensemble ne tapent qu'une fois,
# et une correction se propage dans la demi-heure.
DUREE = int(os.environ.get('DUREE') or 900)
