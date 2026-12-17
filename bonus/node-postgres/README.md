# Optional Task 5: Node.js / PostgreSQL endpoint

This is a separate porting example for the authenticated task-list endpoint. It uses Express, PostgreSQL, connection pooling (`pg.Pool`) and the short-lived HMAC token returned by the PHP login endpoint when `BONUS_JWT_SECRET` is configured to the same 32+ character value in both services.

## Setup

1. Add the same `BONUS_JWT_SECRET` to `backend/.env` and `bonus/node-postgres/.env`.
2. Log in through the PHP app. The response includes `interop_token` only when the secret is configured.
3. Create a PostgreSQL database and run `schema.sql`.
4. Copy the matching user rows (same numeric ids, names and emails) and the assessment tasks you want to demonstrate into PostgreSQL. This sample intentionally does not create a live MySQL-to-PostgreSQL sync.
5. Install dependencies and start:

```bash
cd bonus/node-postgres
cp .env.example .env
npm install
npm start
```

Call `GET http://localhost:8090/api/tasks` with `Authorization: Bearer <interop_token>`.

## Important differences

- PHP/CodeIgniter uses MySQLi/Query Builder; the variant uses PostgreSQL's `$1`, `$2` parameter placeholders.
- `pg.Pool` reuses connections rather than opening a new database connection for every request.
- Express middleware verifies the signed token before running the endpoint.
- This service is intentionally a read-only endpoint variant, not a second complete backend.
