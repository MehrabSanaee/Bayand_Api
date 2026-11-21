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
        Schema::create('mellat_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('order_id')->unique();
            $table->string('ref_id')->nullable();
            $table->bigInteger('amount');
            $table->string('type');
            $table->boolean('status')->default(false);
            $table->text('description')->nullable();
            $table->string('sale_reference_id')->nullable();
            $table->string('res_code')->nullable();
            $table->string('status_code')->nullable();
            $table->text('additional_data')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('ref_id');
            $table->index('order_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mellat_payments');
    }
};
