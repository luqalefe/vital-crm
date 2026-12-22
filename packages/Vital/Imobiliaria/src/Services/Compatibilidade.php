<?php

namespace Vital\Imobiliaria\Services;

use Illuminate\Support\Collection;
use Vital\Imobiliaria\Models\Imovel;
use Vital\Imobiliaria\Models\Interesse;

/** Encontra imóveis disponíveis para o que o cliente procura e dá uma nota de 0 a 100. */
class Compatibilidade
{
    private const FOLGA = 1.10;

    public function buscar(Interesse $i, int $limite = 12): Collection
    {
        $teto = $i->valor_max ? (float) $i->valor_max : null;

        return Imovel::query()
            ->where('situacao', 'disponivel')->where('finalidade', $i->finalidade)
            ->when($i->tipos, fn ($q, $v) => $q->whereIn('tipo', $v))
            ->when($i->cidades, fn ($q, $v) => $q->whereIn('cidade', $v))
            ->when($i->quartos_min, fn ($q, $v) => $q->where('quartos', '>=', $v))
            ->when($teto, fn ($q) => $q->where(fn ($q) => $q->whereNull('valor')->orWhere('valor', '<=', round($teto * self::FOLGA, 2))))
            ->get()
            ->each(fn (Imovel $m) => $m->nota = $this->nota($m, $i, $teto))
            ->sort(fn ($a, $b) => [$b->nota, $a->valor ?? PHP_INT_MAX, $a->id] <=> [$a->nota, $b->valor ?? PHP_INT_MAX, $b->id])
            ->take($limite)->values();
    }

    private function nota(Imovel $m, Interesse $i, ?float $teto): int
    {
        $bairro = ! $i->bairros || in_array(mb_strtolower((string) $m->bairro), array_map('mb_strtolower', $i->bairros), true);
        $valor = $teto === null || ($m->valor !== null && (float) $m->valor <= $teto);

        return 50 + ($bairro ? 30 : 0) + ($valor ? 20 : 0);
    }
}
