#!/usr/bin/env python3
"""End-to-end smoke test for a running local API. Use a disposable database."""
import argparse
import http.cookiejar
import json
import sys
import time
import urllib.error
import urllib.parse
import urllib.request


class Client:
    def __init__(self, base_url):
        self.base_url = base_url.rstrip('/')
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
        self.csrf = None

    def request(self, method, path, body=None, expected=None):
        headers = {'Accept': 'application/json'}
        data = None
        if body is not None:
            data = json.dumps(body).encode()
            headers['Content-Type'] = 'application/json'
        if method not in ('GET', 'HEAD', 'OPTIONS') and path != '/csrf-token':
            self.csrf = self.fetch_csrf()
            headers['X-CSRF-TOKEN'] = self.csrf
        request = urllib.request.Request(self.base_url + path, data=data, headers=headers, method=method)
        try:
            response = self.opener.open(request, timeout=15)
            status, raw = response.status, response.read()
        except urllib.error.HTTPError as error:
            status, raw = error.code, error.read()
        payload = json.loads(raw.decode()) if raw else None
        if expected is not None and status != expected:
            raise AssertionError(f'{method} {path}: expected {expected}, got {status}: {payload}')
        return status, payload

    def fetch_csrf(self):
        _, payload = self.request('GET', '/csrf-token', expected=200)
        token = payload.get('data', {}).get('token')
        if not token:
            raise AssertionError('CSRF token missing from API response')
        return token


def run(args):
    suffix = str(int(time.time()))
    user_a_email = f'smoke-a-{suffix}@example.test'
    user_b_email = f'smoke-b-{suffix}@example.test'
    password = 'Smoke-Test-Password-93!'
    client = Client(args.base_url)
    created_ids = []

    # Public health and unauthenticated access.
    client.request('GET', '/health', expected=200)
    no_auth = Client(args.base_url)
    no_auth.request('GET', '/tasks', expected=401)

    # Register two normal users.
    _, reg_a = client.request('POST', '/auth/register', {'name': 'Smoke User A', 'email': user_a_email, 'password': password}, expected=201)
    user_a_id = reg_a['data']['user']['id']
    assert reg_a['data']['user']['role'] == 'user', 'Registration must never grant admin role'
    client.request('POST', '/auth/register', {'name': 'Duplicate', 'email': user_a_email, 'password': password}, expected=422)
    _, reg_b = client.request('POST', '/auth/register', {'name': 'Smoke User B', 'email': user_b_email, 'password': password}, expected=201)
    user_b_id = reg_b['data']['user']['id']

    # Invalid credentials and normal login.
    client.request('POST', '/auth/login', {'email': user_a_email, 'password': 'wrong-password'}, expected=401)
    pre_login_csrf = client.csrf
    client.request('POST', '/auth/login', {'email': user_a_email, 'password': password}, expected=200)
    _, rotated_token = client.request('GET', '/csrf-token', expected=200)
    assert rotated_token['data']['token'] != pre_login_csrf, 'CSRF token was not rotated after login'
    client.request('GET', '/auth/me', expected=200)

    # User A creates a task, lists it, filters it, updates it, then verifies ownership.
    client.request('POST', '/tasks', {'title': '   '}, expected=422)
    client.request('POST', '/tasks', {'title': 'Invalid status task', 'status': 'blocked'}, expected=422)
    client.request('POST', '/tasks', {'title': 'Invalid date task', 'due_date': '2026-02-30'}, expected=422)
    client.request('POST', '/tasks', {'title': 'Invalid priority task', 'priority': 'urgent'}, expected=422)
    _, created = client.request('POST', '/tasks', {
        'title': 'Smoke test task A', 'description': 'Created by automated test',
        'status': 'todo', 'priority': 'high', 'due_date': None,
    }, expected=201)
    task_a_id = created['data']['id']; created_ids.append(task_a_id)
    client.request('GET', '/tasks?page=not-a-number', expected=422)
    client.request('GET', '/tasks?status=blocked', expected=422)
    _, listing = client.request('GET', '/tasks?page=1&limit=1&status=todo', expected=200)
    assert any(int(item['id']) == int(task_a_id) for item in listing['data']), 'User A did not see own task'
    assert listing['meta']['page'] == 1 and listing['meta']['limit'] == 1
    _, capped_listing = client.request('GET', '/tasks?limit=100', expected=200)
    assert capped_listing['meta']['limit'] == 50, 'Page size should be capped at 50'
    client.request('GET', f'/tasks/{task_a_id}', expected=200)
    client.request('PATCH', f'/tasks/{task_a_id}/status', {'status': 'done'}, expected=200)
    client.request('PUT', f'/tasks/{task_a_id}', {'title': 'Smoke task A updated'}, expected=200)
    client.request('PUT', f'/tasks/{task_a_id}', {'user_id': user_b_id}, expected=403)
    client.request('GET', '/tasks/999999999', expected=404)

    # A regular user cannot assign a task to another account.
    _, ignored_owner = client.request('POST', '/tasks', {
        'title': 'Owner spoof attempt', 'user_id': user_b_id,
    }, expected=201)
    assert int(ignored_owner['data']['user_id']) == int(user_a_id), 'Normal user was able to spoof task owner'
    created_ids.append(ignored_owner['data']['id'])

    # Log in as User B and prove User A's task is not visible and cannot be accessed.
    client.request('POST', '/auth/logout', {}, expected=200)
    client.request('POST', '/auth/login', {'email': user_b_email, 'password': password}, expected=200)
    _, b_tasks = client.request('GET', '/tasks', expected=200)
    assert all(int(item['id']) != int(task_a_id) for item in b_tasks['data']), 'User B could see User A task'
    client.request('GET', f'/tasks/{task_a_id}', expected=403)
    client.request('PUT', f'/tasks/{task_a_id}', {'title': 'Unauthorized'}, expected=403)
    client.request('DELETE', f'/tasks/{task_a_id}', expected=403)
    client.request('GET', '/admin/summary', expected=403)

    # Admin sees all records and can create a task for User B.
    client.request('POST', '/auth/logout', {}, expected=200)
    client.request('POST', '/auth/login', {'email': args.admin_email, 'password': args.admin_password}, expected=200)
    _, admin_users = client.request('GET', '/admin/users', expected=200)
    assert any(int(item['id']) == int(user_a_id) for item in admin_users['data'])
    _, admin_created = client.request('POST', '/tasks', {
        'title': 'Admin assigned task', 'user_id': user_b_id, 'status': 'todo', 'priority': 'medium',
    }, expected=201)
    admin_task_id = admin_created['data']['id']; created_ids.append(admin_task_id)
    assert int(admin_created['data']['user_id']) == int(user_b_id)
    _, reassigned = client.request('PUT', f'/tasks/{admin_task_id}', {'user_id': user_a_id}, expected=200)
    assert int(reassigned['data']['user_id']) == int(user_a_id), 'Admin could not reassign task owner'
    _, admin_tasks = client.request('GET', '/tasks?limit=50', expected=200)
    assert any(int(item['id']) == int(admin_task_id) for item in admin_tasks['data'])
    assert any(int(item['id']) == int(task_a_id) for item in admin_tasks['data']), 'Admin should see tasks owned by other users'
    client.request('GET', '/admin/summary', expected=200)
    _, counts = client.request('GET', '/admin/user-task-counts', expected=200)
    assert any(int(item['id']) == int(user_a_id) for item in counts['data'])

    # The reassigned task is now accessible to User A but not User B.
    client.request('POST', '/auth/logout', {}, expected=200)
    client.request('POST', '/auth/login', {'email': user_b_email, 'password': password}, expected=200)
    client.request('GET', f'/tasks/{admin_task_id}', expected=403)
    client.request('POST', '/auth/logout', {}, expected=200)
    client.request('POST', '/auth/login', {'email': user_a_email, 'password': password}, expected=200)
    client.request('GET', f'/tasks/{admin_task_id}', expected=200)
    client.request('DELETE', f'/tasks/{admin_task_id}', expected=200)
    created_ids.remove(admin_task_id)

    # Delete all remaining test tasks using admin authority.
    client.request('POST', '/auth/logout', {}, expected=200)
    client.request('POST', '/auth/login', {'email': args.admin_email, 'password': args.admin_password}, expected=200)
    for task_id in created_ids:
        client.request('DELETE', f'/tasks/{task_id}', expected=200)
    client.request('POST', '/auth/logout', {}, expected=200)
    client.request('GET', '/auth/me', expected=401)
    print('PASS: health, 401, registration role/duplicate, login + CSRF rotation, invalid date/priority/status, me, task CRUD, status, filters, pagination validation/cap, 404, owner isolation, 403, admin users/summary/counts, admin reassignment, logout/expired session response.')
    print('NOTE: two temporary smoke-test user accounts remain; remove smoke-a-* and smoke-b-* accounts from this disposable database after the run.')


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--base-url', default='http://localhost:8080/api')
    parser.add_argument('--admin-email', required=True)
    parser.add_argument('--admin-password', required=True)
    args = parser.parse_args()
    try:
        run(args)
    except Exception as exc:
        print(f'FAIL: {exc}', file=sys.stderr)
        raise


if __name__ == '__main__':
    main()
