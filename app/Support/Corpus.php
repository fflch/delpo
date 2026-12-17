<?php

namespace App\Support;

/**
 * Texto do corpus: divisão em contextos, palavras e marcas do Moedor.
 *
 * Marcas aceitas no texto de entrada (manual, item 5):
 *   [[texto]]   fora da análise (aparece em itálico na leitura)
 *   #palavra#   trecho riscado no original: fora da análise
 *   _           espaço que não existe no original (da_casa → da casa)
 *   =           junta o que o original separa (a=inda → ainda)
 *   [.]         ponto que não encerra o contexto
 *   [cap:1]     localização (página, capítulo, verso…), vale até a próxima
 *   *           letra ilegível
 */
class Corpus
{
    public const FIM = '/(?<=[.!?…⁙])(?=["”»\')\]]*\s+[^\s\p{Ll}])|\n{2,}/u';

    public const MAX = 1024;

    public const PALAVRA = "/[\\p{L}\\p{M}\\p{N}*ªº]+(?:['’\\-][\\p{L}\\p{M}\\p{N}*ªº]+)*/u";

    /** Abreviaturas cujo ponto não encerra a frase. */
    private const NAO_ENCERRA = '/(?:^|[\s(])(?:\p{Lu}|[Ss]r|[Ss]ra|[Ss]rs|[Ss]nr|[Ss]nra|[Dd]r|[Dd]ra|[Pp]rof|[Ee]x|[Ee]xm[oa]|[Ii]ll?m[oa]|[Vv]|[Pp]ag|[Pp]g|[Cc]ap|[Aa]rt|[Nn]|[Nn]um|[Ee]tc|[Dd]|[Ss]|[Ff]r|[Pp]|[Pp]e|[Ss]to|[Ss]ta|[Vv]ol|[Ll]iv|[Cc]ia|[Cc]it|[Cc]f|[Oo]b)\.$/u';

    /** @return string[] contextos, na ordem */
    public static function contextos(string $texto): array
    {
        $texto = str_replace(["\r\n", "\r", "\u{FEFF}"], ["\n", "\n", ''], $texto);
        $texto = str_replace('[.]', "\u{E000}", $texto);
        $saida = [];
        $acumulado = '';
        foreach (preg_split(self::FIM, $texto) as $p) {
            $acumulado .= $p;
            if (preg_match(self::NAO_ENCERRA, rtrim($acumulado)) && ! str_contains($p, "\n\n") && mb_strlen($acumulado) < self::MAX) {
                continue;
            }
            $saida[] = $acumulado;
            $acumulado = '';
        }
        $saida[] = $acumulado;
        $fim = [];
        foreach ($saida as $c) {
            $c = trim(preg_replace('/\s+/u', ' ', str_replace("\u{E000}", '.', $c)));
            while (mb_strlen($c) > self::MAX) {
                $corte = mb_strrpos(mb_substr($c, 0, self::MAX), ' ') ?: self::MAX;
                $fim[] = mb_substr($c, 0, $corte);
                $c = trim(mb_substr($c, $corte));
            }
            if ($c !== '' && preg_match('/[\p{L}\p{N}]/u', $c)) {
                $fim[] = $c;
            }
        }

        return $fim;
    }

    /** Texto do contexto só com o que entra na análise. */
    public static function analisavel(string $c): string
    {
        $c = html_entity_decode(strip_tags(str_replace('<br>', ' ', $c)));
        $c = preg_replace(['/\[\[.*?\]\]/us', '/#[^#]*#/u', '/\[[^\[\]]*\]/u'], ' ', $c);

        return str_replace(['_', '='], [' ', ''], $c);
    }

    /** @return string[] palavras na ordem, como estão no texto */
    public static function palavras(string $contexto): array
    {
        preg_match_all(self::PALAVRA, self::analisavel($contexto), $m);

        return $m[0];
    }

    /** HTML do contexto para leitura, com as formas pedidas em destaque. */
    public static function exibir(string $contexto, array|string|null $destaque = null): string
    {
        $h = Texto::html(str_replace(['_', '=', '[.]'], [' ', '', '.'], $contexto));
        $h = preg_replace('/\[\[(.*?)\]\]/us', '<i>$1</i>', $h);
        $h = preg_replace('/#([^#&;]+)#/u', '<s>$1</s>', $h);
        $h = preg_replace('/\[(\p{L}[^\[\]:]{0,20}):([^\[\]]*)\]/u', '<small class="marca">$1 $2</small>', $h);
        $d = array_values(array_unique(array_filter((array) $destaque, fn ($x) => trim((string) $x) !== '')));
        if (! $d) {
            return $h;
        }
        usort($d, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        $alt = implode('|', array_map(fn ($x) => preg_replace('/\\\\?\s+/u', '\s+', preg_quote(htmlspecialchars($x, ENT_QUOTES), '/')), $d));
        $re = '/(?<![\p{L}\p{M}\p{N}])('.$alt.')(?![\p{L}\p{M}\p{N}])/iu';

        return collect(preg_split('/(<[^>]+>)/', $h, -1, PREG_SPLIT_DELIM_CAPTURE))
            ->map(fn ($p) => str_starts_with($p, '<') ? $p : preg_replace($re, '<mark>$1</mark>', $p))->implode('');
    }

    /** Última marca de localização vista antes de um contexto: "cap. 2, v. 10". */
    public static function segmento(iterable $anteriores): ?string
    {
        $nivel = [];
        foreach ($anteriores as $c) {
            preg_match_all('/\[(\p{L}[^\[\]:]{0,20}):([^\[\]]*)\]/u', $c, $m, PREG_SET_ORDER);
            foreach ($m as $x) {
                $i = array_search($x[1], array_keys($nivel), true);
                // nível superior mudou: os subordinados recomeçam
                $nivel = $i === false ? $nivel : array_slice($nivel, 0, $i);
                $nivel[$x[1]] = trim($x[2]);
            }
        }

        return $nivel ? collect($nivel)->map(fn ($v, $k) => "$k $v")->implode(', ') : null;
    }
}
