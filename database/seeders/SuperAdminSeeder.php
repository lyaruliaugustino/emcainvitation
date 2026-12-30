<?php

namespace Database\Seeders;

use App\Models\User;
use App\PhoneInput;
use App\Support\TanzanianPhone;
use App\UserRole;
use Illuminate\Database\Seeder;
use RuntimeException;

class SuperAdminSeeder extends Seeder
{
    /**
     * Seed the account that onboards and manages hosts. An existing account keeps its password.
     */
    public function run(): void
    {
        $phone = TanzanianPhone::normalize((string) config('emca.super_admin.phone'), PhoneInput::Registration);
        $password = (string) config('emca.super_admin.password');

        if ($phone === null) {
            throw new RuntimeException('Set EMCA_SUPER_ADMIN_PHONE to a valid number before seeding the super admin.');
        }

        $isNewAccount = User::query()->where('phone', $phone)->doesntExist();

        if ($isNewAccount && $password === '') {
            throw new RuntimeException('Set EMCA_SUPER_ADMIN_PASSWORD before seeding the super admin.');
        }

        $name = (string) config('emca.super_admin.name');
        $parts = preg_split('/\s+/', trim($name), 2) ?: [$name];

        User::query()->updateOrCreate(
            ['phone' => $phone],
            [
                'name' => $name,
                'first_name' => $parts[0] !== '' ? $parts[0] : 'Super',
                'last_name' => $parts[1] ?? 'Admin',
                'email' => null,
                'role' => UserRole::SuperAdmin,
                'email_verified_at' => now(),
                ...($isNewAccount ? ['password' => $password] : []),
            ],
        );
    }
}
