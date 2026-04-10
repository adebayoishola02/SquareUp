<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('squareup_cards', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');
            $table->uuid('account_uuid'); //From square account's table (the table's uuid)
            $table->uuid('customer_profile_uuid');  //From square customer profile's table (the table's uuid)
            $table->string('square_customer_id');  // Customers's Square ID 
            $table->string('card_id');                    // Square's card ID (e.g., ccd_xxxx)
            $table->string('last_4');
            $table->string('card_brand');                 // VISA, MASTERCARD, etc.
            $table->string('exp_month');
            $table->string('exp_year');
            $table->string('cardholder_name')->nullable();
            $table->string('status')->default('active');  // active, expired, deleted

            $table->text('metadata')->nullable();         // Extra info from Square
            $table->boolean('is_default')->default(false);

            $table->timestamps();

            $table->index('company_uuid');
            $table->index('created_by_uuid');
        });

        Schema::table('squareup_cards', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'customer_profile_uuid', 'card_id'],
                'squareup_cards_unique_credential'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('squareup_cards');
    }
};
