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
        Schema::table('district_business_advisors', function (Blueprint $table) {
            $table->string('aadhar_no')->nullable();
            $table->string('aadhar_img')->nullable();
            $table->string('aadhar_back_img')->nullable();
            $table->string('pan_no')->nullable();
            $table->string('pan_img')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('branch_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('ifsc_code')->nullable();
            $table->integer('verify')->default(0);
            $table->string('new')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('district_business_advisors', function (Blueprint $table) {
            //
        });
    }
};
