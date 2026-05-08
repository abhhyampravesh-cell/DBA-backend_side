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
            $table->string('ref_name')->nullable();
            $table->string('ref_number')->nullable();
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
