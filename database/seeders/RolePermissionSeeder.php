<?php

namespace Database\Seeders;

use App\Support\RbacMatrix;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        RbacMatrix::sync();
    }
}
