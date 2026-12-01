"""Les routes, de bout en bout, sans réseau.

    pip install -r requirements.txt httpx
    python -m unittest discover tests
"""
import unittest

from fastapi.testclient import TestClient

from app.main import app

client = TestClient(app)


class TestApi(unittest.TestCase):

    def test_catalogue_et_son_alias(self):
        r = client.get('/api/catalogue')
        self.assertEqual(r.status_code, 200)
        self.assertIn('fournisseurs', r.json())
        self.assertEqual(client.get('/api.json').content, r.content)

    def test_etag_rend_304(self):
        etag = client.get('/api/catalogue').headers['etag']
        r = client.get('/api/catalogue', headers={'If-None-Match': etag})
        self.assertEqual(r.status_code, 304)
        self.assertEqual(r.content, b'')

    def test_cors_expose_etag(self):
        r = client.get('/api/catalogue', headers={'Origin': 'https://revit.local'})
        self.assertEqual(r.headers['access-control-allow-origin'], '*')
        self.assertIn('etag', r.headers['access-control-expose-headers'].lower())

    def test_sante_et_son_alias(self):
        self.assertEqual(client.get('/api/sante').json(), {'ok': True})
        self.assertEqual(client.get('/sante').status_code, 200)
        self.assertEqual(client.head('/api/sante').status_code, 200)

    def test_news_liste(self):
        r = client.get('/api/news')
        self.assertEqual(r.status_code, 200)
        self.assertIsInstance(r.json(), list)


class TestSite(unittest.TestCase):

    def test_accueil(self):
        r = client.get('/')
        self.assertEqual(r.status_code, 200)
        self.assertIn('text/html', r.headers['content-type'])

    def test_version_inconnue_rend_la_page_type(self):
        r = client.get('/news/v9.9.9?theme=sombre')
        self.assertEqual(r.status_code, 200)
        self.assertIn('Page type', r.text)

    def test_rien_ne_sort_de_news(self):
        for chemin in ('/news/..%2Fapp%2Fmain', '/news/%2E%2E', '/assets/../app/main.py'):
            r = client.get(chemin)
            self.assertNotIn('FastAPI', r.text, chemin)

    def test_assets(self):
        r = client.get('/assets/418.css')
        self.assertEqual(r.status_code, 200)
        self.assertIn('text/css', r.headers['content-type'])


if __name__ == '__main__':
    unittest.main()
