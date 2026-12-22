<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_mensagens', function (Blueprint $t) {
            $t->increments('id');
            $t->string('externo_id', 120)->nullable()->unique();
            $t->unsignedInteger('person_id');
            $t->unsignedInteger('lead_id')->nullable();
            $t->unsignedInteger('user_id')->nullable();
            $t->unsignedInteger('imovel_id')->nullable();
            $t->string('telefone', 20);
            $t->string('direcao', 8);
            $t->string('tipo', 12)->default('texto');
            $t->text('texto')->nullable();
            $t->string('situacao', 10);
            $t->dateTime('enviada_em');
            $t->timestamps();
            $t->foreign('person_id')->references('id')->on('persons')->cascadeOnDelete();
            $t->foreign('lead_id')->references('id')->on('leads')->nullOnDelete();
            $t->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $t->foreign('imovel_id')->references('id')->on('imoveis')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_mensagens');
    }
};
