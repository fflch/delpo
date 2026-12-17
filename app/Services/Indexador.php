<?php

namespace App\Services;

use App\Support\Corpus;
use App\Support\Etimologia;
use App\Support\Grafia;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Mantém as colunas e tabelas derivadas em dia. Usado pela importação e a cada gravação. */
class Indexador
{
    public function grafias(): int
    {
        $n = 0;
        foreach (['lemas' => 'lema', 'variantes' => 'forma'] as $tab => $col) {
            DB::table($tab)->select('id', $col)->orderBy('id')->chunkById(2000, function ($ls) use ($tab, $col, &$n) {
                DB::transaction(function () use ($ls, $tab, $col) {
                    foreach ($ls as $l) {
                        $v = ['busca' => Grafia::busca($l->$col), 'esqueleto' => Grafia::esqueleto($l->$col)];
                        DB::table($tab)->where('id', $l->id)->update($tab === 'lemas' ? $v + ['inicial' => Grafia::inicial($l->$col)] : $v);
                    }
                });
                $n += count($ls);
            });
        }

        return $n;
    }

    public function corpus(?int $obra = null): int
    {
        DB::table('tokens')->when($obra, fn ($q) => $q->where('obra_id', $obra))->delete();
        $n = 0;
        $lote = [];
        $grava = function () use (&$lote, &$n) {
            $n += count($lote);
            foreach (array_chunk($lote, 1000) as $x) {
                DB::table('tokens')->insert($x);
            }
            $lote = [];
        };
        DB::table('contextos')->when($obra, fn ($q) => $q->where('obra_id', $obra))->orderBy('id')->chunkById(500, function ($cs) use (&$lote, $grava) {
            foreach ($cs as $c) {
                foreach (Corpus::palavras($c->conteudo) as $i => $p) {
                    $lote[] = ['contexto_id' => $c->id, 'obra_id' => $c->obra_id, 'posicao' => $i, 'forma' => mb_substr(mb_strtolower($p), 0, 60)];
                }
            }
            DB::transaction($grava);
        });
        DB::update('UPDATE obras SET n_contextos=(SELECT COUNT(*) FROM contextos c WHERE c.obra_id=obras.id), n_palavras=(SELECT COUNT(*) FROM tokens t WHERE t.obra_id=obras.id)'
            .($obra ? ' WHERE id='.(int) $obra : ''));

        return $n;
    }

    public function etimologias(?Collection $ids = null): int
    {
        $n = 0;
        $idx = $ids ? null : $this->mapaLemas();
        if (! $ids) {
            DB::table('elementos')->delete();
        }
        DB::table('acepcoes')->select('id', 'lema_id', 'etimologia')->when($ids, fn ($q) => $q->whereIn('id', $ids))->orderBy('id')
            ->chunkById(2000, function ($as) use (&$n, $idx, $ids) {
                DB::transaction(function () use ($as, $idx, $ids, &$n) {
                    $el = [];
                    if ($ids) {
                        DB::table('elementos')->whereIn('acepcao_id', $as->pluck('id'))->delete();
                    }
                    foreach ($as as $a) {
                        $r = Etimologia::analisar($a->etimologia);
                        DB::table('acepcoes')->where('id', $a->id)->update(['processo' => $r['processo'], 'origem' => $r['origem'],
                            'etimo' => $r['etimo'] === null ? null : mb_substr($r['etimo'], 0, 190)]);
                        foreach ($r['elementos'] as $i => $e) {
                            $lema = null;
                            if ($e['tipo'] === 'base' && in_array($e['lingua'], [null, 'português'], true)) {
                                $lema = $idx ? ($idx[$e['elemento']] ?? $idx[mb_strtolower($e['elemento'])] ?? null)
                                    : DB::table('lemas')->where('lema', $e['elemento'])->orWhere('lema', mb_strtolower($e['elemento']))->value('id');
                                $lema = $lema == $a->lema_id ? null : $lema;
                            }
                            $el[] = ['acepcao_id' => $a->id, 'ordem' => $i, 'elemento' => $e['elemento'], 'tipo' => $e['tipo'], 'lingua' => $e['lingua'], 'lema_id' => $lema];
                        }
                        $n++;
                    }
                    foreach (array_chunk($el, 1000) as $x) {
                        DB::table('elementos')->insert($x);
                    }
                });
            });

        return $n;
    }

    private function mapaLemas(): array
    {
        return DB::table('lemas')->orderByDesc('provisorio')->pluck('id', 'lema')->all();
    }

    /** Datas (terminus a quo/ad quem) e contagens. Sem $lemas, recalcula tudo. */
    public function contagens(?array $lemas = null): int
    {
        $where = $lemas !== null ? ' WHERE id IN ('.(implode(',', array_map('intval', array_filter($lemas))) ?: '0').')' : '';
        $v = $lemas !== null ? str_replace(' id ', ' lema_id ', $where) : '';
        DB::update("UPDATE variantes SET data_min=(SELECT MIN(a.data) FROM atestacoes a WHERE a.variante_id=variantes.id)$v");
        DB::statement("UPDATE lemas SET
            n_acepcoes=(SELECT COUNT(*) FROM acepcoes a WHERE a.lema_id=lemas.id),
            n_atestacoes=(SELECT COUNT(*) FROM atestacoes a JOIN variantes v ON v.id=a.variante_id WHERE v.lema_id=lemas.id),
            data_min=(SELECT MIN(v.data_min) FROM variantes v WHERE v.lema_id=lemas.id),
            data_max=(SELECT MAX(a.data) FROM atestacoes a JOIN variantes v ON v.id=a.variante_id WHERE v.lema_id=lemas.id)$where");
        if ($lemas === null) {
            DB::update('UPDATE hemilemas SET n_atestacoes=(SELECT COUNT(*) FROM atestacoes a WHERE a.hemilema_id=hemilemas.id)');
            $this->classes();
        }

        return DB::table('lemas')->when($lemas !== null, fn ($q) => $q->whereIn('id', $lemas))->count();
    }

    public function classes(): void
    {
        $q = DB::table('acepcoes')->whereNotNull('classe_sem')->groupBy('classe_sem')->selectRaw('classe_sem, COUNT(*) n')->pluck('n', 'classe_sem');
        DB::table('classes_semanticas')->update(['n_acepcoes' => 0]);
        foreach ($q as $nome => $n) {
            DB::table('classes_semanticas')->where('nome', $nome)->limit(1)->update(['n_acepcoes' => $n])
                ?: DB::table('classes_semanticas')->insert(['nome' => mb_substr($nome, 0, 150), 'grupo' => 'Em uso nas fichas', 'n_acepcoes' => $n]);
        }
    }
}
