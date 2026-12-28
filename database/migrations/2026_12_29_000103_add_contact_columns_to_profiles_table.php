<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->timestamp('approved_at')->nullable();
            $table->boolean('email_interests')->default(true);
            $table->boolean('email_messages')->default(true);
        });

        DB::table('profiles')->where('status', 'approved')->update(['approved_at' => DB::raw('coalesce(reviewed_at, updated_at)')]);
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn(['approved_at', 'email_interests', 'email_messages']);
        });
    }
};
