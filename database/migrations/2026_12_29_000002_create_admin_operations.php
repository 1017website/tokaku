<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->string('actor');
            $table->string('role', 40);
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->string('action', 120)->index();
            $table->string('target')->nullable();
            $table->string('result', 24);
            $table->timestamp('created_at')->index();
        });
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->string('audience', 20);
            $table->timestamp('starts_at')->useCurrent();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamps();
        });
        Schema::create('message_templates', function (Blueprint $table) {
            $table->string('event_channel', 80)->primary();
            $table->string('subject');
            $table->text('body');
            $table->timestamps();
        });
        Schema::table('pricing_plans', function (Blueprint $table) {
            $table->json('enabled_modules')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pricing_plans', fn (Blueprint $table) => $table->dropColumn('enabled_modules'));
        Schema::dropIfExists('message_templates');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('admin_activities');
    }
};
