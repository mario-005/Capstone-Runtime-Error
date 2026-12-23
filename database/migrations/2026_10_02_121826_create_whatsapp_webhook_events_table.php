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
            CREATE TABLE whatsapp_webhook_events (
                id TEXT PRIMARY KEY,
                device_id_hash TEXT NOT NULL,
                external_message_id TEXT NOT NULL,
                sender_jid_hash TEXT NOT NULL,
                event_type TEXT NOT NULL,
                matched_menu_id TEXT REFERENCES menus(id) ON DELETE RESTRICT,
                order_id TEXT UNIQUE REFERENCES orders(id) ON DELETE RESTRICT,
                status TEXT NOT NULL CHECK (status IN ('RECEIVED', 'IGNORED', 'REJECTED', 'PROCESSED', 'REPLIED', 'REPLY_FAILED')),
                attempt_count INTEGER NOT NULL DEFAULT 0 CHECK (attempt_count >= 0),
                last_error_code TEXT,
                received_at TEXT NOT NULL,
                processed_at TEXT,
                replied_at TEXT,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                UNIQUE (device_id_hash, external_message_id)
            );

            CREATE INDEX whatsapp_webhook_events_status_received_index
                ON whatsapp_webhook_events(status, received_at);
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_webhook_events');
    }
};
