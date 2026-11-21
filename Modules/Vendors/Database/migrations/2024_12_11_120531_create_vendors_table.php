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
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->foreignId('category_id')->constrained()->onDelete('cascade');
            $table->text('information');
            $table->string('representative_name');
            $table->string('representative_degree');
            $table->integer('representative_phone');
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->integer('phone')->nullable();
            $table->string('website')->nullable();
            $table->text('logo')->nullable();
            $table->text('banner')->nullable();
            $table->integer('credit_limit')->nullable();
            $table->integer('off_percentage')->default(0);
            $table->integer('status')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendors');
    }
};
