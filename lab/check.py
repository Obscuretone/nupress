#!/usr/bin/env python3
import json
import re
from http.cookiejar import CookieJar
from pathlib import Path
from urllib.error import HTTPError
from urllib.parse import urlencode
from urllib.request import HTTPCookieProcessor, build_opener, urlopen
from xml.etree import ElementTree


BASE_URL = 'http://127.0.0.1:8789'
FIXTURE = 'Defiant baseline fixture'
CHECKOUT = Path(__file__).resolve().parents[1]


def get(path, expected_status=200):
    try:
        response = urlopen(BASE_URL + path, timeout=10)
    except HTTPError as error:
        response = error

    with response:
        assert response.status == expected_status, (path, response.status, expected_status)
        return response.read().decode('utf-8')


home = get('/')
assert FIXTURE in home
assert 'Designed with NuPress' in home
assert 'name="generator" content="NuPress (WordPress base) ' in home
print('PASS home displays the published fixture')

posts = json.loads(get('/?rest_route=/wp/v2/posts&slug=defiant-baseline'))
assert len(posts) == 1 and posts[0]['title']['rendered'] == FIXTURE, posts
print('PASS REST returns the published fixture')

assert 'Synthetic content for the WordPress modernization lab.' in get(f'/?p={posts[0]["id"]}')
print('PASS query permalink renders the post body')

login = get('/wp-login.php')
assert 'id="loginform"' in login
assert 'Powered by NuPress' in login
assert 'NuPress' in get('/wp-login.php?action=lostpassword')
print('PASS login form renders')

assert 'noindex' in home
print('PASS the home page carries the noindex directive')

get('/?p=2147483647', 404)
print('PASS an unknown post returns 404')

password_file = CHECKOUT / '.lab-secrets' / 'admin-password'
cookies = CookieJar()
client = build_opener(HTTPCookieProcessor(cookies))
with client.open(BASE_URL + '/wp-login.php', timeout=10) as response:
    assert response.status == 200

login_form = urlencode({
    'log': 'lab-admin',
    'pwd': password_file.read_text().strip(),
    'testcookie': '1',
    'redirect_to': BASE_URL + '/wp-admin/',
}).encode()
with client.open(BASE_URL + '/wp-login.php', data=login_form, timeout=10) as response:
    assert response.url == BASE_URL + '/wp-admin/', response.url
    dashboard = response.read().decode('utf-8')
    assert 'id="wpadminbar"' in dashboard, "The dashboard is missing the admin toolbar"
    assert 'id="the-comment-list"' in dashboard, "The dashboard is missing the recent comments list"
    assert 'id="wpfooter"' in dashboard and dashboard.rstrip().endswith("</html>"), (
        "WordPress returned an incomplete dashboard"
    )
print('PASS the lab admin can sign in and load the dashboard')
assert any(cookie.name.startswith('wordpress_logged_in_') for cookie in cookies)
assert re.search(r"""\bid=["']wp-admin-bar-wp-logo["']""", dashboard)
assert 'About NuPress' in dashboard
assert 'Thank you for creating with NuPress.' in dashboard
assert 'WordPress Events and News' in dashboard

with client.open(BASE_URL + '/wp-admin/about.php', timeout=10) as response:
    about = response.read().decode('utf-8')
    assert 'Welcome to NuPress' in about
    assert 'NuPress is a fork of WordPress 7.2' in about
    assert 'WordPress 7.2 Release Notes' in about
print('PASS installed branding and upstream attribution')

for path in (
    '/wp-admin/images/nupress-mark.svg',
    '/wp-admin/images/nupress-mark-light.svg',
    '/wp-includes/images/nupress-icon.svg',
    '/wp-includes/images/nupress-icon.png',
):
    with urlopen(BASE_URL + path, timeout=10) as response:
        assert response.read() == (CHECKOUT / 'wordpress' / path.lstrip('/')).read_bytes(), path
        assert response.headers.get_content_type() == ('image/svg+xml' if path.endswith('.svg') else 'image/png'), path
for page in ('about', 'install', 'login'):
    for variant in ('', '-rtl', '.min', '-rtl.min'):
        assert 'nupress-mark' in get(f'/wp-admin/css/{page}{variant}.css'), (page, variant)
with urlopen(BASE_URL + '/favicon.ico', timeout=10) as response:
    assert response.geturl() == BASE_URL + '/wp-includes/images/nupress-icon.png', response.geturl()
    assert response.headers.get_content_type() == 'image/png'
print('PASS NuPress logos and stylesheet variants are served by Apache')

for path, marker in (
    ("/wp-admin/export.php", "id=\"export-filters\""),
    ("/wp-admin/options-general.php", "name=\"siteurl\""),
    ("/wp-admin/themes.php", "id=\"tmpl-theme\""),
):
    with client.open(BASE_URL + path, timeout=10) as response:
        assert response.status == 200 and response.url == BASE_URL + path, (path, response.status, response.url)
        assert marker in response.read().decode("utf-8"), path
    print("PASS " + path + " renders for the lab admin")

export_path = "/wp-admin/export.php?download=true&content=all"
with client.open(BASE_URL + export_path, timeout=10) as response:
    body = response.read()
    assert b'xmlns:wp="http://wordpress.org/export/' in body
    export = ElementTree.fromstring(body)
    assert FIXTURE in [item.findtext("title") for item in export.findall("./channel/item")]
print("PASS the WordPress XML export contains the published fixture")
