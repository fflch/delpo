<?php

namespace App\Support;

use Carbon\Carbon;

class Texto
{
    private const SIMPLES = ['i', 'b', 'em', 'strong', 'u', 'sub', 'sup', 'br'];

    private const PAGINA = ['p', 'br', 'b', 'i', 'em', 'strong', 'u', 'sub', 'sup', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'h5', 'a', 'table', 'tbody', 'thead', 'tr', 'td', 'th', 'blockquote', 'hr'];

    /** Só deixa passar tags simples e sem atributos; o resto sai escapado. Seguro para {!! !!}. */
    public static function html(?string $s): string
    {
        return self::filtrar($s, self::SIMPLES);
    }

    public static function pagina(?string $s): string
    {
        $s = preg_replace('#<(script|style|iframe|object|form)\b.*?</\1>#is', '', (string) $s);

        return self::filtrar($s, self::PAGINA);
    }

    private static function filtrar(?string $s, array $tags): string
    {
        $s = trim((string) $s);
        if ($s === '') {
            return '';
        }
        $partes = preg_split('/(<[^<>]*>)/', $s, -1, PREG_SPLIT_DELIM_CAPTURE);
        $abertas = [];
        $saida = '';
        foreach ($partes as $p) {
            if (! preg_match('#^<(/?)([a-zA-Z][a-zA-Z0-9]*)\b([^<>]*)>$#', $p, $m)) {
                // preserva entidades já existentes, escapa o resto
                $saida .= htmlspecialchars($p, ENT_QUOTES, 'UTF-8', false);

                continue;
            }
            [$fecha, $tag] = [$m[1], strtolower($m[2])];
            if (! in_array($tag, $tags, true)) {
                continue;
            }
            if ($tag === 'br' || $tag === 'hr') {
                $saida .= "<$tag>";
            } elseif ($fecha) {
                // fecha também o que ficou aberto por dentro
                if (in_array($tag, $abertas, true)) {
                    do {
                        $t = array_pop($abertas);
                        $saida .= "</$t>";
                    } while ($t !== $tag);
                }
            } else {
                $href = '';
                if ($tag === 'a' && preg_match('/href\s*=\s*["\']?([^"\'\s>]+)/i', $m[3], $h) && preg_match('#^(https?://|mailto:|/(?!/))#i', html_entity_decode($h[1]))) {
                    $href = ' href="'.htmlspecialchars(html_entity_decode($h[1]), ENT_QUOTES).'" rel="noopener"';
                }
                $saida .= "<$tag$href>";
                $abertas[] = $tag;
            }
        }
        foreach (array_reverse($abertas) as $t) {
            $saida .= "</$t>";
        }

        return $saida;
    }

    /** Datas só com ano são gravadas como 31/12; mostra o ano nesse caso. */
    public static function data($d, ?string $real = null): string
    {
        if ($real !== null && trim($real) !== '') {
            return trim($real);
        }
        if (! $d) {
            return 's.d.';
        }
        $d = Carbon::parse($d);

        return $d->format('m-d') === '12-31' ? $d->format('Y') : $d->format('d/m/Y');
    }

    public static function seculo(int $ano): string
    {
        $s = intdiv($ano - 1, 100) + 1;
        $r = '';
        foreach (['X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1] as $l => $v) {
            while ($s >= $v) {
                $r .= $l;
                $s -= $v;
            }
        }

        return $r;
    }

    /** "1712", "03/1890" ou "15/05/1922" → data completa (ano só = 31/12, mês só = último dia). */
    public static function lerData(?string $s, bool $inicio = false): ?string
    {
        $s = trim((string) $s);
        if (preg_match('/^(\d{3,4})$/', $s, $m)) {
            return sprintf('%04d-%s', $m[1], $inicio ? '01-01' : '12-31');
        }
        if (preg_match('#^(\d{1,2})/(\d{4})$#', $s, $m) && $m[1] >= 1 && $m[1] <= 12) {
            $d = Carbon::create((int) $m[2], (int) $m[1], 1);

            return ($inicio ? $d : $d->endOfMonth())->format('Y-m-d');
        }
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $s, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return $s;
        }

        return null;
    }
}
