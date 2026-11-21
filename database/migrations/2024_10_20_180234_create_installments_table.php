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
        Schema::create('installments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_loan_id');
            $table->integer('amount');
            $table->timestamp('due_date');
            $table->timestamp('payment_date')->nullable();
            $table->boolean('status')->default(0); 
            $table->timestamps();

            $table->foreign('user_loan_id')->references('id')->on('user_loan')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('installments');
    }
};
