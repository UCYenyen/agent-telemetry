<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Registered emails are unverified, so an invite belongs to the account that opened its link.
        Schema::table('concord_room_invites', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('role')->constrained()->nullOnDelete();
        });

        // Each VPS session resumes its own Claude conversation, not the newest one in its folder.
        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->uuid('claude_session_id')->nullable()->after('workdir');
        });
    }

    public function down(): void
    {
        Schema::table('concord_room_invites', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->dropColumn('claude_session_id');
        });
    }
};
