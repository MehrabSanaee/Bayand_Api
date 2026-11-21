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
        Schema::create('deleted_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('loan_id')->constrained()->onDelete('cascade');
            $table->bigInteger('request_amount');
            $table->bigInteger('confirmed_amount')->nullable();
            $table->date('payback_time')->nullable();
            $table->boolean('validation_cost_pay')->nullable();
            $table->string('check_series')->nullable();
            $table->foreignId('user_validation_id')->nullable()->constrained()->onDelete('set null');
            $table->string('doc_send_type')->nullable();
            $table->string('current_step')->nullable();
            $table->string('confirmation_status')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deleted_requests');
    }
};
