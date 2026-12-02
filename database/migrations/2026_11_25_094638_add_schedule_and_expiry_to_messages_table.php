<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->timestamp('scheduled_at')->nullable()->after('delivered_at');
            $table->boolean('is_published')->default(true)->after('scheduled_at');
            $table->timestamp('expires_at')->nullable()->after('is_published');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn(['scheduled_at', 'is_published', 'expires_at']);
        });
    }
};
