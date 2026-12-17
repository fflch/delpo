<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

/** Exige login e nível mínimo: ->middleware('nivel:3') */
class Nivel
{
    public function handle(Request $request, Closure $next, string $minimo)
    {
        if (! $u = $request->user()) {
            return redirect()->guest(route('login'));
        }
        abort_if($u->nivel() < (int) $minimo, 403, 'Esta área exige nível '.User::NIVEIS[(int) $minimo].'. O seu é '.$u->nomeNivel().'. Peça a liberação à coordenação do projeto.');

        return $next($request);
    }
}
