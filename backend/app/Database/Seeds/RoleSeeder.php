<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');
        foreach (['admin', 'user'] as $name) {
            $exists = $this->db->table('roles')->where('name', $name)->countAllResults() > 0;
            if (! $exists) {
                $this->db->table('roles')->insert(['name' => $name, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }
}
