"""Проверка реального HTTP API на локальном стенде; создаёт отдельный тестовый аккаунт."""
import argparse
import http.cookiejar
import json
import secrets
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

parser = argparse.ArgumentParser()
parser.add_argument('--url', default='http://localhost:8080')
parser.add_argument('--origin', default=None)
parser.add_argument('--pdf', default=None)
args = parser.parse_args()
base = args.url.rstrip('/')
origin = args.origin or base
jar = http.cookiejar.CookieJar()
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))

def call(method, path, payload=None, expected=200, csrf=True):
    headers = {'Accept': 'application/json', 'Origin': origin, 'Referer': origin + '/'}
    if payload is not None:
        headers['Content-Type'] = 'application/json'
    if csrf:
        for cookie in jar:
            if cookie.name == 'XSRF-TOKEN':
                headers['X-XSRF-TOKEN'] = urllib.parse.unquote(cookie.value)
    request = urllib.request.Request(base + path, data=None if payload is None else json.dumps(payload).encode(), method=method, headers=headers)
    try:
        response = client.open(request, timeout=60)
    except urllib.error.HTTPError as error:
        response = error
    body = response.read()
    assert response.status == expected, f'{method} {path}: expected {expected}, got {response.status}: {body[:400].decode(errors="replace")}'
    if 'application/json' in response.headers.get('Content-Type', ''):
        return json.loads(body) if body else None
    return body

call('GET', '/sanctum/csrf-cookie', expected=204)
call('POST', '/api/auth/login', {'email':'none@example.test','password':'test'}, expected=419, csrf=False)
print('PASS: запрос без CSRF отклонён')
call('GET', '/api/catalog')
payload = {'year':2024, 'profile':{'resident':'yes','income_scope':'ordinary','income':'1000000.00','tax_paid':'130000.00','other_deductions':'0','social_used':'0','tax_refunded':'0'}, 'expenses':[
    {'type':'treatment','amount':'100000.00','expense_date':'2024-05-20','recipient':'self','params':{'own_funds':True,'provider_valid':True,'medical_code':'1','special_case':False}},
    {'type':'education','amount':'80000.00','expense_date':'2024-09-10','recipient':'child','recipient_key':'Ребёнок 1','params':{'own_funds':True,'provider_valid':True,'foreign_provider':False,'age':12,'full_time':True,'other_parent_amount':'0','special_case':False}},
]}
result = call('POST', '/api/calculations/preview', payload)['data']
assert result['refund'] == '23400.00'
print('PASS: гостевой расчёт нескольких расходов')
password = 'HttpCheck_' + secrets.token_hex(12)
email = 'http-check-' + secrets.token_hex(6) + '@example.test'
call('POST','/api/auth/register',{'name':'Проверка HTTP','email':email,'password':password,'password_confirmation':password,'role':'ADMIN'},expected=201)
call('GET','/sanctum/csrf-cookie',expected=204)
assert call('GET','/api/auth/me')['data']['role'] == 'USER'
call('GET','/api/admin/rules',expected=403)
payload['prepared_document_ids'] = [result['documents'][0]['id']]
saved = call('POST','/api/cases',payload,expected=201)['data']
case_id = saved['id']
assert saved['result']['documents'][0]['completed'] is True
item = saved['result']['documents'][0]['checklist_id']
call('PATCH',f'/api/cases/{case_id}/checklist/{item}',{'completed':False})
assert call('GET',f'/api/cases/{case_id}')['data']['result']['documents'][0]['completed'] is False
assert call('GET','/api/cases')['meta']['total'] == 1
pdf = call('GET',f'/api/cases/{case_id}/pdf')
assert pdf.startswith(b'%PDF-') and len(pdf)>10000
if args.pdf:
    Path(args.pdf).parent.mkdir(parents=True,exist_ok=True)
    Path(args.pdf).write_bytes(pdf)
call('DELETE',f'/api/cases/{case_id}',expected=204)
call('POST','/api/auth/logout',{},expected=204)
call('GET','/api/auth/me',expected=401)
print('PASS: регистрация, защита роли, история, сохранение, чек-лист, PDF, удаление и выход')
print('HTTP smoke passed')
