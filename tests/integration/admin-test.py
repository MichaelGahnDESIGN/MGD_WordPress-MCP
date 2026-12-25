"""Actual wp-admin HTTP forms; no browser or production credentials required."""
import os, subprocess, re, json, urllib.request, urllib.parse, urllib.error
from pathlib import Path
from html.parser import HTMLParser
BASE="http://127.0.0.1:8765"
URL=BASE+"/wp-admin/admin.php?page=mgd-wordpress-mcp"
cookie=subprocess.check_output([os.environ.get("MGD_TEST_PHP","php"),str(Path(__file__).with_name("fixture.php")),"admin-cookie"],text=True).strip()
def request(url, data=None, authenticated=True):
    headers={"Cookie":cookie} if authenticated else {}
    if data is not None: data=urllib.parse.urlencode(data).encode()
    with urllib.request.urlopen(urllib.request.Request(url,data=data,headers=headers),timeout=30) as response:
        return response.read().decode()
class Forms(HTMLParser):
    def __init__(self,body):
        super().__init__(); self.forms=[]; self.form=None; self.feed(body)
    def handle_starttag(self,tag,attributes):
        a=dict(attributes)
        if tag=="form": self.form={}
        if self.form is not None and tag in ("input","button"):
            n=a.get("name")
            if n: self.form[n]=a.get("value","")
    def handle_endtag(self,tag):
        if tag=="form" and self.form is not None:
            self.forms.append(self.form); self.form=None
def form(body,action):
    return next(f for f in Forms(body).forms if f.get("mgd_connect_action")==action)
body=request(URL)
assert 'Neuen Agenten verbinden' in body and 'Freigabeanfragen' in body and 'Deine Verbindungen' in body
assert 'assets/connect.js' in body and 'assets/admin.css' in body
data=form(body,"generate"); data["client_label"]="HTTP Admin Test"
body=request(URL,data)
assert 'Vertraulicher Setup-Prompt' in body and 'Einmaliger Setup-Link' in body
key=re.search(r'#([a-f0-9]{64})',body).group(1)
# A bad nonce must not generate a key.
invalid=dict(data); invalid["_wpnonce"]="invalid"
try:
    request(URL,invalid)
    raise AssertionError("Invalid nonce accepted")
except urllib.error.HTTPError as error:
    assert error.code==403
cancel=form(body,"cancel")
body=request(URL,cancel)
assert 'Setup-Schlüssel ungültig gemacht.' in body and 'HTTP Admin Test' not in body
assert 'Vertraulicher Setup-Prompt' not in body
# Use a fresh key to prove the connection and per-tool controls are rendered.
data=form(body,"generate"); data["client_label"]="HTTP Admin Test Connected"
body=request(URL,data)
key=re.search(r'#([a-f0-9]{64})',body).group(1)
setup=urllib.request.Request(BASE+"/?rest_route=/mgd-wordpress-mcp/v1/setup",data=key.encode(),headers={"Content-Type":"text/plain"})
with urllib.request.urlopen(setup,timeout=30) as response:
    connection=json.load(response)
body=request(URL)
assert "HTTP Admin Test Connected" in body and "Wartet auf Tool-Abruf" in body
assert 'name="tools[create-content]"' in body and ("Website &amp; Wissen" in body or "Website & Wissen" in body)
assert 'name="connect_profile"' in body
subprocess.check_call([os.environ.get("MGD_TEST_PHP","php"),str(Path(__file__).with_name("fixture.php")),"revoke",connection["connection_id"]])
if os.environ.get("MGD_TEST_WOO")=="1":
    body=request(BASE+"/wp-admin/edit.php?post_type=product")
    assert "MGD Testprodukt" in body
print("PASS: real wp-admin, authenticated setup form, nonce, cancellation, local assets, WooCommerce product admin")
