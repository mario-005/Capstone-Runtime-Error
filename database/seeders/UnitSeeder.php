<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UnitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            foreach ([
                ['KG', 'Kilogram', 'MASS', 3],
                ['GR', 'Gram', 'MASS', 3],
                ['L', 'Liter', 'VOLUME', 3],
                ['ML', 'Mililiter', 'VOLUME', 3],
                ['BKS', 'Bungkus', 'COUNT', 0],
            ] as [$code, $name, $dimension, $decimalPlaces]) {
                Unit::query()->whereRaw('upper(code) = ?', [$code])->firstOrCreate([], [
                    'code' => $code,
                    'name' => $name,
                    'dimension' => $dimension,
                    'decimal_places' => $decimalPlaces,
                    'active' => true,
                ]);
            }
        });
    }
}
