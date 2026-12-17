<?php

namespace App\Services;

use App\Models\Moagem;
use App\Models\Obra;
use App\Support\Corpus;
use App\Support\Grafia;
use Illuminate\Support\Facades\DB;

/**
 * Moedor: compara cada palavra de um texto datado com o terminus a quo (TAQ) conhecido
 * e separa as que podem antecipar a data de entrada da palavra no português.
 *
 * Reescrita em PHP do programa em Perl do sistema antigo, com as mesmas categorias.
 */
class Moedor
{
    public const RETRODATOU = 0;

    public const SEM_DATA = 8;

    public const DESCONHECIDA = 12;

    public const CONHECIDA = 30;

    public const POS_QUEM = 31;

    /** código => [nome, o que significa, grupo] */
    public const CLASSES = [
        0 => ['Possível retrodatação', 'O texto é mais antigo que a primeira data conhecida da palavra.', 'retro'],
        1 => ['Possível retrodatação, com homônimos', 'Há mais de um lema para a forma. Confira de qual se trata antes de datar.', 'retro'],
        2 => ['Possível retrodatação de nome próprio', 'Parece nome próprio e o texto é mais antigo que a data conhecida.', 'retro'],
        3 => ['Nome próprio: flexão ou retrodatação', 'Parece nome próprio, em forma diferente da do lema.', 'retro'],
        4 => ['Flexão ou possível retrodatação', 'A forma é flexão de um lema cuja data conhecida é posterior ao texto.', 'retro'],
        5 => ['Nome próprio com homônimos', 'Parece nome próprio, mas há outros lemas com a mesma forma.', 'retro'],
        6 => ['Retrodatação improvável', 'Palavra gramatical ou muito antiga: a data conhecida só mostra o alcance do corpus.', 'improvavel'],
        7 => ['Retrodatação improvável de nome próprio', 'Nome próprio comum: a data conhecida só mostra o alcance do corpus.', 'improvavel'],
        8 => ['Possível primeira datação', 'O lema existe no dicionário, mas ainda não tem data.', 'semdata'],
        9 => ['Primeira datação de nome próprio', 'Nome próprio presente no dicionário, ainda sem data.', 'semdata'],
        10 => ['Flexão ou primeira datação', 'A forma é flexão de um lema ainda sem data.', 'semdata'],
        11 => ['Nome próprio: flexão sem data', 'Parece nome próprio, em forma diferente da do lema, ainda sem data.', 'semdata'],
        12 => ['Palavra não reconhecida', 'Não está no dicionário nem na lista de flexões, mesmo com a grafia atualizada. Pode ser palavra nova, estrangeira ou erro de digitação.', 'desconhecida'],
        13 => ['Nome próprio não reconhecido', 'Sempre com maiúscula no texto e fora das listas.', 'desconhecida'],
        14 => ['Composto', 'Palavra com hífen que não está no dicionário, embora as partes estejam.', 'derivada'],
        15 => ['Advérbio de modo', 'Formado por adjetivo conhecido + -mente.', 'derivada'],
        16 => ['Diminutivo', 'Diminutivo de palavra conhecida.', 'derivada'],
        17 => ['Aumentativo', 'Aumentativo de palavra conhecida.', 'derivada'],
        18 => ['Superlativo', 'Superlativo de adjetivo conhecido.', 'derivada'],
        19 => ['Abreviatura', 'Está na lista de abreviaturas do corpus.', 'abreviatura'],
        20 => ['Possível homonímia', 'Mais de um lema possível e nenhum com data.', 'semdata'],
        30 => ['Já atestada antes', 'O corpus já tem registro mais antigo. Nada a fazer.', 'conhecida'],
        31 => ['Uso posterior ao último registro', 'O texto é mais recente que a última atestação: estende o terminus ad quem.', 'conhecida'],
    ];

    public const GRUPOS = [
        'retro' => 'Retrodatações possíveis', 'semdata' => 'Sem data no dicionário', 'desconhecida' => 'Não reconhecidas', 'derivada' => 'Derivadas e compostas',
        'improvavel' => 'Retrodatação improvável', 'abreviatura' => 'Abreviaturas', 'conhecida' => 'Já conhecidas',
    ];

    private const CLITICOS = 'me|te|se|lhe|lhes|nos|vos|o|a|os|as|lo|la|los|las|no|na|nas|mo|ma|mos|mas|to|ta|tos|tas|lho|lha|lhos|lhas';

    private const ENCLISE_R = ['á' => 'ar', 'a' => 'ar', 'ê' => 'er', 'e' => 'er', 'i' => 'ir', 'í' => 'ir', 'ô' => 'or', 'o' => 'or'];

    /**
     * @param  iterable<array{id:?int,conteudo:string}>  $contextos
     * @return array{itens:array,total:int,formas:int}
     */
    public function analisar(iterable $contextos, string $data): array
    {
        $formas = [];
        $total = 0;
        foreach ($contextos as $n => $c) {
            foreach (Corpus::palavras($c['conteudo']) as $i => $p) {
                $total++;
                $k = mb_strtolower($p);
                if (preg_match('/^[\d*]+[ªº]?$/u', $k) || ! preg_match('/\p{L}/u', $k)) {
                    continue;
                }
                $f = &$formas[$k];
                $f ??= ['n' => 0, 'ctx' => [], 'minuscula' => false, 'maiuscula' => false, 'original' => $p];
                $f['n']++;
                if (count($f['ctx']) < 40) {
                    $f['ctx'][$c['id'] ?? $n] = $p;
                }
                $maiuscula = $p !== $k && $p !== mb_strtoupper($p) || mb_strlen($p) === 1 && $p !== $k;
                if ($maiuscula && $i > 0) {
                    $f['maiuscula'] = true;
                } elseif ($p === $k) {
                    $f['minuscula'] = true;
                }
                unset($f);
            }
        }

        $ap = $this->apoio(array_keys($formas));
        $itens = [];
        foreach ($formas as $k => $f) {
            $k = (string) $k;
            $r = $this->classificar($k, $f, $data, $ap);
            if ($r) {
                $itens[] = $r + ['forma' => $k, 'n' => $f['n'], 'ctx' => $f['ctx']];
            }
        }
        usort($itens, fn ($a, $b) => [$a['classe'], Grafia::busca($a['forma'])] <=> [$b['classe'], Grafia::busca($b['forma'])]);

        return ['itens' => $itens, 'total' => $total, 'formas' => count($formas)];
    }

    /** Grava a análise de uma obra do corpus, para o trabalho de fichamento. */
    public function moer(Obra $obra, ?string $colaborador): Moagem
    {
        set_time_limit(300);
        $r = $this->analisar($obra->contextos()->get(['id', 'conteudo'])->toArray(), $obra->data);

        return DB::transaction(function () use ($obra, $colaborador, $r) {
            $m = Moagem::create(['obra_id' => $obra->id, 'colaborador' => $colaborador]);
            $oc = [];
            foreach ($r['itens'] as $i) {
                if ($i['classe'] === self::CONHECIDA) {
                    continue;
                }
                $id = DB::table('moagem_itens')->insertGetId(['moagem_id' => $m->id, 'classificacao' => $i['classe'], 'forma' => mb_substr($i['forma'], 0, 120),
                    'lemas' => mb_substr(implode(' ', $i['lemas']), 0, 500), 'taq' => $i['taq'], 'n_ocorrencias' => $i['n']]);
                foreach ($i['ctx'] as $ctx => $p) {
                    $oc[] = ['moagem_item_id' => $id, 'contexto_id' => $ctx, 'forma' => mb_substr($p, 0, 120)];
                }
            }
            foreach (array_chunk($oc, 1000) as $x) {
                DB::table('moagem_ocorrencias')->insert($x);
            }

            return $m;
        });
    }

    private function em(string $tab, string $col, array $vals, array $cols)
    {
        return collect(array_chunk(array_values(array_unique(array_map('strval', $vals))), 800))
            ->flatMap(fn ($v) => DB::table($tab)->whereIn($col, $v)->get($cols));
    }

    /** Carrega de uma vez tudo o que pode casar com as formas do texto. */
    private function apoio(array $ks): array
    {
        $cand = [];   // forma → bases tentadas
        foreach ($ks as $k) {
            $k = (string) $k;
            foreach ([$k, ...array_column($this->derivadas($k), 0), ...$this->semClitico($k), ...(str_contains($k, '-') ? explode('-', $k) : [])] as $x) {
                $cand[$x] = true;
            }
        }
        $cand = array_map('strval', array_keys($cand));
        $esq = [];
        foreach ($cand as $c) {
            foreach (Grafia::esqueletos($c) as $e) {
                if (mb_strlen($e) > 1) {
                    $esq[$e] = true;
                }
            }
        }
        $esq = array_keys($esq);

        $porForma = $porEsq = [];
        foreach ($this->em('formas', 'forma', $cand, ['lema', 'forma']) as $r) {
            $porForma[$r->forma][$r->lema] = true;
        }
        foreach ($this->em('formas', 'esqueleto', $esq, ['lema', 'esqueleto', 'forma']) as $r) {
            $porEsq[$r->esqueleto][$r->lema] = true;
        }
        $lemas = $lemaEsq = [];
        $nomes = collect($porForma)->flatMap(fn ($x) => array_keys($x))->merge(collect($porEsq)->flatMap(fn ($x) => array_keys($x)))->merge($cand)
            ->flatMap(fn ($n) => [(string) $n, mb_convert_case((string) $n, MB_CASE_TITLE)])->unique()->all();
        $cols = ['id', 'lema', 'esqueleto', 'data_min', 'data_max', 'homonimo'];
        foreach ($this->em('lemas', 'lema', $nomes, $cols) as $l) {
            $lemas[mb_strtolower($l->lema)][] = $l;
        }
        foreach ($this->em('lemas', 'esqueleto', $esq, $cols) as $l) {
            $lemaEsq[$l->esqueleto][$l->id] = $l;
        }
        // variantes já fichadas valem mais que qualquer dedução
        $fichadas = [];
        $v = $this->em('variantes', 'forma', array_merge($cand, array_map(fn ($c) => mb_convert_case($c, MB_CASE_TITLE), $cand)), ['forma', 'lema_id', 'confianca']);
        $doLema = $this->em('lemas', 'id', $v->pluck('lema_id')->filter()->all(), $cols)->keyBy('id');
        foreach ($v as $x) {
            if ($x->lema_id && isset($doLema[$x->lema_id]) && $x->confianca !== 'baixa') {
                $fichadas[mb_strtolower($x->forma)][$x->lema_id] = $doLema[$x->lema_id];
            }
        }
        $listas = [];
        $caixas = array_merge($cand, array_map(fn ($c) => mb_convert_case($c, MB_CASE_TITLE), $cand));
        foreach ($this->em('lista_itens', 'item', $caixas, ['lista', 'item', 'valor']) as $l) {
            $listas[$l->lista][mb_strtolower($l->item)] = $l->valor ?? true;
        }
        $abrev = $this->em('hemilemas', 'abreviatura', $caixas, ['abreviatura', 'desdobramento'])->mapWithKeys(fn ($h) => [mb_strtolower($h->abreviatura) => $h->desdobramento])->all();

        return compact('porForma', 'porEsq', 'lemas', 'lemaEsq', 'fichadas', 'listas', 'abrev');
    }

    /** @return array<int,object> lemas do dicionário para uma forma */
    private function lemasDe(string $k, array $ap): array
    {
        $r = $ap['fichadas'][$k] ?? [];
        foreach (array_keys($ap['porForma'][$k] ?? []) as $nome) {
            foreach ($ap['lemas'][mb_strtolower((string) $nome)] ?? [] as $l) {
                $r[$l->id] = $l;
            }
        }
        foreach ($ap['lemas'][$k] ?? [] as $l) {
            $r[$l->id] = $l;
        }
        if ($r) {
            return $r;
        }
        // o próprio lema em grafia antiga (rrey → rei) vale mais que flexões parecidas
        foreach (Grafia::esqueletos($k) as $e) {
            $r += $ap['lemaEsq'][$e] ?? [];
        }
        if ($r) {
            return $r;
        }
        foreach (Grafia::esqueletos($k) as $e) {
            foreach (array_keys($ap['porEsq'][$e] ?? []) as $nome) {
                foreach ($ap['lemas'][mb_strtolower((string) $nome)] ?? [] as $l) {
                    $r[$l->id] = $l;
                }
            }
        }

        return $r;
    }

    private function classificar(string $k, array $f, string $data, array $ap): ?array
    {
        if (isset($ap['listas']['algarismos'][$k]) && ! $f['minuscula']) {
            return null;
        }
        $proprio = ($f['maiuscula'] && ! $f['minuscula']) || (! $f['minuscula'] && (isset($ap['listas']['antroponimos'][$k]) || isset($ap['listas']['toponimos'][$k])));
        $res = fn (int $c, array $ls = [], ?string $taq = null, ?string $base = null) => ['classe' => $c, 'taq' => $taq, 'base' => $base,
            'lemas' => array_values(array_unique(array_map(fn ($l) => is_object($l) ? $l->lema : $l, $ls))), 'ids' => array_values(array_filter(array_map(fn ($l) => is_object($l) ? $l->id : null, $ls)))];

        $ls = $this->lemasDe($k, $ap);
        if (! $ls) {
            foreach ($this->semClitico($k) as $b) {
                if ($ls = $this->lemasDe($b, $ap)) {
                    break;
                }
            }
        }
        if (! $ls) {
            foreach ($this->derivadas($k) as [$b, $classe]) {
                if ($x = $this->lemasDe($b, $ap)) {
                    return $res($classe, $x, null, $b);
                }
            }
            if (array_key_exists($k, $ap['abrev']) || array_key_exists($k.'.', $ap['abrev'])) {
                return $res(19, array_filter([$ap['abrev'][$k] ?? $ap['abrev'][$k.'.'] ?? null]));
            }
            if (str_contains($k, '-')) {
                $partes = array_filter(explode('-', $k));
                $achou = array_filter($partes, fn ($p) => (bool) $this->lemasDe($p, $ap));
                if (count($partes) > 1 && count($achou) === count($partes)) {
                    return $res(14, $partes);
                }
            }

            return $res($proprio ? 13 : 12);
        }

        // Nome próprio no texto: havendo lema próprio e comum, fica o próprio (e vice-versa).
        $mesma = array_filter($ls, fn ($l) => (mb_strtolower($l->lema) !== $l->lema) === $proprio);
        if ($mesma && count($mesma) < count($ls)) {
            $ls = $mesma;
        }
        $datas = array_filter(array_map(fn ($l) => $l->data_min, $ls));
        $taq = $datas ? min($datas) : null;
        $max = array_filter(array_map(fn ($l) => $l->data_max, $ls));
        // Vocabulário de Jerônimo Cardoso (1562): TAQ de apoio para lemas ainda sem data
        $cardoso = $ap['listas']['cardoso1562'][$k] ?? null;
        if (! $taq && $cardoso) {
            $taq = $cardoso.'-12-31';
        }
        $varios = count($ls) > 1;
        $flex = ! array_filter($ls, fn ($l) => Grafia::esqueleto($l->lema) === Grafia::esqueleto($k));
        if (! $taq) {
            return $res(match (true) {
                $proprio && $flex => 11, $proprio => 9, $varios => 20, $flex => 10, default => 8
            }, $ls);
        }
        if ($data >= $taq) {
            return $res($max && ! array_filter($ls, fn ($l) => ! $l->data_max) && $data > max($max) ? self::POS_QUEM : self::CONHECIDA, $ls, $taq);
        }
        $gramatical = isset($ap['listas']['gramaticais'][$k]) || ($ap['listas']['homonimos'][$k] ?? '0') === '1' && $taq <= '1600-12-31';

        return $res(match (true) {
            $gramatical && $proprio => 7, $gramatical => 6,
            $proprio && $varios => 5, $proprio && $flex => 3, $proprio => 2,
            $varios => 1, $flex => 4, default => 0
        }, $ls, $taq);
    }

    /** amá-lo → amar; fazê-las → fazer; dar-lhe-ei → dar; deu-me → deu. @return string[] */
    private function semClitico(string $k): array
    {
        if (preg_match('/^(.+?)-(?:'.self::CLITICOS.')-(?:ei|ás|as|á|a|emos|eis|ão|aõ|ia|ias|íamos|iamos|íeis|ieis|iam|iaõ)$/u', $k, $m)) {
            $irregular = ['dir' => 'dizer', 'far' => 'fazer', 'trar' => 'trazer'][$m[1]] ?? null;
            $u = mb_substr($m[1], -1);

            return array_values(array_unique(array_filter([$irregular, isset(self::ENCLISE_R[$u]) ? mb_substr($m[1], 0, -1).self::ENCLISE_R[$u] : null, $m[1]])));
        }
        if (! preg_match('/^(.+?)-('.self::CLITICOS.')$/u', $k, $m)) {
            return [];
        }
        $r = [];
        if (in_array($m[2], ['lo', 'la', 'los', 'las'], true)) {
            $u = mb_substr($m[1], -1);
            if (isset(self::ENCLISE_R[$u])) {
                $r[] = mb_substr($m[1], 0, -1).self::ENCLISE_R[$u];
            }
            $r[] = $m[1].'s';
            $r[] = $m[1].'z';
        }
        if (str_ends_with($m[1], 'mo')) {
            $r[] = $m[1].'s'; // amamo-nos → amamos
        }
        $r[] = $m[1];

        return $r;
    }

    /** Desfaz advérbios em -mente, diminutivos, aumentativos e superlativos. @return array<array{0:string,1:int}> */
    private function derivadas(string $k): array
    {
        $r = [];
        $tenta = function (string $re, int $classe, array $fins) use ($k, &$r) {
            if (preg_match($re, $k, $m) && mb_strlen($m[1]) > 2) {
                foreach ($fins as $f) {
                    $r[] = [$m[1].$f, $classe];
                }
            }
        };
        $tenta('/^(.+?)mente$/u', 15, ['', 'o']);
        $tenta('/^(.+?)a?mente$/u', 15, ['o', 'a']);
        $tenta('/^(.+?)[íi]ssim[oa]s?$/u', 18, ['o', 'a', 'e', '']);
        $tenta('/^(.+?)b[íi]lissim[oa]s?$/u', 18, ['vel']);
        $tenta('/^(.+?)z(?:inh|it)[oa]s?$/u', 16, ['', 's']);
        $tenta('/^(.+?)(?:inh|it)[oa]s?$/u', 16, ['o', 'a', 'e', '']);
        $tenta('/^(.+?)qu(?:inh|it)[oa]s?$/u', 16, ['co', 'ca']);
        $tenta('/^(.+?)z(?:ão|aõ|arrão|ões|oens)$/u', 17, ['']);
        $tenta('/^(.+?)(?:ão|aõ|ões|oens|ona|onas)$/u', 17, ['o', 'a', 'e', '']);

        return $r;
    }
}
