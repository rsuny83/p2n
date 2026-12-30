<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array Questions = [
        'marriage_timing', 'future_home', 'future_children', 'schooling', 'work_and_home', 'money', 'faith_at_home', 'family_role',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            foreach (self::Questions as $question) {
                $table->string($question, 30)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn(self::Questions);
        });
    }
};
