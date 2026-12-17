<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\CLI\CLI;

class AdminSeeder extends Seeder
{
    public function run()
    {
        $email = strtolower(trim((string) env('DEMO_ADMIN_EMAIL', '')));
        $password = (string) env('DEMO_ADMIN_PASSWORD', '');
        $name = trim((string) env('DEMO_ADMIN_NAME', 'Assessment Admin'));

        if ($email === '' || $password === '') {
            CLI::write('Admin seeder skipped: set DEMO_ADMIN_EMAIL and DEMO_ADMIN_PASSWORD in backend/.env.', 'yellow');
            return;
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
            throw new \RuntimeException('Admin seed requires a valid email and a password of at least 12 characters.');
        }

        $role = $this->db->table('roles')->where('name', 'admin')->get()->getRowArray();
        if ($role === null) {
            throw new \RuntimeException('Admin role is missing. Run RoleSeeder first.');
        }
        $existing = $this->db->table('users')->where('email', $email)->get()->getRowArray();
        if ($existing !== null) {
            CLI::write('Admin already exists; no password was changed.', 'yellow');
            return;
        }

        $this->db->table('users')->insert([
            'name' => $name !== '' ? $name : 'Assessment Admin',
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role_id' => (int) $role['id'],
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        CLI::write('Admin account created from environment settings.', 'green');
    }
}
