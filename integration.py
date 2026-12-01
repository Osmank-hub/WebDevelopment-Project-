#!/usr/bin/env python3
"""Run against an isolated temporary database; never touches real account data."""
import http.cookiejar
import os
from pathlib import Path
import re
import secrets
import shutil
import socket
import sqlite3
import subprocess
import tempfile
import time
import unittest
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parents[1]
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None

class PortalTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.php = os.environ.get('PHP_BINARY') or shutil.which('php')
        if not cls.php:
            raise RuntimeError('PHP not found. Add PHP to PATH or set PHP_BINARY to its executable.')
        cls.tmp = tempfile.TemporaryDirectory(prefix='portal-test-')
        cls.db = Path(cls.tmp.name) / 'test.sqlite'
        with socket.socket() as s:
            s.bind(('127.0.0.1', 0)); port = s.getsockname()[1]
        cls.base = f'http://127.0.0.1:{port}/'
        env = os.environ.copy(); env['APP_DB_PATH'] = str(cls.db); env['APP_REQUIRE_HTTPS'] = '0'
        cls.log = open(Path(cls.tmp.name) / 'server.log', 'w+')
        cls.server = subprocess.Popen([cls.php, '-S', f'127.0.0.1:{port}', '-t', str(ROOT)], env=env, stdout=cls.log, stderr=cls.log)
        for _ in range(100):
            try:
                with urllib.request.urlopen(cls.base, timeout=1) as r:
                    if r.status == 200: return
            except (OSError, urllib.error.URLError): time.sleep(.05)
        cls.server.terminate(); cls.server.wait(); cls.log.seek(0)
        raise RuntimeError('PHP server did not start:\n' + cls.log.read())
    @classmethod
    def tearDownClass(cls):
        cls.server.terminate(); cls.server.wait(timeout=5)
        cls.log.close(); cls.tmp.cleanup()
    def setUp(self):
        self.jar = http.cookiejar.CookieJar()
        self.client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar), NoRedirect())
    def request(self, page, data=None):
        encoded = None if data is None else urllib.parse.urlencode(data).encode()
        req = urllib.request.Request(self.base + page, data=encoded)
        try: response = self.client.open(req, timeout=10)
        except urllib.error.HTTPError as e: response = e
        with response:
            return response.code, response.headers, response.read().decode('utf-8')
    def token(self, page):
        status, _, html = self.request(page); self.assertEqual(status, 200)
        match = re.search(r'name="csrf" value="([a-f0-9]+)"', html)
        self.assertIsNotNone(match); return match.group(1)
    def register(self, email=None):
        email = email or f'test-{secrets.token_hex(5)}@example.com'
        password = 'Demonstration-42!'
        result = self.request('signup.php', {'csrf': self.token('signup.php'), 'first_name': 'Aminata', 'last_name': "O'Neil", 'email': email, 'password': password, 'confirm_password': password})
        self.assertEqual(result[0], 303)
        return email, password
    def login(self, email, password):
        return self.request('login.php', {'csrf': self.token('login.php'), 'email': email, 'password': password})
    def test_home_and_headers(self):
        code, headers, html = self.request('index.php')
        self.assertEqual(code, 200); self.assertIn('Osman Aamir Kamara', html)
        self.assertIn('905005240', html); self.assertNotIn('[Your', html)
        self.assertIn('no-store', headers.get('Cache-Control', ''))
        self.assertIn("frame-ancestors 'none'", headers.get('Content-Security-Policy', ''))
        self.assertIn('HttpOnly', headers.get('Set-Cookie', ''))
        self.assertIn('SameSite=Lax', headers.get('Set-Cookie', ''))
    def test_unauthorised_and_method(self):
        self.assertEqual(self.request('dashboard.php')[0], 303)
        self.assertEqual(self.request('logout.php')[0], 405)
    def test_csrf_rejected(self):
        self.assertEqual(self.request('signup.php', {'csrf': 'invalid'})[0], 403)
        self.assertEqual(self.request('login.php', {})[0], 403)
        self.assertEqual(self.request('logout.php', {})[0], 403)
    def test_validation_and_escaping(self):
        _, _, html = self.request('signup.php', {'csrf': self.token('signup.php'), 'first_name': '<script>alert(1)</script>', 'last_name': 'Kamara', 'email': 'bad', 'password': 'short', 'confirm_password': 'other'})
        self.assertIn('Please check your details', html)
        self.assertNotIn('<script>alert(1)</script>', html)
        self.assertIn('&lt;script&gt;', html)
        self.assertIn('The passwords do not match', html)
    def test_registration_duplicate_hash_and_no_password_echo(self):
        email, password = self.register()
        with sqlite3.connect(self.db) as conn:
            row = conn.execute('SELECT password_hash, login_count FROM users WHERE email = ?', (email,)).fetchone()
        self.assertTrue(row[0].startswith('$2y$')); self.assertNotEqual(row[0], password); self.assertEqual(row[1], 0)
        _, _, html = self.request('signup.php', {'csrf': self.token('signup.php'), 'first_name': 'Aminata', 'last_name': 'Kamara', 'email': email.upper(), 'password': password, 'confirm_password': password})
        self.assertIn('already registered', html); self.assertNotIn(password, html)
    def test_complete_journey_and_previous_login(self):
        email, password = self.register()
        old_sid = next(c.value for c in self.jar if c.name == 'dgsl_session')
        self.assertEqual(self.login(email, password)[0], 303)
        new_sid = next(c.value for c in self.jar if c.name == 'dgsl_session')
        self.assertNotEqual(old_sid, new_sid)
        code, _, html = self.request('dashboard.php')
        self.assertEqual(code, 200); self.assertIn(email, html)
        self.assertIn('First login', html); self.assertIn('O&#039;Neil', html)
        self.assertNotIn('password_hash', html)
        with sqlite3.connect(self.db) as conn:
            self.assertEqual(conn.execute('SELECT login_count FROM users WHERE email = ?', (email,)).fetchone()[0], 1)
        self.assertEqual(self.request('logout.php', {'csrf': self.token('dashboard.php')})[0], 303)
        self.assertEqual(self.request('dashboard.php')[0], 303)
        self.assertEqual(self.login(email, password)[0], 303)
        html = self.request('dashboard.php')[2]; self.assertNotIn('First login', html)
    def test_wrong_credentials_and_sql_input(self):
        first = self.login('unknown@example.com', 'Wrong-password-1')[2]
        second = self.login("' OR 1=1 --", 'Wrong-password-1')[2]
        self.assertIn('Incorrect email or password.', first)
        self.assertIn('Incorrect email or password.', second)
        self.assertEqual(self.request('dashboard.php')[0], 303)
    def test_account_isolation(self):
        a, password = self.register(); b, _ = self.register()
        self.assertEqual(self.login(a, password)[0], 303)
        html = self.request('dashboard.php?id=9999')[2]
        self.assertIn(a, html); self.assertNotIn(b, html)
    def test_bcrypt_limit(self):
        long_password = 'A1' + 'x' * 71
        _, _, html = self.request('signup.php', {'csrf': self.token('signup.php'), 'first_name': 'Osman', 'last_name': 'Kamara', 'email': 'long@example.com', 'password': long_password, 'confirm_password': long_password})
        self.assertIn('maximum 72 bytes', html)
        with sqlite3.connect(self.db) as conn:
            self.assertEqual(conn.execute('SELECT COUNT(*) FROM users WHERE email = ?', ('long@example.com',)).fetchone()[0], 0)
    def test_rate_limiting(self):
        # Set the isolated rate record directly to avoid expensive repeated bcrypt calls.
        import hashlib
        key = hashlib.sha256(b'127.0.0.1').hexdigest()
        with sqlite3.connect(self.db) as conn:
            conn.execute('INSERT OR REPLACE INTO login_attempts VALUES (?, 30, ?)', (key, int(time.time())))
        try:
            self.assertEqual(self.login('limited@example.com', 'Wrong-password-1')[0], 429)
        finally:
            with sqlite3.connect(self.db) as conn: conn.execute('DELETE FROM login_attempts')

if __name__ == '__main__':
    unittest.main(verbosity=2)
