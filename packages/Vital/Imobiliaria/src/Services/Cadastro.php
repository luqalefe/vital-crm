<?php

namespace Vital\Imobiliaria\Services;

use Illuminate\Support\Facades\Event;
use Vital\Imobiliaria\Models\Imovel;
use Vital\Imobiliaria\Models\Interesse;
use Webkul\Contact\Models\Person;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Pipeline;
use Webkul\Lead\Models\Source;
use Webkul\Lead\Models\Type;
use Webkul\Lead\Repositories\LeadRepository;

/** Encontra ou cria a pessoa e o atendimento de quem chega de fora (site, WhatsApp). */
class Cadastro
{
    public function __construct(private PersonRepository $pessoas, private LeadRepository $leads) {}

    /** As telas do Krayin passam pelo Vue: chaves duplas vindas de fora executariam no painel. */
    public static function limpar(?string $texto): ?string
    {
        return $texto === null ? null : preg_replace('/([{}])(?=\1)/', '$1 ', $texto);
    }

    /**
     * Só números, sem o 55 do Brasil e com o nono dígito dos celulares,
     * que o WhatsApp omite em boa parte dos DDDs.
     */
    public static function telefone(?string $t): string
    {
        $n = preg_replace('/\D/', '', (string) $t);
        $n = in_array(strlen($n), [12, 13]) && str_starts_with($n, '55') ? substr($n, 2) : $n;

        return strlen($n) === 10 && $n[2] >= '6' ? substr($n, 0, 2).'9'.substr($n, 2) : $n;
    }

    public function achar(string $telefone): ?Person
    {
        $fone = self::telefone($telefone);

        return Person::whereRaw("REGEXP_REPLACE(contact_numbers, '[^0-9]', '') LIKE ?", ['%'.substr($fone, -8).'%'])->orderBy('id')->get()
            ->first(fn ($p) => collect($p->contact_numbers)->contains(fn ($n) => self::telefone($n['value'] ?? '') === $fone));
    }

    public function pessoa(string $nome, string $telefone, ?string $email = null, ?int $userId = null): Person
    {
        return $this->achar($telefone) ?? $this->pessoas->create([
            'entity_type' => 'persons', 'name' => self::limpar($nome), 'user_id' => $userId,
            'emails' => $email ? [['value' => $email, 'label' => 'work']] : [],
            'contact_numbers' => [['value' => self::telefone($telefone), 'label' => 'work']],
        ]);
    }

    public function pessoaSemTelefone(string $nome, ?int $userId): Person
    {
        return $this->pessoas->create(['entity_type' => 'persons', 'name' => self::limpar($nome), 'user_id' => $userId, 'emails' => [], 'contact_numbers' => []]);
    }

    public function abrirLead(Person $pessoa, string $nome, string $mensagem, ?Imovel $imovel, ?string $finalidade, string $origem): Lead
    {
        $finalidade = $imovel->finalidade ?? $finalidade ?? 'venda';
        $funil = Pipeline::where('name', $finalidade === 'aluguel' ? 'Locação' : 'Venda')->first() ?? Pipeline::where('is_default', 1)->firstOrFail();

        Event::dispatch('lead.create.before');
        $lead = $this->leads->create([
            'entity_type' => 'leads', 'status' => 1, 'person_id' => $pessoa->id, 'user_id' => $imovel?->user_id,
            'title' => mb_strimwidth(self::limpar($nome.($imovel ? " - imóvel {$imovel->codigo}" : " - contato pelo {$origem}")), 0, 250, '…'),
            'description' => self::limpar($mensagem), 'lead_value' => $imovel->valor ?? 0,
            'lead_source_id' => (Source::where('name', $origem)->first() ?? Source::firstOrFail())->id,
            'lead_type_id' => (Type::where('name', $finalidade === 'aluguel' ? 'Locação' : 'Compra')->first() ?? Type::firstOrFail())->id,
            'lead_pipeline_id' => $funil->id, 'lead_pipeline_stage_id' => $funil->stages()->orderBy('sort_order')->firstOrFail()->id,
        ]);
        Interesse::create([
            'lead_id' => $lead->id, 'imovel_id' => $imovel?->id, 'finalidade' => $finalidade,
            'tipos' => $imovel ? [$imovel->tipo] : null, 'cidades' => $imovel ? [$imovel->cidade] : null,
            'bairros' => $imovel?->bairro ? [$imovel->bairro] : null, 'quartos_min' => $imovel?->quartos ?: null, 'valor_max' => $imovel?->valor,
        ]);
        Event::dispatch('lead.create.after', $lead);

        return $lead;
    }
}
