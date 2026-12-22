<?php

namespace Vital\Imobiliaria\Captacao;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Vital\Imobiliaria\Models\Captacao;
use Vital\Imobiliaria\Models\Corretor;
use Vital\Imobiliaria\Models\Imovel;
use Vital\Imobiliaria\Services\Cadastro;
use Vital\Imobiliaria\Whatsapp\Canal;
use Vital\Imobiliaria\Whatsapp\FalhaNoEnvio;

/** Conversa com o corretor que dita um imóvel pelo WhatsApp. */
class Assistente
{
    private const OBRIGATORIOS = ['finalidade' => 'se é venda ou aluguel', 'tipo' => 'o tipo do imóvel', 'cidade' => 'a cidade'];

    private const AJUDA = 'Mande um áudio de até 2 minutos com os dados do imóvel: venda ou aluguel, tipo, bairro, cidade, quartos, vagas, área e valor.';

    public function __construct(private Canal $canal, private DeepSeek $ia, private Extrator $extrator, private Cadastro $cadastro) {}

    public function atender(Corretor $corretor, string $numero, string $mensagemId, string $tipo, ?string $texto, int $segundos): void
    {
        if (! $corretor->pode('imoveis.create')) {
            $this->responder($numero, 'Seu usuário não tem permissão para cadastrar imóveis. Fale com o administrador do CRM.');

            return;
        }
        if (! in_array($tipo, ['audio', 'texto'])) {
            $this->responder($numero, 'Por aqui eu só entendo áudio e texto. Adicione foto e documento pelo CRM.');

            return;
        }
        if (! $this->ia->ligado()) {
            $this->responder($numero, 'O cadastro por áudio ainda não foi ligado. Fale com o administrador do CRM.');

            return;
        }
        if ($tipo === 'audio') {
            if ($segundos > 120) {
                $this->responder($numero, 'Esse áudio passa de 2 minutos. Mande em partes menores, que eu junto tudo.');

                return;
            }
            // Se a etapa seguinte falhar, a nova tentativa não paga a transcrição outra vez.
            $texto = Cache::remember("captacao:fala:$mensagemId", 3600, fn () => $this->ia->transcrever($this->canal->baixarAudio($mensagemId)));
            if (! $texto) {
                $this->responder($numero, 'Não entendi esse áudio. Grave pelo próprio WhatsApp ou escreva os dados.');

                return;
            }
        }
        $this->entender($corretor, $numero, trim((string) $texto));
    }

    private function entender(Corretor $corretor, string $numero, string $fala): void
    {
        $aberta = Captacao::where('user_id', $corretor->user_id)->where('situacao', 'aberta')->where('updated_at', '>', now()->subDay())->latest('id')->first();
        $comando = trim(preg_replace('/[^a-z ]/', '', Str::lower(Str::ascii($fala))));

        if (in_array($comando, ['sim', 'ok', 'confirmo', 'confirmar', 'confirmado', 'pode cadastrar', 'cadastrar', 'cadastra', 'sim pode cadastrar'])) {
            $this->responder($numero, $aberta ? $this->confirmar($corretor, $aberta) : 'Não há cadastro esperando confirmação. '.self::AJUDA);

            return;
        }
        if (in_array($comando, ['cancelar', 'cancela', 'cancele', 'descartar'])) {
            $aberta?->update(['situacao' => 'cancelada']);
            $this->responder($numero, $aberta ? 'Cadastro descartado.' : 'Não há cadastro aberto.');

            return;
        }

        $novos = $this->extrator->extrair($fala, $aberta->dados ?? []);
        if (! $corretor->pode('imoveis.proprietario')) {
            $novos = array_diff_key($novos, array_flip(['endereco', 'cep', 'proprietario_nome', 'proprietario_telefone']));
        }
        if (! $novos) {
            $this->responder($numero, $aberta ? 'Não achei nada para mudar. Diga o que corrigir, responda *sim* para cadastrar ou *cancelar*.' : self::AJUDA);

            return;
        }

        if ($aberta) {
            $aberta->update(['dados' => array_merge($aberta->dados, $novos), 'falas' => mb_substr($aberta->falas."\n".$fala, 0, 15000)]);
        } else {
            Captacao::where('user_id', $corretor->user_id)->where('situacao', 'aberta')->update(['situacao' => 'cancelada']);
            $aberta = Captacao::create(['user_id' => $corretor->user_id, 'situacao' => 'aberta', 'dados' => $novos, 'falas' => mb_substr($fala, 0, 15000)]);
        }
        $this->responder($numero, $this->resumo($aberta->dados));
    }

    private function confirmar(Corretor $corretor, Captacao $captacao): string
    {
        if ($this->faltando($captacao->dados)) {
            return $this->resumo($captacao->dados);
        }

        $imovel = DB::transaction(function () use ($corretor, $captacao) {
            $c = Captacao::whereKey($captacao->id)->lockForUpdate()->firstOrFail();
            if ($c->situacao !== 'aberta') {
                return $c->imovel;
            }
            $d = $c->dados;
            $dono = null;
            if (strlen(Cadastro::telefone($d['proprietario_telefone'] ?? '')) >= 10) {
                $dono = $this->cadastro->pessoa($d['proprietario_nome'] ?? 'Proprietário', $d['proprietario_telefone'], null, $corretor->user_id);
            } elseif (! empty($d['proprietario_nome'])) {
                $dono = $this->cadastro->pessoaSemTelefone($d['proprietario_nome'], $corretor->user_id);
            }
            $imovel = Imovel::create(array_merge(['titulo' => $this->titulo($d)], array_diff_key($d, array_flip(['proprietario_nome', 'proprietario_telefone'])), [
                // Prefixo próprio: não colide com os códigos que vêm do catálogo do site.
                'codigo' => "ZAP-{$c->id}", 'situacao' => 'disponivel', 'publicado' => false, 'user_id' => $corretor->user_id, 'proprietario_id' => $dono?->id,
            ]));
            $c->update(['situacao' => 'confirmada', 'imovel_id' => $imovel->id]);

            return $imovel;
        });

        return "Cadastrado com o código *{$imovel->codigo}*. Ainda está fora do site: confira, ponha as fotos e publique pelo CRM.\n".route('admin.imobiliaria.imoveis.edit', $imovel->id);
    }

    private function faltando(array $d): array
    {
        return array_values(array_diff_key(self::OBRIGATORIOS, $d));
    }

    private function titulo(array $d): string
    {
        $n = (int) ($d['quartos'] ?? 0);

        return mb_substr($d['tipo'].($n ? " com $n ".($n > 1 ? 'quartos' : 'quarto') : '').' em '.($d['bairro'] ?? $d['cidade']), 0, 255);
    }

    private function resumo(array $d): string
    {
        $dinheiro = fn ($v) => core()->formatBasePrice($v);
        $linhas = ['*Confira o imóvel*'];
        foreach ([
            'Finalidade' => Imovel::FINALIDADES[$d['finalidade'] ?? ''] ?? null, 'Tipo' => $d['tipo'] ?? null, 'Título' => $d['titulo'] ?? null,
            'Valor' => isset($d['valor']) ? $dinheiro($d['valor']) : null, 'Condomínio' => isset($d['condominio']) ? $dinheiro($d['condominio']) : null, 'IPTU' => isset($d['iptu']) ? $dinheiro($d['iptu']) : null,
            'Cidade' => $d['cidade'] ?? null, 'Bairro' => $d['bairro'] ?? null, 'Endereço' => $d['endereco'] ?? null, 'CEP' => $d['cep'] ?? null,
            'Quartos' => $d['quartos'] ?? null, 'Suítes' => $d['suites'] ?? null, 'Banheiros' => $d['banheiros'] ?? null, 'Vagas' => $d['vagas'] ?? null,
            'Área' => isset($d['area']) ? number_format((float) $d['area'], 2, ',', '.').' m²' : null, 'Comissão' => isset($d['comissao']) ? "{$d['comissao']}%" : null,
            'Proprietário' => $d['proprietario_nome'] ?? null, 'Telefone do proprietário' => $d['proprietario_telefone'] ?? null, 'Descrição' => $d['descricao'] ?? null,
        ] as $rotulo => $v) {
            if ($v !== null) {
                $linhas[] = "$rotulo: $v";
            }
        }
        if (isset($d['proprietario_nome']) && ! isset($d['proprietario_telefone'])) {
            $linhas[] = 'Telefone do proprietário: não entendi ou não foi dito. Se tiver, mande com DDD.';
        }
        if (! isset($d['valor'])) {
            $linhas[] = 'Valor: não informado, vai como "sob consulta"';
        }
        $linhas[] = '';
        $falta = $this->faltando($d);
        $linhas[] = $falta ? 'Falta dizer '.implode(', ', $falta).'.' : 'Responda *sim* para cadastrar. Para corrigir, mande outro áudio ou texto. Para descartar, *cancelar*.';

        return implode("\n", $linhas);
    }

    public function responder(string $numero, string $texto): void
    {
        try {
            if ($this->canal->estado() === 'open') {
                $this->canal->enviarTexto($numero, $texto);
            }
        } catch (FalhaNoEnvio $e) {
            Log::warning('Captação: resposta não enviada. '.$e->getMessage());
        }
    }
}
