<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('squareup_customer_profiles', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');
            $table->string('account_uuid'); //From square account's table  

            $table->string('first_name');
            $table->string('last_name');
            $table->string('company_name')->nullable();
            $table->string('email_address')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('square_reference_id'); //Customer's squares id/uuid
            $table->string('square_customer_id'); //Customer's squares irefrence
            $table->string('note')->nullable();
            $table->string('birthday')->nullable();
            $table->string('address')->nullable();
            $table->string('status')->default('active');  // active, expired, deleted

            $table->timestamps();

            $table->index('company_uuid');
            $table->index('created_by_uuid');
            $table->index(['first_name', 'last_name']);
        });

        Schema::table('squareup_customer_profiles', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'account_uuid', 'square_reference_id'],
                'squareup_profile_unique_credential'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('squareup_customer_profiles');
    }
};
