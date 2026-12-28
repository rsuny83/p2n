<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('photo_privacy', 20)->nullable()->after('relocate');
        });

        // Profiles that were already sent for review get the careful choice.
        DB::table('profiles')->whereNotNull('submitted_at')->update(['photo_privacy' => 'accepted']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn('photo_privacy');
        });
    }
};
