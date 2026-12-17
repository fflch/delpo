<?php

namespace App\Support;

/**
 * Leitura das etimologias abreviadas do DELPo ("der do lat acutus+i+suf lat -ŭsculus, como fr …").
 * Extrai processo de formação, língua de origem, étimo e elementos, e explica as abreviaturas na tela.
 */
class Etimologia
{
    public const LINGUAS = [
        'lat vulg' => 'latim vulgar', 'lat med' => 'latim medieval', 'lat cient' => 'latim científico', 'lat cien' => 'latim científico',
        'lat ecles' => 'latim eclesiástico', 'lat tard' => 'latim tardio', 'lat' => 'latim', 'gr biz' => 'grego bizantino', 'gr mod' => 'grego moderno',
        'gr' => 'grego', 'fr ant' => 'francês antigo', 'fr' => 'francês', 'ingl' => 'inglês', 'ing' => 'inglês', 'esp ant' => 'espanhol antigo',
        'esp' => 'espanhol', 'cast' => 'espanhol', 'ital ant' => 'italiano antigo', 'ital' => 'italiano', 'ár' => 'árabe', 'alem' => 'alemão',
        'tupi-guar' => 'tupi-guarani', 'tupi' => 'tupi', 'tup' => 'tupi', 'guar' => 'guarani', 'quimb' => 'quimbundo', 'quic' => 'quicongo',
        'ior' => 'iorubá', 'jap' => 'japonês', 'sânscr' => 'sânscrito', 'prov' => 'provençal', 'mal' => 'malaio', 'hebr' => 'hebraico',
        'heb' => 'hebraico', 'persa' => 'persa', 'ibero-rom' => 'ibero-românico', 'russo' => 'russo', 'rus' => 'russo', 'concani' => 'concani',
        'concâni' => 'concani', 'cat' => 'catalão', 'quíchua' => 'quíchua', 'hind' => 'híndi', 'mandarim' => 'mandarim', 'turco' => 'turco',
        'hol' => 'holandês', 'malaiala' => 'malaiala', 'náuatle' => 'náuatle', 'asteca' => 'náuatle', 'gót' => 'gótico', 'tâmil' => 'tâmil',
        'germânico' => 'germânico', 'germ' => 'germânico', 'pálavi' => 'pálavi', 'húng' => 'húngaro', 'jeje' => 'jeje', 'hauçá' => 'hauçá',
        'marati' => 'marata', 'fon' => 'fon', 'bengali' => 'bengali', 'cigano' => 'cigano', 'cig' => 'cigano', 'páli' => 'páli',
        'guzerate' => 'guzerate', 'cingalês' => 'cingalês', 'taino' => 'taino', 'africânder' => 'africâner', 'moçárabe' => 'moçárabe',
        'frâncico' => 'frâncico', 'lunfardo' => 'lunfardo', 'tcheco' => 'tcheco', 'umbundo' => 'umbundo', 'galibi' => 'galibi', 'romeno' => 'romeno',
        'genovês' => 'genovês', 'tailandês' => 'tailandês', 'nheengatu' => 'nheengatu', 'nórd' => 'nórdico', 'avéstico' => 'avéstico',
        'acadiano' => 'acadiano', 'gascão' => 'gascão', 'coreano' => 'coreano', 'tibetano' => 'tibetano', 'quioco' => 'quioco',
        'havaiano' => 'havaiano', 'dinamarquês' => 'dinamarquês', 'sérvio' => 'sérvio', 'aramaico' => 'aramaico', 'maori' => 'maori',
        'norueguês' => 'norueguês', 'ewe' => 'ewe', 'siríaco' => 'siríaco', 'amárico' => 'amárico', 'javanês' => 'javanês', 'polonês' => 'polonês',
        'basco' => 'basco', 'mapuche' => 'mapuche', 'cantonês' => 'cantonês', 'gaélico' => 'gaélico', 'esperanto' => 'esperanto', 'egípcio' => 'egípcio',
        'iídiche' => 'iídiche', 'malgaxe' => 'malgaxe', 'finlandês' => 'finlandês', 'zulu' => 'zulu', 'mongol' => 'mongol', 'sueco' => 'sueco',
        'asturiano' => 'asturiano', 'armênio' => 'armênio', 'galego' => 'galego', 'vietnamita' => 'vietnamita', 'vêneto' => 'vêneto',
        'irlandês' => 'irlandês', 'islandês' => 'islandês', 'port' => 'português',
        // formas por extenso, usadas nas fichas feitas à mão
        'latim vulgar' => 'latim vulgar', 'latim científico' => 'latim científico', 'latim medieval' => 'latim medieval', 'latim' => 'latim',
        'grego' => 'grego', 'francês' => 'francês', 'inglês' => 'inglês', 'espanhol' => 'espanhol', 'italiano' => 'italiano', 'árabe' => 'árabe',
        'alemão' => 'alemão', 'japonês' => 'japonês', 'quimbundo' => 'quimbundo', 'iorubá' => 'iorubá', 'provençal' => 'provençal',
        'holandês' => 'holandês', 'gótico' => 'gótico', 'hebraico' => 'hebraico', 'catalão' => 'catalão',
    ];

    public const ABREVIATURAS = [
        'der' => 'derivado', 'regr' => 'regressivo', 'irreg' => 'irregular', 'voc comp' => 'vocábulo composto', 'voc onom' => 'vocábulo onomatopaico',
        'voc' => 'vocábulo', 'comp' => 'composto', 'part' => 'particípio', 'ger' => 'gerúndio', 'alt' => 'alteração', 'corr' => 'corruptela',
        'fem' => 'feminino', 'masc' => 'masculino', 'pl' => 'plural', 'sing' => 'singular', 'dim' => 'diminutivo', 'red' => 'redução',
        'redup' => 'reduplicação', 'trunc' => 'truncamento', 'np' => 'nome próprio', 'top' => 'topônimo', 'suf' => 'sufixo', 'pref' => 'prefixo',
        'imp' => 'imperativo', 'imper' => 'imperativo', 'pres' => 'presente', 'pret' => 'pretérito', 'perf' => 'perfeito', 'subj' => 'subjuntivo',
        'ind' => 'indicativo', 'pess' => 'pessoa', 'onom' => 'onomatopaico', 'desc' => 'desconhecida', 'etim' => 'etimologia', 'cient' => 'científico',
        'vulg' => 'vulgar', 'med' => 'medieval', 'ant' => 'antigo', 'biz' => 'bizantino', 'mod' => 'moderno', 'ecles' => 'eclesiástico',
        'arc' => 'arcaico', 'dial' => 'dialetal', 'via' => 'por intermédio de',
    ];

    /** início da etimologia → processo */
    private const PROCESSOS = [
        '/^der(?: irreg)? regr\b/u' => 'Derivação regressiva', '/^d[eo]r\b/u' => 'Derivação', '/^voc onom\b/u' => 'Onomatopeia',
        '/^voc\b|^comp\b/u' => 'Composição', '/^part\b/u' => 'Particípio', '/^ger\b/u' => 'Gerúndio', '/^(alt|corr)\b/u' => 'Alteração',
        '/^(fem|masc|pl|sing|dim|aum)\b/u' => 'Gênero, número ou grau', '/^(red|trunc)\b/u' => 'Redução', '/^redup\b/u' => 'Reduplicação',
        '/^sigla\b/iu' => 'Sigla', '/^marca\b/u' => 'Marca registrada', '/^imp(er)?\b/u' => 'Conversão de verbo',
        '/^(np|top)\b/u' => 'Nome próprio', '/^etim\b/u' => 'Etimologia desconhecida',
    ];

    public const LIGACAO = ['a', 'e', 'i', 'o', 'u', 'n', 't', 'z', 'l', 'd', 'c', 'r', 's'];

    /** Elementos finais muito frequentes: nunca são tomados como base. */
    public const SUFIXOS = ['ar', 'ado', 'ada', 'ico', 'ica', 'ista', 'ismo', 'oso', 'osa', 'eiro', 'eira', 'mento', 'ção', 'são', 'dade', 'idade', 'vel',
        'dor', 'dora', 'tor', 'ense', 'ano', 'ana', 'ino', 'ina', 'al', 'agem', 'ite', 'ose', 'ia', 'io', 'inho', 'inha', 'ão', 'ona', 'izar', 'ecer', 'ura', 'eza', 'ez',
        'ante', 'ente', 'inte', 'or', 'mente', 'iço', 'vo', 'ivo', 'iva', 'eo', 'óide', 'oide', 'ês', 'esa', 'douro', 'doura', 'dura', 'ato', 'eto', 'ito', 'ita', 'ote', 'ota', 'ete', 'eta',
        'aço', 'aça', 'aria', 'eria', 'ário', 'ária', 'ório', 'ória', 'udo', 'uda', 'ento', 'enta', 'ear', 'ejar', 'ol', 'ila', 'ilo', 'ídeo', 'áceo', 'ácea', 'esco', 'engo', 'ame', 'ume', 'al', 'il', 'am', 'im', 'ol', 'il', 'acho', 'ucho', 'ilho', 'ilha', 'elho', 'elha', 'ólo', 'olo', 'ola', 'ulo', 'ula', 'nte', 'ncia', 'ância', 'ência', 'ança', 'ença', 'bundo'];

    private static function padraoLinguas(): string
    {
        static $re;
        if (! $re) {
            $l = array_keys(self::LINGUAS);
            usort($l, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
            $re = implode('|', array_map('preg_quote', $l));
        }

        return $re;
    }

    /** @return array{processo:?string,origem:?string,etimo:?string,elementos:array} */
    public static function analisar(?string $html): array
    {
        $nada = ['processo' => null, 'origem' => null, 'etimo' => null, 'elementos' => []];
        $t = trim(preg_replace('/\s+/u', ' ', strip_tags(str_replace('<br>', ' ', html_entity_decode((string) $html)))));
        if ($t === '' || mb_strlen($t) > 600) {
            return $nada;
        }
        $t = preg_replace('/^(?:do|da|de)\s+(?=\p{L})/iu', '', $t);
        $t = preg_replace_callback('/^\p{Lu}(?=\p{Ll})/u', fn ($m) => mb_strtolower($m[0]), $t);
        $nucleo = trim(preg_split('/,?\s+(?:como|via|pelo|pela|decalque)\b|[;>]|\s\/\//u', $t)[0], ' ,.');
        $lg = self::padraoLinguas();

        $processo = null;
        foreach (self::PROCESSOS as $re => $nome) {
            if (preg_match($re, $nucleo)) {
                $processo = $nome;
                break;
            }
        }
        $origem = preg_match("/(?<![\\p{L}\\-])($lg)(?![\\p{L}\\-])(?!\\+)/u", $nucleo, $m) ? self::LINGUAS[$m[1]] : null;
        if (! $processo) {
            if (! $origem) {
                return $nada;
            }
            $processo = 'Étimo direto';
        }

        // Tira os rótulos até chegar nos elementos.
        $rot = 'der|dor|regr|irreg|voc|comp|part|ger|alt|corr|fem|masc|pl|sing|dim|aum|red|redup|trunc|sigla|np|top|imp|imper|pres|pret|perf|subj|ind|onom|marca|registrada|istrada|etim|desc|de|do|da|dos|das|deo|doe|doo|dea|dae|no|suf|pref|pelo|com';
        $elementos = [];
        foreach (preg_split('/\s*\+\s*/u', $nucleo) as $p) {
            $lingua = null;
            $p = self::apara($p);
            do {
                $antes = $p;
                $p = preg_replace("/^(?:$rot)(?:\\s+|$)/u", '', $p);
                if (preg_match("/^($lg)(?:\\s+(?=\\S)|$)/u", $p, $m)) {
                    $lingua = self::LINGUAS[$m[1]];
                    $p = mb_substr($p, mb_strlen($m[0]));
                }
            } while ($p !== $antes);
            $p = self::apara(explode(',', $p)[0]);
            $p = preg_replace('/\s+(no|na) (fem|masc|pl|sing|part|dim|aum)$/u', '', $p);
            if ($p !== '' && mb_strlen($p) <= 100) {
                $elementos[] = ['elemento' => $p, 'lingua' => $lingua, 'tipo' => 'base'];
            }
        }
        if (! $origem && $elementos) {
            $origem = 'português';
        }
        self::classificar($elementos, $processo);
        $bases = array_values(array_filter($elementos, fn ($e) => $e['tipo'] === 'base'));
        $etimo = $origem === 'português' ? ($bases[0]['elemento'] ?? null)
            : (collect($elementos)->first(fn ($e) => $e['lingua'] !== null)['elemento'] ?? null);

        return ['processo' => $processo, 'origem' => $origem, 'etimo' => $etimo, 'elementos' => $elementos];
    }

    private static function apara(string $s): string
    {
        return preg_replace('/^[\s,.;()–‘’\'"]+|[\s,.;()–‘’\'"]+$/u', '', $s);
    }

    private static function classificar(array &$el, string $processo): void
    {
        $n = count($el);
        if ($n < 2) {
            return;
        }
        $limpo = fn ($e) => preg_replace('/^[-*–]+|[-*–]+$/u', '', $e['elemento']);
        if ($processo === 'Composição') {
            foreach ($el as $i => &$e) {
                if ($i > 0 && $i < $n - 1 && mb_strlen($limpo($e)) === 1) {
                    $e['tipo'] = 'ligacao';
                } elseif (str_ends_with($e['elemento'], '-')) {
                    $e['tipo'] = 'prefixo';
                }
            }

            return;
        }
        // Derivação: a base é o elemento mais longo que não seja sufixo conhecido.
        $base = 0;
        $melhor = -1;
        foreach ($el as $i => $e) {
            $s = $limpo($e);
            $peso = mb_strlen($s) + ($e['lingua'] ? 3 : 0);
            if ($i > 0 && in_array($s, self::SUFIXOS, true) || str_starts_with($e['elemento'], '-') || str_ends_with($e['elemento'], '-')) {
                $peso = 0;
            }
            if ($peso > $melhor) {
                [$melhor, $base] = [$peso, $i];
            }
        }
        foreach ($el as $i => &$e) {
            $um = mb_strlen($limpo($e)) === 1;
            $e['tipo'] = match (true) {
                $i === $base => 'base',
                $i < $base => str_ends_with($e['elemento'], '-') || mb_strlen($limpo($e)) <= 6 ? 'prefixo' : 'base',
                $um && $i < $n - 1 => 'ligacao',
                default => in_array($limpo($e), self::SUFIXOS, true) || str_starts_with($e['elemento'], '-') || ! $e['lingua'] ? 'sufixo' : 'base',
            };
        }
    }

    /** HTML da etimologia com as abreviaturas explicadas ao passar o mouse. */
    public static function exibir(?string $html): string
    {
        $html = Texto::html($html);
        if ($html === '') {
            return '';
        }
        static $re, $mapa;
        if (! $re) {
            $mapa = self::ABREVIATURAS + array_filter(self::LINGUAS, fn ($v, $k) => $v !== $k, ARRAY_FILTER_USE_BOTH);
            $k = array_keys($mapa);
            usort($k, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
            $re = '/(?<![\p{L}\-+*>])('.implode('|', array_map('preg_quote', $k)).')(?=[\s,;]|$)/u';
        }

        return collect(preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE))
            ->map(fn ($p) => str_starts_with($p, '<') ? $p
                : preg_replace_callback($re, fn ($m) => '<abbr title="'.$mapa[$m[1]].'">'.$m[1].'</abbr>', $p))
            ->implode('');
    }
}
