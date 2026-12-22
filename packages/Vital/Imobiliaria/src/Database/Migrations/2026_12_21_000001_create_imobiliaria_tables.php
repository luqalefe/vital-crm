<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imoveis', function (Blueprint $t) {
            $t->increments('id');
            $t->string('codigo', 30)->unique();
            $t->string('finalidade', 10);
            $t->string('tipo', 40);
            $t->string('titulo');
            $t->text('descricao')->nullable();
            $t->string('situacao', 12)->default('disponivel');
            $t->decimal('valor', 12, 2)->nullable();
            $t->decimal('condominio', 10, 2)->nullable();
            $t->decimal('iptu', 10, 2)->nullable();
            $t->string('cidade', 80);
            $t->string('bairro', 80)->nullable();
            $t->string('endereco')->nullable();
            $t->string('cep', 9)->nullable();
            foreach (['quartos', 'suites', 'banheiros', 'vagas'] as $c) {
                $t->unsignedSmallInteger($c)->default(0);
            }
            $t->decimal('area', 12, 2)->nullable();
            $t->boolean('destaque')->default(false);
            $t->boolean('publicado')->default(true);
            $t->json('fotos')->nullable();
            $t->unsignedInteger('proprietario_id')->nullable();
            $t->unsignedInteger('user_id')->nullable();
            $t->date('exclusividade_ate')->nullable();
            $t->decimal('comissao', 5, 2)->nullable();
            $t->timestamps();
            $t->foreign('proprietario_id')->references('id')->on('persons')->nullOnDelete();
            $t->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $t->index(['situacao', 'finalidade', 'cidade']);
        });

        Schema::create('interesses', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('lead_id')->unique();
            $t->unsignedInteger('imovel_id')->nullable();
            $t->string('finalidade', 10);
            $t->json('tipos')->nullable();
            $t->json('cidades')->nullable();
            $t->json('bairros')->nullable();
            $t->unsignedSmallInteger('quartos_min')->nullable();
            $t->decimal('valor_max', 12, 2)->nullable();
            $t->timestamps();
            $t->foreign('lead_id')->references('id')->on('leads')->cascadeOnDelete();
            $t->foreign('imovel_id')->references('id')->on('imoveis')->nullOnDelete();
        });

        Schema::create('visitas', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('lead_id');
            $t->unsignedInteger('imovel_id');
            $t->unsignedInteger('user_id')->nullable();
            $t->unsignedInteger('activity_id')->nullable();
            $t->dateTime('inicio');
            $t->dateTime('fim');
            $t->string('situacao', 12)->default('agendada');
            $t->unsignedTinyInteger('nota')->nullable();
            $t->text('retorno')->nullable();
            $t->timestamps();
            $t->foreign('lead_id')->references('id')->on('leads')->cascadeOnDelete();
            $t->foreign('imovel_id')->references('id')->on('imoveis')->restrictOnDelete();
            $t->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $t->foreign('activity_id')->references('id')->on('activities')->nullOnDelete();
            $t->index(['user_id', 'situacao', 'inicio']);
        });

        Schema::create('propostas', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('lead_id');
            $t->unsignedInteger('imovel_id');
            $t->unsignedInteger('user_id')->nullable();
            $t->decimal('valor', 12, 2);
            $t->text('condicoes')->nullable();
            $t->string('situacao', 12)->default('enviada');
            $t->decimal('comissao_valor', 12, 2)->nullable();
            $t->dateTime('respondida_em')->nullable();
            $t->timestamps();
            $t->foreign('lead_id')->references('id')->on('leads')->cascadeOnDelete();
            $t->foreign('imovel_id')->references('id')->on('imoveis')->restrictOnDelete();
            $t->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $t->index(['imovel_id', 'situacao']);
        });
    }

    public function down(): void
    {
        foreach (['propostas', 'visitas', 'interesses', 'imoveis'] as $tabela) {
            Schema::dropIfExists($tabela);
        }
    }
};
