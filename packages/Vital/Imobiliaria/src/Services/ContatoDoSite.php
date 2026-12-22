<?php

namespace Vital\Imobiliaria\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Vital\Imobiliaria\Models\Imovel;
use Vital\Imobiliaria\Models\Interesse;
use Webkul\Activity\Models\Activity;
use Webkul\Contact\Models\Person;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Pipeline;
use Webkul\Lead\Models\Source;
use Webkul\Lead\Models\Type;
use Webkul\Lead\Repositories\LeadRepository;

/** Transforma um contato do site em pessoa e lead, sem duplicar. */
class ContatoDoSite
{
    public function __construct(private PersonRepository $pessoas, private LeadRepository $leads) {}

    public function receber(array $d): Lead
    {
        // As telas do Krayin passam pelo Vue: chaves duplas vindas de fora executariam no painel.
        $d = array_map(fn ($v) => is_string($v) ? preg_replace('/([{}])(?=\1)/', '$1 ', $v) : $v, $d);
        $imovel = empty($d['codigo']) ? null : Imovel::where('codigo', $d['codigo'])->where('publicado', true)->first();
        $mensagem = trim((string) ($d['mensagem'] ?? '')) ?: 'Contato pelo site, sem mensagem.';

        return DB::transaction(function () use ($d, $imovel, $mensagem) {
            $pessoa = $this->pessoa($d, $imovel);

            if ($lead = $this->leadAberto($pessoa, $imovel)) {
                $nota = Activity::create(['type' => 'note', 'title' => 'Novo contato pelo site', 'comment' => $mensagem, 'is_done' => 1, 'user_id' => $lead->user_id]);
                $nota->leads()->attach($lead->id);

                return $lead;
            }

            $finalidade = $imovel->finalidade ?? $d['finalidade'] ?? 'venda';
            $funil = Pipeline::where('name', $finalidade === 'aluguel' ? 'Locação' : 'Venda')->first() ?? Pipeline::where('is_default', 1)->firstOrFail();

            Event::dispatch('lead.create.before');
            $lead = $this->leads->create([
                'entity_type' => 'leads', 'status' => 1, 'person_id' => $pessoa->id, 'user_id' => $imovel?->user_id,
                'title' => mb_strimwidth($d['nome'].($imovel ? " - imóvel {$imovel->codigo}" : ' - contato pelo site'), 0, 250, '…'),
                'description' => $mensagem, 'lead_value' => $imovel->valor ?? 0,
                'lead_source_id' => (Source::where('name', 'Site')->first() ?? Source::firstOrFail())->id,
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
        });
    }

    /** Só números, sem o 55 do Brasil. */
    public static function telefone(?string $t): string
    {
        $n = preg_replace('/\D/', '', (string) $t);

        return strlen($n) >= 12 && str_starts_with($n, '55') ? substr($n, 2) : $n;
    }

    private function pessoa(array $d, ?Imovel $imovel): Person
    {
        $fone = self::telefone($d['telefone']);
        $achada = Person::whereRaw("REGEXP_REPLACE(contact_numbers, '[^0-9]', '') LIKE ?", ["%$fone%"])->get()
            ->first(fn ($p) => collect($p->contact_numbers)->contains(fn ($n) => self::telefone($n['value'] ?? '') === $fone));

        if ($achada) {
            return $achada;
        }

        return $this->pessoas->create([
            'entity_type' => 'persons', 'name' => $d['nome'], 'user_id' => $imovel?->user_id,
            'emails' => empty($d['email']) ? [] : [['value' => $d['email'], 'label' => 'work']],
            'contact_numbers' => [['value' => $fone, 'label' => 'work']],
        ]);
    }

    private function leadAberto(Person $pessoa, ?Imovel $imovel): ?Lead
    {
        return Lead::where('person_id', $pessoa->id)
            ->whereHas('stage', fn ($q) => $q->whereNotIn('code', ['won', 'lost']))
            ->whereIn('id', Interesse::where('imovel_id', $imovel?->id)->select('lead_id'))
            ->latest('id')->first();
    }
}
