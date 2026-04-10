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
        Schema::create('squareup_accounts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');
            $table->string('application_id');
            $table->string('access_token', 1024);
            $table->string('location_id');
            $table->string('environment')->default('sandbox');
            $table->string('status')->default('active');
            $table->timestamps();

            $table->index('company_uuid');
            $table->index('created_by_uuid');
        });

        Schema::table('squareup_accounts', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'application_id', 'location_id'],
                'squareup_accounts_unique_credential'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('squareup_accounts', function (Blueprint $table) {
            $table->dropUnique('squareup_accounts_unique_credential');
        });

        Schema::dropIfExists('squareup_accounts');
    }
};
