<?php

namespace Vital\Imobiliaria\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;
use Vital\Imobiliaria\Models\Corretor;
use Vital\Imobiliaria\Models\Imovel;
use Vital\Imobiliaria\Models\Mensagem;
use Vital\Imobiliaria\Services\Cadastro;
use Vital\Imobiliaria\Whatsapp\Canal;
use Vital\Imobiliaria\Whatsapp\Conversa;
use Vital\Imobiliaria\Whatsapp\FalhaNoEnvio;
use Webkul\User\Models\User;

class WhatsappController extends Controller
{
    /** Aviso da Evolution. Erro nosso devolve 500 de propósito: ela tenta de novo. */
    public function aviso(Request $request, Conversa $conversa)
    {
        $segredo = (string) config('imobiliaria.whatsapp.segredo');
        abort_unless($segredo !== '' && hash_equals($segredo, (string) $request->header('X-Vital-Segredo')), 403);

        $dados = $request->input('data');
        if ($request->input('instance') === config('imobiliaria.whatsapp.instancia') && is_array($dados)) {
            match ($request->input('event')) {
                'messages.upsert' => $conversa->registrar($dados),
                'messages.update' => $conversa->atualizar($dados),
                default => null,
            };
        }

        return response()->json(['ok' => true]);
    }

    public function index()
    {
        $ids = bouncer()->getAuthorizedUserIds();
        $conversas = Mensagem::with(['person', 'lead'])->whereIn('id', Mensagem::selectRaw('MAX(id)')->groupBy('person_id'))
            ->when($ids !== null, fn ($q) => $q->whereHas('lead', fn ($q) => $q->whereIn('user_id', $ids)))
            ->orderByRaw("direcao = 'entrada' DESC")->latest('enviada_em')->paginate(30);

        return view('imobiliaria::whatsapp.index', compact('conversas'));
    }

    public function conversa(int $leadId)
    {
        return view('imobiliaria::whatsapp.conversa', ['mensagens' => self::mensagens($this->lead($leadId)->person_id)]);
    }

    public static function mensagens(?int $pessoaId)
    {
        return Mensagem::with('autor')->where('person_id', $pessoaId)->latest('enviada_em')->latest('id')->limit(100)->get()->reverse();
    }

    public function enviar(Request $request, Conversa $conversa, int $leadId)
    {
        $lead = $this->lead($leadId);
        $d = $request->validate(['texto' => 'required|string|max:4000']);

        return $this->tentar(fn () => $conversa->responder($lead, $d['texto'], auth()->guard('user')->id()), 'Mensagem enviada.');
    }

    public function imovel(Request $request, Conversa $conversa, int $leadId)
    {
        $lead = $this->lead($leadId);
        $imovel = Imovel::findOrFail($request->validate(['imovel_id' => 'required|integer|exists:imoveis,id'])['imovel_id']);
        if (! $imovel->disponivel()) {
            throw ValidationException::withMessages(['imovel_id' => 'Este imóvel não está mais disponível.']);
        }

        return $this->tentar(fn () => $conversa->enviarImovel($lead, $imovel, auth()->guard('user')->id()), 'Imóvel enviado.');
    }

    public function conexao()
    {
        return view('imobiliaria::whatsapp.conexao', [
            'corretores' => Corretor::with('user')->get(), 'usuarios' => User::where('status', 1)->whereNotIn('id', Corretor::select('user_id'))->orderBy('name')->get(['id', 'name']),
            'iaLigada' => filled(config('imobiliaria.deepseek.chave')),
        ]);
    }

    public function autorizar(Request $request)
    {
        $request->merge(['telefone' => Cadastro::telefone(is_string($request->telefone) ? $request->telefone : '')]);
        Corretor::create($request->validate([
            'user_id' => 'required|integer|exists:users,id|unique:whatsapp_corretores,user_id', 'telefone' => 'required|digits_between:10,15|unique:whatsapp_corretores,telefone',
        ], ['telefone.unique' => 'Este número já está autorizado.', 'telefone.digits_between' => 'Informe o número com DDD.']));

        return $this->voltar('Número autorizado.');
    }

    public function desautorizar(int $id)
    {
        Corretor::findOrFail($id)->delete();

        return $this->voltar('Número removido.');
    }

    public function estado(Canal $canal)
    {
        $estado = $canal->estado();

        return response()->json(['estado' => $estado, 'qr' => $estado === 'connecting' ? $canal->qr() : null]);
    }

    public function conectar(Canal $canal)
    {
        return $this->mexer(fn () => $canal->conectar(), 'Leia o QR code com o celular.');
    }

    public function desconectar(Canal $canal)
    {
        return $this->mexer(fn () => $canal->desconectar(), 'WhatsApp desconectado.');
    }

    private function tentar(callable $envio, string $ok)
    {
        try {
            $envio();
        } catch (FalhaNoEnvio $e) {
            throw ValidationException::withMessages(['whatsapp' => $e->getMessage()]);
        }

        return $this->voltar($ok);
    }

    private function mexer(callable $acao, string $ok)
    {
        try {
            $acao();
        } catch (Throwable $e) {
            Log::error('WhatsApp: '.class_basename($e).' '.$e->getCode());
            throw ValidationException::withMessages(['whatsapp' => 'O servidor do WhatsApp não respondeu como esperado. Tente de novo.']);
        }

        return $this->voltar($ok);
    }
}
