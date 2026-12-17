<?php

namespace App\Http\Controllers;

use App\Models\Historico;
use App\Models\Lema;
use App\Support\Texto;
use Illuminate\Http\Request;

class HistoricoController extends Controller
{
    public function index(Request $r)
    {
        $txt = fn ($k) => mb_substr(trim((string) $r->query($k)), 0, 150);
        $admin = $r->user()->can('admin');
        $de = Texto::lerData($txt('de'), true);
        $ate = Texto::lerData($txt('ate'));
        $hs = Historico::with('lema')->when(! $admin, fn ($q) => $q->where('tipo', '<>', 'usuario'))
            ->when(isset(Historico::ACOES[$txt('acao')]), fn ($q) => $q->where('acao', $txt('acao')))
            ->when(isset(Historico::TIPOS[$txt('tipo')]), fn ($q) => $q->where('tipo', $txt('tipo')))
            ->when($txt('autor') !== '', fn ($q) => $q->where('autor', $txt('autor')))
            ->when($txt('q') !== '', fn ($q) => $q->where('titulo', 'like', '%'.addcslashes($txt('q'), '%_\\').'%'))
            ->when($r->query('lema'), fn ($q) => $q->where('lema_id', (int) $r->query('lema')))
            ->when($de, fn ($q) => $q->where('created_at', '>=', $de))
            ->when($ate, fn ($q) => $q->where('created_at', '<=', $ate.' 23:59:59'))
            ->orderByDesc('id')->paginate(50)->withQueryString();

        return view('historico.index', ['hs' => $hs, 'admin' => $admin, 'lema' => $r->query('lema') ? Lema::find((int) $r->query('lema')) : null,
            'autores' => Historico::when(! $admin, fn ($q) => $q->where('tipo', '<>', 'usuario'))->distinct()->orderBy('autor')->pluck('autor')]);
    }

    public function show(Request $r, Historico $historico)
    {
        abort_if($historico->tipo === 'usuario' && ! $r->user()->can('admin'), 403);

        return view('historico.show', ['h' => $historico]);
    }
}
