<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mosque_partners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('city', 80);
            $table->string('contact_name', 120)->nullable();
            $table->string('contact_email')->nullable();
            // Printed on posters, so it never changes.
            $table->string('code', 60)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('mosque_partner_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mosque_partner_id');
        });

        Schema::dropIfExists('mosque_partners');
    }
};
