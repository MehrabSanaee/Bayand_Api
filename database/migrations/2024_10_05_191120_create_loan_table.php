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
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->text('logo');
            $table->string('type', 3);
            $table->integer('credit_limit');
            $table->integer('payback_period');
            $table->integer('interest_rate');
            $table->integer('Infrastructure_cost');
            $table->integer('required_auth_level');
            $table->string('min_credit_rating' , 1);
            $table->boolean('required_income_docs')->default(0);
            $table->boolean('status')->default(0);
            $table->text('info')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan');
    }
};
