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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('fname')->nullable();
            $table->string('lname')->nullable();
            $table->integer('national_id')->unique()->nullable();
            $table->string('phone');
            $table->string('dad_name')->nullable();
            $table->time('brith_date')->nullable();
            $table->unsignedBigInteger('address')->nullable();
            $table->unsignedBigInteger('national_doc1_id')->nullable()->unique();
            $table->unsignedBigInteger('national_doc2_id')->nullable()->unique();
            $table->unsignedBigInteger('sana_doc_id')->nullable();
            $table->integer('auth_level')->default(0);
            $table->integer('api_sync')->default(0);
            $table->rememberToken();
            $table->timestamps();

            $table->foreign('address')->references('id')->on('users_address');
            $table->foreign('national_doc1_id')->references('id')->on('users_doc');
            $table->foreign('national_doc2_id')->references('id')->on('users_doc');
            $table->foreign('sana_doc_id')->references('id')->on('users_doc');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('phone')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
