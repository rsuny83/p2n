<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discount_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->unsignedTinyInteger('percent');
            $table->boolean('is_active')->default(true);
            $table->date('last_day')->nullable();
            $table->unsignedInteger('maximum_uses')->nullable();
            $table->timestamps();
        });

        // What the site shows about a membership without asking Stripe on every page.
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('plan', 20)->nullable();
            $table->unsignedInteger('amount')->nullable();
            $table->timestamp('renews_at')->nullable();
            $table->unsignedBigInteger('discount_code_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropIndex(['discount_code_id']);
            $table->dropColumn(['plan', 'amount', 'renews_at', 'discount_code_id']);
        });

        Schema::dropIfExists('discount_codes');
    }
};
