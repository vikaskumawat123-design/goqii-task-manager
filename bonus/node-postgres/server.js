import 'dotenv/config';
import express from 'express';
import jwt from 'jsonwebtoken';
import pg from 'pg';

const { Pool } = pg;
const app = express();
const port = Number(process.env.PORT || 8090);
const secret = process.env.BONUS_JWT_SECRET || '';
const pool = new Pool({ connectionString: process.env.DATABASE_URL, max: 10, idleTimeoutMillis: 30000 });

app.use(express.json({ limit: '32kb' }));

function authenticate(req, res, next) {
  if (secret.length < 32) return res.status(503).json({ message: 'BONUS_JWT_SECRET must contain at least 32 characters.' });
  const header = req.get('authorization') || '';
  const token = header.startsWith('Bearer ') ? header.slice(7) : '';
  if (!token) return res.status(401).json({ message: 'Bearer token required.' });
  try {
    const claims = jwt.verify(token, secret, { algorithms: ['HS256'], issuer: 'goqii-task-manager' });
    if (!Number.isInteger(Number(claims.sub)) || !['admin', 'user'].includes(claims.role)) {
      return res.status(401).json({ message: 'Token claims are invalid.' });
    }
    req.auth = { userId: Number(claims.sub), role: claims.role };
    return next();
  } catch {
    return res.status(401).json({ message: 'Token is invalid or expired.' });
  }
}

app.get('/health', (_req, res) => res.json({ service: 'node-postgres-variant', status: 'ok' }));

// One equivalent endpoint from Task 1/2: authenticated task listing with owner isolation.
app.get('/api/tasks', authenticate, async (req, res) => {
  try {
    const page = Math.max(1, Number.parseInt(req.query.page || '1', 10) || 1);
    const limit = Math.min(50, Math.max(1, Number.parseInt(req.query.limit || '10', 10) || 10));
    const status = req.query.status || null;
    if (status && !['todo', 'in-progress', 'done'].includes(status)) {
      return res.status(422).json({ message: 'Invalid status filter.' });
    }

    const values = [];
    const conditions = [];
    if (req.auth.role !== 'admin') {
      values.push(req.auth.userId);
      conditions.push(`t.user_id = $${values.length}`);
    }
    if (status) {
      values.push(status);
      conditions.push(`t.status = $${values.length}`);
    }
    const where = conditions.length ? `WHERE ${conditions.join(' AND ')}` : '';
    const countResult = await pool.query(`SELECT COUNT(*)::int AS total FROM tasks t ${where}`, values);
    const total = countResult.rows[0].total;
    const pageValues = [...values, limit, (page - 1) * limit];
    const result = await pool.query(
      `SELECT t.id, t.user_id, t.title, t.description, t.status, t.priority, t.due_date,
              u.name AS owner_name, u.email AS owner_email
       FROM tasks t JOIN users u ON u.id = t.user_id
       ${where}
       ORDER BY t.created_at DESC, t.id DESC
       LIMIT $${pageValues.length - 1} OFFSET $${pageValues.length}`,
      pageValues,
    );
    return res.json({ data: result.rows, meta: { page, limit, total, total_pages: Math.ceil(total / limit) } });
  } catch (error) {
    console.error('Task listing failed:', error.message);
    return res.status(500).json({ message: 'Could not list tasks.' });
  }
});

app.listen(port, () => console.log(`Node/PostgreSQL assessment variant listening on ${port}`));
