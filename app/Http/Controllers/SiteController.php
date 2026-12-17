<?php

namespace App\Http\Controllers;

use App\Models\Lema;
use App\Models\Pagina;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SiteController extends Controller
{
    public function inicio()
    {
        $n = Cache::remember('inicio.n', 600, fn () => [
            'lemas' => DB::table('lemas')->count(), 'etimologias' => DB::table('acepcoes')->whereNotNull('etimologia')->count(),
            'atestacoes' => DB::table('atestacoes')->count(), 'datados' => DB::table('lemas')->whereNotNull('data_min')->count(),
            'obras' => DB::table('obras')->count(), 'palavras' => (int) DB::table('obras')->sum('n_palavras'),
        ]);
        // palavra do dia: muda à meia-noite, sempre com etimologia e data
        $dia = Cache::remember('inicio.dia.'.today()->toDateString(), 86400, function () {
            $q = Lema::whereNotNull('data_min')->where('n_atestacoes', '>', 1)->whereRaw('CHAR_LENGTH(lema) > 4')->whereHas('acepcoes', fn ($a) => $a->whereNotNull('etimo'));
            if (DB::getDriverName() === 'sqlite') {
                return null;
            }
            $t = $q->count();

            return $t ? $q->orderBy('id')->skip(crc32(today()->toDateString()) % $t)->value('id') : null;
        });

        return view('inicio', ['n' => $n, 'dia' => $dia ? Lema::with('acepcoes')->find($dia) : null]);
    }

    public function ajuda()
    {
        return view('ajuda');
    }

    public function glossario()
    {
        return view('glossario');
    }

    public function pagina(Request $r, ?string $slug = null)
    {
        $slug ??= Pagina::menu()->flatten()->first()?->slug;
        $p = Pagina::where('slug', $slug)->firstOrFail();
        abort_unless($p->publicada || $r->user()?->can('nivel', 4), 404);

        return view('pagina', ['p' => $p, 'en' => $r->query('lang') === 'en' && $p->conteudo_en]);
    }
}
