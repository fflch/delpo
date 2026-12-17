<?php

namespace App\Providers;

use App\Models\Pagina;
use App\Services\Auditoria;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('admin', fn ($user) => $user->nivel() >= 5);
        Gate::define('nivel', fn ($user, $n) => $user->nivel() >= (int) $n);

        Auditoria::observar();

        // o menu Sobre vem das páginas cadastradas
        View::composer(['layouts.app', 'pagina'], fn ($v) => $v->with('menuPaginas', once(fn () => Pagina::menu())));

        Paginator::defaultView('partes.paginacao');

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
