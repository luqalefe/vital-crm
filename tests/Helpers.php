<?php

use Illuminate\Support\Str;
use Vital\Imobiliaria\Models\Imovel;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Pipeline;
use Webkul\Lead\Models\Source;
use Webkul\Lead\Models\Type;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

function novoImovel(array $dados = []): Imovel
{
    return Imovel::create(array_merge([
        'codigo' => 'T'.Str::random(8), 'finalidade' => 'venda', 'tipo' => 'Casa', 'titulo' => 'Casa de teste',
        'situacao' => 'disponivel', 'valor' => 400000, 'cidade' => 'Cachoeiro de Itapemirim', 'bairro' => 'Vila Rica',
        'quartos' => 3, 'publicado' => true,
    ], $dados));
}

/** Corretor com papel próprio. Permissões nulas significam acesso total. */
function novoCorretor(?array $permissoes = null, string $visao = 'global'): User
{
    $papel = Role::create([
        'name' => 'Papel '.Str::random(6), 'description' => 'teste',
        'permission_type' => $permissoes === null ? 'all' : 'custom', 'permissions' => $permissoes,
    ]);

    return User::create([
        'name' => 'Corretor '.Str::random(4), 'email' => Str::random(8).'@teste.local', 'password' => bcrypt('x'),
        'status' => 1, 'view_permission' => $visao, 'role_id' => $papel->id,
    ]);
}

function novaPessoa(array $dados = []): Person
{
    return Person::create(array_merge([
        'name' => 'Cliente Teste', 'emails' => [['value' => Str::lower(Str::random(8)).'@teste.local', 'label' => 'work']],
        'contact_numbers' => [['value' => '289'.random_int(10000000, 99999999), 'label' => 'work']],
    ], $dados));
}

function funil(string $nome): Pipeline
{
    test()->artisan('imobiliaria:instalar')->assertSuccessful();

    return Pipeline::where('name', $nome)->firstOrFail();
}

function novoLead(array $dados = [], string $funil = 'Venda'): Lead
{
    $f = funil($funil);

    return Lead::create(array_merge([
        'title' => 'Atendimento', 'lead_value' => 0, 'status' => 1, 'person_id' => novaPessoa()->id,
        'lead_source_id' => Source::first()->id, 'lead_type_id' => Type::first()->id, 'user_id' => getDefaultAdmin()->id,
        'lead_pipeline_id' => $f->id, 'lead_pipeline_stage_id' => $f->stages()->where('code', 'new')->first()->id,
    ], $dados));
}

function etapa(Lead $lead): string
{
    return $lead->refresh()->stage->code;
}
