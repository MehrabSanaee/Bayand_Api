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
        Schema::create('user_loan', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('loan_id');
            $table->unsignedInteger('loan_request_id');
            $table->integer('status');
            $table->integer('paid_installments')->default(0);
            $table->timestamp('received_date')->nullable();
            $table->integer('received_amount');
            $table->timestamp('finish_date');
            $table->integer('credit_use_amount')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_loan');
    }
};
