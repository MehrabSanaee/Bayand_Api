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
        Schema::create('user_credit', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_loan_id');
            $table->unsignedInteger('user_id');
            $table->bigInteger('credit_received');
            $table->bigInteger('credit_amount');
            $table->dateTime('received_date');
            $table->timestamps();

            // Foreign Keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_credit');
    }
};
