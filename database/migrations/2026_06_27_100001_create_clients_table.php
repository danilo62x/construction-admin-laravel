<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique()->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('company', 120)->nullable();
            $table->string('document', 20)->nullable()->comment('CPF ou CNPJ');
            $table->string('city', 120)->nullable();
            $table->string('state', 2)->nullable();
            $table->text('address')->nullable();
            $table->string('avatar')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
