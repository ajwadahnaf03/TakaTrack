<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DefaultCategorySeeder::class);

        // Demo accounts for local development only. Change these passwords before any real use.
        $admin = User::firstOrCreate(['email' => 'admin@takatrack.test'], ['name' => 'Admin', 'password' => 'password']);
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();

        $demo = User::firstOrCreate(['email' => 'demo@takatrack.test'], ['name' => 'Demo Student', 'password' => 'password']);
        if ($demo->accounts()->doesntExist()) {
            $demo->accounts()->createMany([
                ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 1500],
                ['name' => 'bKash', 'type' => 'wallet', 'opening_balance' => 3000],
                ['name' => 'Bank', 'type' => 'bank', 'opening_balance' => 20000],
            ]);
        }
    }
}
