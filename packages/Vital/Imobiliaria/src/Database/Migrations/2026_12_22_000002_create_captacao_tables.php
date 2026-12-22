<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_corretores', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->unique();
            $t->string('telefone', 20)->unique();
            $t->timestamps();
            $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('captacoes', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('user_id');
            $t->unsignedInteger('imovel_id')->nullable();
            $t->string('situacao', 12)->default('aberta');
            $t->json('dados');
            $t->text('falas')->nullable();
            $t->timestamps();
            $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $t->foreign('imovel_id')->references('id')->on('imoveis')->nullOnDelete();
            $t->index(['user_id', 'situacao']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('captacoes');
        Schema::dropIfExists('whatsapp_corretores');
    }
};
