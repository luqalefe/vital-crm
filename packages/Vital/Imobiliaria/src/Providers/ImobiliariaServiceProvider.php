<?php

namespace Vital\Imobiliaria\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Vital\Imobiliaria\Console\Importar;
use Vital\Imobiliaria\Console\Instalar;
use Vital\Imobiliaria\Console\Marca;
use Vital\Imobiliaria\Http\PainelDoLead;
use Vital\Imobiliaria\Services\Negociacao;
use Vital\Imobiliaria\Whatsapp\Canal;
use Vital\Imobiliaria\Whatsapp\Evolution;
use Webkul\Lead\Models\Lead;

class ImobiliariaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/menu.php', 'menu.admin');
        $this->mergeConfigFrom(__DIR__.'/../Config/acl.php', 'acl');
        $this->mergeConfigFrom(__DIR__.'/../Config/imobiliaria.php', 'imobiliaria');

        $this->app->bind(Canal::class, fn ($app) => match ($canal = config('imobiliaria.whatsapp.canal')) {
            'evolution' => $app->make(Evolution::class),
            default => throw new InvalidArgumentException("Canal de WhatsApp desconhecido: $canal"),
        });

        // Origens liberadas continuam vindo de CORS_ALLOWED_ORIGINS.
        config(['cors.paths' => array_values(array_unique([...config('cors.paths', []), 'api/imobiliaria/*']))]);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../Routes/admin.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'imobiliaria');
        $this->commands([Instalar::class, Importar::class, Marca::class]);

        // Vem antes das telas do Krayin, qualquer que seja a ordem dos pacotes.
        $this->app->booted(fn () => View::prependNamespace('admin', __DIR__.'/../Resources/admin'));
        Event::listen('admin.layout.head.after', fn ($evento) => $evento->addTemplate('imobiliaria::marca.estilo'));
        Event::listen('admin.layout.head', fn ($evento) => $evento->addTemplate('imobiliaria::marca.entrada'));
        Event::listen('admin.layout.body.before', fn ($evento) => $evento->addTemplate('imobiliaria::marca.tema'));

        View::composer('imobiliaria::leads.painel', PainelDoLead::class);
        Event::listen('admin.leads.view.activities.before', fn ($evento) => $evento->addTemplate('imobiliaria::leads.painel'));

        Event::listen('lead.update.after', function ($lead) {
            if (! $lead instanceof Lead) {
                return;
            }
            match ($lead->stage()->value('code')) {
                'won' => app(Negociacao::class)->leadGanho($lead),
                'lost' => app(Negociacao::class)->leadEncerrado($lead),
                default => null,
            };
        });
        Event::listen('lead.delete.before', function ($id) {
            if ($lead = Lead::find($id)) {
                app(Negociacao::class)->leadEncerrado($lead);
            }
        });
    }
}
