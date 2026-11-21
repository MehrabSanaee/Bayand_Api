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
        Schema::create('bayand_factors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('vendor_id');
            $table->decimal('factor_amount', 15, 2);
            $table->string('factor_num');
            $table->decimal('loan_amount', 15, 2)->nullable();
            $table->text('about')->nullable();
            $table->unsignedBigInteger('file_id')->nullable();
            $table->tinyInteger('settlement_status')->default(0);
            $table->tinyInteger('pay_status')->default(0);
            $table->timestamp('pay_date')->nullable();
            $table->timestamps();
            
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bayand_factors');
    }
}; 