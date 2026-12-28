<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row for each of the two people, because each decides alone.
     */
    public function up(): void
    {
        Schema::create('match_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('suggested_profile_id')->constrained('profiles')->cascadeOnDelete();
            $table->foreignId('suggested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 300)->nullable();
            $table->timestamp('dismissed_at')->nullable();
            $table->timestamps();

            $table->unique(['profile_id', 'suggested_profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_suggestions');
    }
};
