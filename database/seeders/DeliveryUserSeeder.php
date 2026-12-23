<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\RoleCode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DeliveryUserSeeder extends Seeder
{
    /**
     * Add the delivery role and its demo account without touching orders or stock.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $courier = User::query()->updateOrCreate(
            ['email' => 'antar@silihasih.com'],
            [
                'name' => 'Bang Ajiz',
                'password_hash' => Hash::make('password'),
                'active' => true,
            ]
        );
        $courier->roles()->sync([Role::query()->where('code', RoleCode::Delivery->value)->firstOrFail()->id]);
    }
}
