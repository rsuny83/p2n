<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('draft');

            $table->string('gender', 10);
            $table->date('date_of_birth');
            $table->string('city', 60);

            $table->string('marital_status', 30)->nullable();
            $table->string('children', 30)->nullable();
            $table->string('ethnicity', 30)->nullable();
            $table->unsignedSmallInteger('height_cm')->nullable();
            $table->string('education', 30)->nullable();
            $table->string('occupation', 80)->nullable();
            $table->string('residency', 30)->nullable();

            $table->string('religious_practice', 30)->nullable();
            $table->string('prayer', 30)->nullable();
            $table->string('maslak', 30)->nullable();
            $table->string('hijab_or_beard', 30)->nullable();
            $table->string('smoking', 30)->nullable();
            $table->string('relocate', 30)->nullable();

            $table->text('about_me')->nullable();
            $table->text('looking_for')->nullable();

            $table->timestamp('consented_at');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'gender', 'date_of_birth']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
