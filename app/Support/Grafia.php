<?php

namespace App\Support;

use Normalizer;

/**
 * Comparação de grafias.
 *
 * `busca()` tira só acentos e maiúsculas. `esqueleto()` vai além: neutraliza as oscilações da
 * ortografia antiga descritas no Anexo B do manual (ph/f, y/i, u/v, consoantes dobradas, til por
 * m/n, -am/-om por -ão, s/z/x, g/j, c/qu/k…), de modo que "pharmacia" e "farmácia", "caualo" e
 * "cavalo", "rrey" e "rei" tenham o mesmo esqueleto. Serve para encontrar, não para exibir.
 */
class Grafia
{
    public static function semAcento(string $s): string
    {
        return preg_replace('/\p{Mn}+/u', '', Normalizer::normalize($s, Normalizer::FORM_D) ?: $s);
    }

    public static function busca(?string $s): string
    {
        $s = mb_strtolower(trim((string) $s));

        return mb_substr(preg_replace('/\s+/u', ' ', self::semAcento($s)), 0, 120);
    }

    /** "Á", "à" → "A"; afixos e números → "#". */
    public static function inicial(?string $s): string
    {
        $c = mb_strtoupper(mb_substr(ltrim(self::busca($s), "-*'\" "), 0, 1));

        return preg_match('/^[A-Z]$/', $c) ? $c : '#';
    }

    public static function esqueleto(?string $w, bool $chk = false): string
    {
        $w = Normalizer::normalize((string) $w, Normalizer::FORM_C) ?: (string) $w;
        $w = trim(mb_strtolower($w));
        $w = strtr($w, ['ſ' => 's', 'æ' => 'e', 'œ' => 'e', '&' => 'e', "'" => '', 'ª' => 'a', 'º' => 'o']);
        $r = function (string $re, string $por) use (&$w) {
            return preg_replace($re.'u', $por, $w);
        };

        $w = $r('/(a[õôòóöo]|[ãâ][oõ]|am|an|ã)$/', 'AO');
        $w = $r('/([ãa][õo]s|ães|õ[ei]s|ãis|[oõ]ens|[aã]ens|[aã]ins|[oõ]ins)$/', 'AOS');
        $w = preg_replace_callback('/[ãõẽĩũ]/u', fn ($m) => self::semAcento($m[0]).'n', $w);
        $w = self::semAcento(str_replace('ç', 's', $w));
        $w = $r('/(.)\1+/', '$1');
        $w = str_replace('ph', 'f', $w);
        $w = strtr($w, ['y' => 'i', 'j' => 'i', 'w' => 'u', 'v' => 'u']);
        $w = $r('/ch(?=[rl])/', 'c');
        $w = str_replace('ch', $chk ? 'k' : 'X', $w);
        $w = $r('/(?<=[nl])h(?=.)/', 'H');
        $w = str_replace('h', '', $w);
        $w = $r('/s?c(?=[eiy])/', 's');
        $w = str_replace('c', 'k', $r('/qu(?=[eiao])|q/', 'k'));
        $w = $r('/gu(?=[ei])/', 'G');
        foreach (['kt' => 't', 'pt' => 't', 'ps' => 's', 'mn' => 'n', 'gn' => 'n', 'gm' => 'm', 'ks' => 's'] as $a => $b) {
            $w = str_replace($a, $b, $w);
        }
        $w = str_replace('z', 's', $w);
        $w = $r('/x(?=[^aeiouAO]|$)/', 's');
        $w = $r('/ex(?=[aeiou])/', 'es');
        $w = $r('/m(?=[^aeiouAO]|$)/', 'n');
        $w = str_replace('G', 'g', $r('/g(?=[ei])/', 'i'));
        $w = strtr($w, ['e' => 'i', 'o' => 'u']);

        return mb_substr($r('/(.)\1+/', '$1'), 0, 120);
    }

    /** "ch" pode valer /ʃ/ (cheio) ou /k/ (archivo): devolve os dois esqueletos possíveis. */
    public static function esqueletos(string $w): array
    {
        return str_contains(mb_strtolower($w), 'ch')
            ? array_values(array_unique([self::esqueleto($w), self::esqueleto($w, true)]))
            : [self::esqueleto($w)];
    }

    /** Máscara do sistema antigo: * = qualquer sequência, ? = uma letra. Sem máscara: exato. */
    public static function mascara(string $termo): string
    {
        return strtr(addcslashes(self::busca($termo), '%_\\'), ['*' => '%', '?' => '_']);
    }
}
