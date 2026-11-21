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
        Schema::create('credit_transactions', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('credit_id');
            $table->bigInteger('amount');
            $table->bigInteger('type');
            $table->bigInteger('pay_for');
            $table->timestamps();

            // Foreign Keys
            $table->foreign('credit_id')->references('id')->on('user_credit')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('credit_transactions');
    }
};
