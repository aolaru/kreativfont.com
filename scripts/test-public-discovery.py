"""Read-only checks for a deployed theme or a local copy with the catalog fixtures."""
import json
import re
import sys
import time
import urllib.error
import urllib.request
import xml.etree.ElementTree as ET
from html.parser import HTMLParser
from urllib.parse import urlsplit


base = sys.argv[1].rstrip('/')
local = urlsplit(base).hostname in ('127.0.0.1', 'localhost')


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args):
        return None


class Html(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.links, self.canonicals, self.robots, self.images = [], [], [], []
        self.feed(html)

    def handle_starttag(self, name, attrs):
        values = dict(attrs)
        if name == 'a':
            self.links.append(values.get('href', ''))
        if name == 'link' and values.get('rel') == 'canonical':
            self.canonicals.append(values['href'])
        if name == 'meta' and values.get('name') == 'robots':
            self.robots.append(values['content'])
        if name == 'img' and '/assets/pro-library/' in values.get('src', ''):
            self.images.append(values['src'])


def fetch(path, private=False):
    if not local:
        time.sleep(1.2)
    try:
        response = urllib.request.build_opener(NoRedirect).open(base + path, timeout=30)
    except urllib.error.HTTPError as error:
        if private and error.code in (301, 302, 303, 307, 308):
            assert 'noindex' in error.headers.get('X-Robots-Tag', ''), path
            assert 'login' in error.headers.get('Location', ''), path
            return
        raise
    assert not private and response.status == 200, path
    html = response.read().decode()
    if not path.endswith('.xml'):
        assert 'noindex' not in response.headers.get('X-Robots-Tag', ''), path
        doc = Html(html)
        assert not any('noindex' in tag for tag in doc.robots), path
        assert doc.canonicals == [base + path], (path, doc.canonicals)
    return html


def locations(path):
    return [
        el.text for el in ET.fromstring(fetch(path)).findall('.//{*}loc')]


html = fetch('/pro/')
doc = Html(html)
assert '<title>Kreativ Font Pro' in html
assert len(set(doc.images)) >= 25, len(set(doc.images))
assert len({u for u in doc.links if u.startswith(base + '/fonts/')}) >= 22
assert 'kreativ_pro_library_resource' not in html
print('Public offer, catalog covers and font links passed.')
for route in ['library', 'workspace', 'naming', 'pairing', 'geometric', 'generator', 'geometric-generator', 'fancy-text']:
    fetch('/pro/' + route + '/', private=True)
print('All eight private routes redirect guests and return noindex.')

index = locations('/sitemap.xml')
assert not any('archives-sitemap' in u for u in index)
urls = locations('/sitemap-misc.xml') + locations('/page-sitemap.xml')
assert urls.count(base + '/pro/') == 1
assert len([url for url in set(urls) if '/collections/' in url]) == 17
assert len(urls) == len(set(urls))
assert not any(re.search('/(pro/[^/]+|member(ship)?(-|/|$)|checkout|customer-dashboard|logout|welcome-to-kreativ-font-pro)', u) for u in urls)
print('Sitemap, collections and utility exclusions passed.')

lists = set()
for slug in ['best-logo-fonts', 'best-fonts-for-branding', 'best-condensed-fonts', 'best-minimal-fonts', 'best-elegant-serif-fonts']:
    html = fetch('/collections/' + slug)
    schemas = [json.loads(data) for data in re.findall(r'<script[^>]+type=["\x27]application/ld\+json["\x27][^>]*>(.*?)</script>', html, re.S)]
    items = next(s['mainEntity'] for s in schemas if isinstance(s, dict) and s.get('@type') == 'CollectionPage')
    links = [u for u in Html(html).links if u.startswith(base + '/fonts/')]
    assert [item['url'] for item in items['itemListElement']] == links, (slug, links)
    assert items['numberOfItems'] == len(set(links)) == len(links) == 8, slug
    lists.add(frozenset(links))
assert len(lists) == 5
for slug in ['luxury', 'packaging']:
    assert '/blog/best-fonts-for-luxury-packaging' in fetch('/collections/best-' + slug + '-fonts')
print('Five distinct shortlists match their structured data. Two guide links passed.')

for slug in ['andrei-pro','dumitra-the-pastel-hand-font','handa','kreativ-geometric-sans']:
    html = fetch('/fonts/' + slug)
    assert base + '/pro/' in Html(html).links and 'Pro styles' in html, slug
    if slug != 'kreativ-geometric-sans':
        assert 'Earlier release notes' in html and 'Earlier edition rights' in html
html = fetch('/fonts/ibm-plex-sans-font-free-download')
assert 'OFL.txt in the ZIP' in html and 'Read the included OFL.txt' in html
assert not re.search(r'<(?:title|h1)[^>]*>[^<]*\(Commercial Use\)', html)
print('Original editions, Pro links and IBM Plex Sans package evidence passed.')
