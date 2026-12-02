<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->unsignedInteger('disappearing_after_seconds')->nullable()->after('is_group');
            $table->string('invite_token', 64)->nullable()->unique()->after('disappearing_after_seconds');
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn(['disappearing_after_seconds', 'invite_token']);
        });
    }
};
