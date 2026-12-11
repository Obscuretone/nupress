#!/usr/bin/env python3
import json
from urllib.error import HTTPError
from urllib.request import urlopen


BASE_URL = 'http://127.0.0.1:8789'
FIXTURE = 'Defiant baseline fixture'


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
print('PASS home displays the published fixture')

posts = json.loads(get('/?rest_route=/wp/v2/posts&slug=defiant-baseline'))
assert len(posts) == 1 and posts[0]['title']['rendered'] == FIXTURE, posts
print('PASS REST returns the published fixture')

assert 'Synthetic content for the WordPress modernization lab.' in get(f'/?p={posts[0]["id"]}')
print('PASS query permalink renders the post body')

assert 'id="loginform"' in get('/wp-login.php')
print('PASS login form renders')

assert 'noindex' in home
print('PASS the home page carries the noindex directive')

get('/?p=2147483647', 404)
print('PASS an unknown post returns 404')
