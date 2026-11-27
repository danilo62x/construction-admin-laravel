<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('role', 80)->nullable()->comment('Função: pedreiro, eletricista, etc.');
            $table->string('phone', 30)->nullable();
            $table->string('email', 120)->unique()->nullable();
            $table->decimal('daily_rate', 10, 2)->default(0);
            $table->string('document', 20)->nullable()->comment('CPF');
            $table->string('avatar')->nullable();
            $table->string('status', 20)->default('ativo');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workers');
    }
};
