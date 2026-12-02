<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('slug', 16)->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('mode', 10)->default('free'); // free | fixed
            $table->decimal('min_amount', 12, 2)->nullable();
            $table->decimal('fixed_amount', 12, 2)->nullable();
            $table->decimal('target_amount', 12, 2)->nullable();
            $table->boolean('auto_close')->default(true);
            $table->timestamp('deadline_at')->nullable();
            $table->text('qris_payload')->nullable();
            $table->string('qris_merchant_name')->nullable();
            $table->string('qris_merchant_city')->nullable();
            $table->string('qris_image_path')->nullable();
            $table->string('status', 20)->default('active'); // active | closed
            $table->timestamps();
        });

        Schema::create('pool_banks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pool_id')->constrained('pools')->cascadeOnDelete();
            $table->string('bank_name');
            $table->string('account_number');
            $table->string('account_holder');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('pool_contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pool_id')->constrained('pools')->cascadeOnDelete();
            $table->string('payer_name');
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 50)->default('qris');
            $table->boolean('is_anonymous')->default(false);
            $table->string('status', 20)->default('pending'); // pending | confirmed | rejected
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pool_contributions');
        Schema::dropIfExists('pool_banks');
        Schema::dropIfExists('pools');
    }
};
