# GOQii Task Manager

Full-stack task manager built with CodeIgniter 4 (PHP), React 19, and MySQL.

## Login (Admin)

Email: `admin@example.com`
Password: `AdminPass12345!`

Register additional users from the UI — they get the `user` role automatically.

## Run with Docker (easiest)

```bash
cd /var/www/html/goqii-task-manager
docker compose up -d --build
```

Then open: **http://localhost:8081**

To stop: `docker compose down`

## Run without Docker

**Backend:**
```bash
cd backend
cp .env.example .env
# Edit .env with your MySQL details
composer install
php spark migrate
php spark db:seed DatabaseSeeder
php spark serve --host 0.0.0.0 --port 8080
```

**Frontend** (second terminal):
```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```

Open **http://localhost:5173**

## What's included

- Task CRUD (create, list, update, delete) with status and priority
- Filter tasks by status, paginated list
- User registration and login with hashed passwords
- Session auth + CSRF protection on all write endpoints
- Two roles: admin (all tasks, can reassign owners) and user (own tasks only)
- Protected React routes — login required, admin-only UI hidden from users
- MySQL schema with indexes on users, roles, and tasks tables

## Optional (source included, not deployed)

- Task 5: Node.js/Express + PostgreSQL endpoint (`bonus/node-postgres/`)
- Task 6: AWS/GCP deployment runbook (`docs/AWS-DEPLOYMENT.md`)
- Task 7: Gemini AI priority suggestion (needs `GEMINI_API_KEY`, not tested live)

## Before submitting

- Test login as admin and as a normal user
- Verify a normal user gets `403` on another user's task
- Run `php spark migrate` and `php spark db:seed DatabaseSeeder` on a clean database
- Do not commit `.env` files or secrets to Git
