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
        Schema::create('loan_request', function (Blueprint $table) {
            $table->id();                                                                                                                                                                                                                                                     // auto-incrementing ID
            $table->foreignId('user_id')->constrained()->onDelete('cascade');                                                                                    // FK to users table
            $table->foreignId('loan_id')->constrained()->onDelete('cascade');                                                                                    // FK to loans table
            $table->integer('request_amount');                                                                                                                                                                             // Request amount
            $table->integer('confirmed_amount')->nullable();                                                                                                                                            // Confirmed amount
            $table->integer('payback_time');                                                                                                                                                                                    // Payback time
            $table->boolean('validation_cost_pay')->default(false)->nullable();                                                                                   // Validation cost pay
            $table->integer('check_series')->nullable();                                                                                                                                                          // Check series
            $table->foreignId('request_doc_id')->nullable()->constrained()->onDelete('cascade');                                      // FK to documents table
            $table->foreignId('user_validation_id')->nullable()->constrained('users')->onDelete('cascade'); // FK to users table for validation
            $table->integer('doc_send_type')->nullable();                                                                                                                                                     // Document send type
            $table->integer('current_step' )->default(1);                                                                                                                                                                                      // Current step in the process
            $table->boolean('confirmation_status')->default(0);                                                                                                                                       // Confirmation status
            $table->timestamps();                                                                                                                                                                                                                               // created_at and updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_request');
    }
};
