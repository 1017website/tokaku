<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_outbox', function (Blueprint $table) {
            $table->unsignedBigInteger('reminder_tenant_id')->nullable();
            $table->unsignedTinyInteger('reminder_days')->nullable();
            $table->timestamp('cancelled_at')->nullable();
        });

        // Old reminders have only a subject and an irreversible dedup key.
        // The next cron run links those that still match a current trial.
        foreach ([3, 1] as $days) {
            DB::table('notification_outbox')->whereNull('sent_at')
                ->where('subject', "Trial berakhir dalam $days hari")
                ->update(['reminder_days' => $days]);
        }
    }

    public function down(): void
    {
        Schema::table('notification_outbox', function (Blueprint $table) {
            $table->dropColumn(['reminder_tenant_id', 'reminder_days', 'cancelled_at']);
        });
    }
};
