# GOQii Task Manager – Test Report

**Date:** 17 December 2026 (PHP 8.1 compatibility revision)  
**Source:** GOQii `PHP / MySQL / React Developer – Job Description & Practical Assessment`  
**Implementation:** CodeIgniter 4 4.6.5 (PHP 8.1 target) + React/Vite + MySQL

## Checks actually run in the build workspace

**Compatibility target:** CodeIgniter 4.6.5 exact pin; Composer platform PHP 8.1.34. CI4 4.6.5 declares `php: ^8.1`; CI4 4.7.0 raises the minimum to PHP 8.2.

**Compatibility changes made:** `backend/composer.json` now requires PHP `^8.1`, pins `codeigniter4/framework` to exact version `4.6.5`, and sets Composer platform PHP `8.1.34`; `backend/spark` and `backend/public/index.php` permit PHP 8.1; `Dockerfile.backend` uses `php:8.1-apache`; setup and interview documentation have been aligned.


| Check | Result | Notes |
|---|---|---|
| PHP syntax (`php -l`) | PASS | All 37 project PHP files passed using the available PHP 8.4.24 CLI. This is syntax-only; it does not prove a PHP 8.1.34 runtime boot. The workspace did not have PHP 8.1.34 installed. |
| React utility/unit tests (`npm test`) | PASS | 6 tests passed, 0 failed. Covers statuses, priorities, labels, valid/invalid task drafts and text limits. |
| JavaScript syntax (`node --check`) | PASS | API client, task utilities, frontend tests and Node/PostgreSQL endpoint parsed. |
| JSX parse | PASS | All frontend `.jsx` and `.js` source files parsed with the available TypeScript parser; this is not a Vite production build. |
| Python smoke-test script syntax | PASS | `backend/tests/api_smoke.py` compiled with `py_compile`. |
| JSON files | PASS | Composer and both npm package manifests parsed. |
| Docker Compose YAML | PASS | Both compose files parsed as YAML. This does not prove Docker image builds or containers start. |

## Not run in this workspace

| Test | Status | Why |
|---|---|---|
| `composer install` / CodeIgniter Boot / `php spark` | NOT RUN | Composer is not installed and the workspace cannot resolve external package hosts. |
| MySQL migrations, seeders and SQL integration | NOT RUN | No MySQL server/client and no PHP `mysqli` / `pdo_mysql` extensions are available here. |
| Backend API smoke test | NOT RUN | Requires a running CodeIgniter API, MySQL database and a configured admin account. The executable script is included. It checks CSRF rotation on login, duplicate registration, user-role self-escalation prevention, valid/invalid task fields and date, status filtering, page-size capping, CRUD, owner isolation, 401/403 responses, admin listing/counts/reassignment, logout and the post-logout 401 response. |
| `npm run build` | NOT RUN | Frontend dependencies are not installed and package registry access is unavailable here. |
| Docker build / `docker compose up` | NOT RUN | Docker CLI/daemon is not available here. |
| Node/PostgreSQL bonus endpoint | NOT RUN | Requires npm dependencies and a PostgreSQL service. |
| Gemini live request | NOT RUN | Requires a valid Gemini API key and outbound network access. |
| AWS/GCP deployment | NOT RUN | Requires the candidate's cloud account, network, DNS/TLS and deployment credentials. |

## Before submitting to GOQii

1. Use PHP 8.1.34 for this compatibility build and enable `intl`, `mbstring`, `mysqli`, `json` and `openssl`; install Composer 2 and Node.js 22.12+. PHP 8.1 is end-of-life; do not use this compatibility build for public production deployment.
2. Run `composer install`, then migrations and seeders as described in `README.md`.
3. Run `npm install` and commit the generated `frontend/package-lock.json`.
4. Run `scripts/check-static.sh`, then the live API smoke test against a disposable database.
5. Run `npm run build` and verify the app in a browser as Admin and as two separate Users.
6. Capture real MySQL `EXPLAIN` output. Do not use fabricated sample plans.
7. Only mark optional Docker, Node/PostgreSQL, Gemini and Cloud tasks complete after running and documenting them with real evidence.

The source code is prepared, but this report deliberately separates static checks from runtime checks that could not be executed in this environment.
