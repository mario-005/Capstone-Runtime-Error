<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('units')->where('code', 'BUNGKUS')->update(['code' => 'BKS']);

        foreach (['menus' => 'MNU', 'ingredients' => 'BHN', 'units' => 'UNT'] as $table => $prefix) {
            $sequence = $table.'_code_sequence';
            DB::statement("DROP SEQUENCE IF EXISTS {$sequence}");
            DB::statement("CREATE SEQUENCE {$sequence} MAXVALUE 999 OWNED BY {$table}.code");
            DB::statement("SELECT setval('{$sequence}', COALESCE(MAX(RIGHT(code, 3)::integer), 0) + 1, false) FROM {$table} WHERE code ~ '^{$prefix}[0-9]{3}$'");
            $default = "'{$prefix}' || lpad(nextval('{$sequence}')::text, 3, '0')";
            DB::statement("UPDATE {$table} SET code = {$default} WHERE code !~ '^[A-Z]{1,3}[0-9]{0,3}$'");
            if ($table !== 'units') {
                DB::statement("ALTER TABLE {$table} ALTER COLUMN code SET DEFAULT ({$default})");
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['menus', 'ingredients', 'units'] as $table) {
            if ($table !== 'units') {
                DB::statement("ALTER TABLE {$table} ALTER COLUMN code DROP DEFAULT");
            }
            DB::statement("DROP SEQUENCE {$table}_code_sequence");
        }
    }
};
