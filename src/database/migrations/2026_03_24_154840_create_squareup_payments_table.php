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
        Schema::create('squareup_payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');

            $table->string('square_account_uuid');
            $table->string('customer_profile_uuid')->nullable();
            $table->string('card_uuid')->nullable();

            $table->decimal('amount', 15, 2); // smallest unit (cents)
            $table->string('currency')->default('USD');
            $table->string('status')->default('pending');
            $table->string('square_payment_id')->nullable();  // Square's payment ID (important for reconciliation)
            $table->string('idempotency_key')->unique();   // Prevents duplicate charges
            $table->string('source_id')->nullable();
            $table->text('note')->nullable();
            $table->json('raw_response')->nullable();
            $table->string('receipt_url')->nullable();
            $table->timestamps();

            $table->index(['company_uuid', 'square_account_uuid']);
            $table->index(['company_uuid', 'customer_profile_uuid']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('squareup_payments');
    }
};
