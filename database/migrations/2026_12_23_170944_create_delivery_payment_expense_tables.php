<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE roles DROP CONSTRAINT roles_code_check;
            ALTER TABLE roles ADD CONSTRAINT roles_code_check
                CHECK (code IN ('OWNER_ADMIN', 'ORDER_CLERK', 'KITCHEN', 'INVENTORY', 'DELIVERY'));
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TABLE order_deliveries (
                id TEXT PRIMARY KEY,
                order_id TEXT NOT NULL UNIQUE REFERENCES orders(id) ON DELETE RESTRICT,
                address TEXT NOT NULL,
                recipient_contact TEXT NOT NULL,
                courier_id UUID REFERENCES users(id) ON DELETE RESTRICT,
                delivery_status TEXT NOT NULL DEFAULT 'PENDING' CHECK (
                    delivery_status IN ('PENDING', 'IN_TRANSIT', 'DELIVERED')
                ),
                dispatched_at TEXT,
                delivered_at TEXT,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE payments (
                id TEXT PRIMARY KEY,
                order_id TEXT NOT NULL REFERENCES orders(id) ON DELETE RESTRICT,
                amount NUMERIC NOT NULL CHECK (amount > 0),
                payment_method TEXT NOT NULL CHECK (payment_method IN ('CASH', 'TRANSFER', 'QRIS')),
                paid_at TEXT NOT NULL,
                recorded_by UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                request_key TEXT NOT NULL,
                UNIQUE (recorded_by, request_key)
            );

            CREATE TABLE expenses (
                id TEXT PRIMARY KEY,
                expense_date TEXT NOT NULL,
                category TEXT NOT NULL CHECK (category IN ('INGREDIENT', 'VEHICLE', 'OTHER')),
                amount NUMERIC NOT NULL CHECK (amount > 0),
                description TEXT NOT NULL,
                recorded_by UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                request_key TEXT NOT NULL,
                lock_version INTEGER NOT NULL DEFAULT 0 CHECK (lock_version >= 0),
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                UNIQUE (recorded_by, request_key)
            );

            CREATE INDEX payments_order_index ON payments(order_id);
            CREATE INDEX payments_paid_at_index ON payments(paid_at);
            CREATE INDEX expenses_date_index ON expenses(expense_date);
        SQL);
    }

    /**
     * Reverse the migrations. Fails while the DELIVERY role still exists, so no role assignment is lost silently.
     */
    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE roles DROP CONSTRAINT roles_code_check;
            ALTER TABLE roles ADD CONSTRAINT roles_code_check
                CHECK (code IN ('OWNER_ADMIN', 'ORDER_CLERK', 'KITCHEN', 'INVENTORY'));
        SQL);

        foreach (['expenses', 'payments', 'order_deliveries'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
