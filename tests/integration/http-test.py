"""Actual WP/adapter HTTP requests on a disposable loopback test site."""
import json, os, re, subprocess, urllib.request, urllib.error
from pathlib import Path
from concurrent.futures import ThreadPoolExecutor

BASE = "http://127.0.0.1:8765/?rest_route="
ROUTE = "/mgd-wordpress-mcp/v1/mcp"
FIX = Path(__file__).with_name("fixture.php")
PHP = os.environ.get("MGD_TEST_PHP", "php")
def fixture(*args):
    return subprocess.check_output([PHP, str(FIX), *args], text=True).strip()
def request(route, payload=None, auth=None, headers=None, raw=None):
    h = {"Accept":"application/json, text/event-stream"}
    if headers: h.update(headers)
    if auth: h["Authorization"] = auth
    if raw is not None: data=raw.encode(); h["Content-Type"]="text/plain"
    elif payload is not None: data=json.dumps(payload).encode(); h["Content-Type"]="application/json"
    else: data=None
    req = urllib.request.Request(BASE+route, data=data, headers=h)
    try: resp=urllib.request.urlopen(req,timeout=20)
    except urllib.error.HTTPError as error: resp=error
    with resp:
        body=resp.read().decode()
        if body.startswith("event:") or body.startswith("data:"):
            body=next(x[6:] for x in body.splitlines() if x.startswith("data: "))
        try: decoded=json.loads(body) if body else {}
        except json.JSONDecodeError: raise AssertionError("Response not JSON, HTTP " + str(resp.status))
        return resp.status, resp.headers, decoded
def redeem(key):
    return request("/mgd-wordpress-mcp/v1/setup",raw=key)
def rpc(method, args=None, ident=1):
    p={"jsonrpc":"2.0","method":method}
    if ident is not None: p["id"]=ident
    if args is not None: p["params"]=args
    return p
def success(response):
    status, _, data=response
    assert 200<=status<300 and "error" not in data and not data.get("result",{}).get("isError"), f"RPC failed: HTTP {status}, {str(data)[:500]}"
    return data.get("result",{})
def failure(response):
    status, _, data=response
    assert status>=400 or "error" in data or data.get("result",{}).get("isError"), "Expected denial"
    return data
def connect(auth):
    result=request(ROUTE,rpc("initialize",{"protocolVersion":"2025-11-25","capabilities":{},"clientInfo":{"name":"MGD integration","version":"1.0"}}),auth)
    init=success(result)
    headers={"MCP-Protocol-Version":init["protocolVersion"]}
    if result[1].get("Mcp-Session-Id"): headers["Mcp-Session-Id"]=result[1]["Mcp-Session-Id"]
    status,_,_=request(ROUTE,rpc("notifications/initialized",ident=None),auth,headers)
    assert 200<=status<300
    tools=success(request(ROUTE,rpc("tools/list"),auth,headers))["tools"]
    return headers,{t["name"] for t in tools}
def call(auth,h,slug,args=None):
    return request(ROUTE,rpc("tools/call",{"name":"mgd-wordpress-mcp-"+slug,"arguments":args or {}}),auth,h)
def unwrap(result):
    if "structuredContent" in result: return result["structuredContent"]
    for entry in result.get("content",[]):
        if entry.get("type")=="text":
            try: return json.loads(entry["text"])
            except (ValueError,TypeError): pass
    return result

assert fixture("updater").startswith("PASS")
assert fixture("divi-detection").startswith("PASS")
woo_product=fixture("woo-product") if os.environ.get("MGD_TEST_WOO")=="1" else None
fixture("global","read_only")
expired=fixture("generate"); fixture("expire",expired); assert redeem(expired)[0]==410
assert redeem("invalid")[0]==400
key=fixture("generate")
with ThreadPoolExecutor(2) as pool:
    responses=list(pool.map(redeem,[key,key]))
assert sorted(r[0] for r in responses)==[201,410], "One-time redemption failed"
data=next(r[2] for r in responses if r[0]==201); auth=data["authorization"]; cid=data["connection_id"]
assert auth.startswith("Basic ") and data["profile"]=="read_only"
assert request("/wp/v2/users/me",auth=auth)[0]>=400, "Credential escaped scope"
h,tools=connect(auth)
assert "mgd-wordpress-mcp-site-status" in tools and "mgd-wordpress-mcp-skills-get" in tools
assert "mgd-wordpress-mcp-upload-media-base64" not in tools
assert "mgd-wordpress-mcp-create-content" not in tools
success(call(auth,h,"site-status"))
if woo_product:
    integrations=unwrap(success(call(auth,h,"integrations")))
    assert integrations["woocommerce"]["active"] and integrations["woocommerce"]["version"]=="11.2.2"
    assert request("/wc/v3/products",auth=auth)[0]>=400, "Credential escaped into WooCommerce REST"
    print("PASS: actual WooCommerce detected; managed credentials blocked on WooCommerce REST")
skills=unwrap(success(call(auth,h,"skills-get",{"id":"wordpress"})))
assert "content" in skills and "sha256" in skills
failure(call(auth,h,"skills-get",{"id":"../../wp-config"}))
failure(call(auth,h,"create-content",{"title":"not allowed"}))
assert int(fixture("seen",cid))>0, "Discovery was not recorded"
fixture("global","full_access")
# Local read-only must remain read-only even when the global setting is unrestricted.
failure(call(auth,h,"create-content",{"title":"still denied"}))
fixture("policy",cid,"content_editor",'{"site-status":"deny","create-content":"approve"}')
h,tools=connect(auth)
assert "mgd-wordpress-mcp-site-status" not in tools
failure(call(auth,h,"site-status"))
req={"title":"MGD test draft","status":"draft"}
approval=failure(call(auth,h,"create-content",req))
match=re.search(r"approval_token=([a-f0-9]{64})",json.dumps(approval))
assert match, "Missing request identifier"
token=match.group(1)
failure(call(auth,h,"create-content",{**req,"approval_token":token}))
fixture("approve",token)
other=redeem(fixture("generate"))[2]
fixture("policy",other["connection_id"],"content_editor",'{"create-content":"approve"}')
other_h,_=connect(other["authorization"])
failure(call(other["authorization"],other_h,"create-content",{**req,"approval_token":token}))
fixture("revoke",other["connection_id"])
failure(call(auth,h,"create-content",{**req,"title":"Changed","approval_token":token}))
created=unwrap(success(call(auth,h,"create-content",{**req,"approval_token":token})))
assert created.get("status")=="draft", f"Draft not created: {created}"
failure(call(auth,h,"create-content",{**req,"approval_token":token}))
failure(call(auth,h,"update-plugin",{"plugin":"invalid/invalid.php","confirmation":"UPDATE_PLUGIN"}))
# Administration requires a real human approval even with global full access.
fixture("policy",cid,"admin","{}")
h,tools=connect(auth)
assert "mgd-wordpress-mcp-update-plugin" in tools
trash={"post_id":created["id"],"confirmation":"TRASH_CONTENT"}
approval=failure(call(auth,h,"trash-content",trash))
match=re.search(r"approval_token=([a-f0-9]{64})",json.dumps(approval)); assert match
fixture("approve",match.group(1))
success(call(auth,h,"trash-content",{**trash,"approval_token":match.group(1)}))
# Full access still observes core capabilities and explicit confirmation.
fixture("policy",cid,"full_access","{}")
h,_=connect(auth)
draft=unwrap(success(call(auth,h,"create-content",{"title":"Full access test","status":"draft"})))
success(call(auth,h,"trash-content",{"post_id":draft["id"],"confirmation":"TRASH_CONTENT"}))
subscriber=redeem(fixture("generate-subscriber"))[2]
fixture("policy",subscriber["connection_id"],"full_access","{}")
sub_h,_=connect(subscriber["authorization"])
failure(call(subscriber["authorization"],sub_h,"create-content",{"title":"Role denies write"}))
fixture("revoke",subscriber["connection_id"])
fixture("global","read_only")
failure(call(auth,h,"create-content",{"title":"Global policy still blocks"}))
fixture("pause",cid); failure(request(ROUTE,rpc("tools/list"),auth,h))
fixture("resume",cid); h,_=connect(auth)
fixture("revoke",cid); failure(request(ROUTE,rpc("tools/list"),auth,h))
print("PASS: real WP setup, replay, scoped credentials, MCP handshake, discovery, skills, policies, approvals, draft, pause/resume/revoke")

if woo_product: assert fixture("woo-check",woo_product).startswith("PASS")
