<?php

namespace App\Support;

/** Opções de classificação morfológica das fichas (as mesmas do sistema antigo). */
class Morfologia
{
    public const CLASSES = [
        'Substantivo' => ['Substantivo masculino', 'Substantivo feminino', 'Substantivo - gênero indeterminado'],
        'Adjetivo' => ['Adjetivo'], 'Verbo' => ['Verbo'],
        'Pronome' => ['Pronome pessoal', 'Pronome possessivo', 'Pronome demonstrativo', 'Pronome indefinido', 'Pronome relativo', 'Pronome interrogativo'],
        'Artigo' => ['Artigo definido', 'Artigo indefinido'],
        'Numeral' => ['Numeral cardinal', 'Numeral ordinal', 'Numeral multiplicativo', 'Numeral fracionário', 'Numeral coletivo'],
        'Advérbio' => ['Advérbio de modo', 'Advérbio de tempo', 'Advérbio de lugar', 'Advérbio de intensidade', 'Advérbio de afirmação', 'Advérbio de negação', 'Advérbio de dúvida', 'Advérbio relativo', 'Advérbio interrogativo', 'Advérbio palavra denotativa'],
        'Conjunção' => ['Conjunção coordenativa aditiva', 'Conjunção coordenativa adversativa', 'Conjunção coordenativa alternativa', 'Conjunção coordenativa conclusiva', 'Conjunção coordenativa explicativa',
            'Conjunção subordinativa causal', 'Conjunção subordinativa comparativa', 'Conjunção subordinativa concessiva', 'Conjunção subordinativa condicional', 'Conjunção subordinativa conformativa', 'Conjunção subordinativa consecutiva', 'Conjunção subordinativa final', 'Conjunção subordinativa integrante', 'Conjunção subordinativa proporcional', 'Conjunção subordinativa temporal'],
        'Outras' => ['Preposição', 'Interjeição'],
    ];

    /** @return array<string,string[]> */
    public static function flexoes(): array
    {
        $nom = ['masculino singular', 'masculino plural', 'feminino singular', 'feminino plural', 'invariável singular', 'invariável plural'];
        $pes = ['1ª pessoa singular', '2ª pessoa singular', '3ª pessoa singular', '1ª pessoa plural', '2ª pessoa plural', '3ª pessoa plural'];
        $r = ['Substantivo' => array_map(fn ($x) => "Substantivo $x", array_slice($nom, 0, 4)), 'Adjetivo' => array_map(fn ($x) => "Adjetivo $x", $nom),
            'Verbo: formas nominais' => ['Verbo infinitivo', ...array_map(fn ($x) => "Verbo infinitivo pessoal $x", $pes), 'Verbo gerúndio', ...array_map(fn ($x) => "Verbo particípio $x", array_slice($nom, 0, 4))]];
        $r['Substantivo'][] = 'Substantivo - gênero indeterminado singular';
        $r['Substantivo'][] = 'Substantivo - gênero indeterminado plural';
        $r['Substantivo'][] = 'Substantivo - gênero indeterminado invariável';
        foreach (['indicativo presente', 'indicativo pretérito perfeito', 'indicativo pretérito imperfeito', 'indicativo pretérito mais-que-perfeito', 'indicativo futuro do presente', 'indicativo futuro do pretérito',
            'subjuntivo presente', 'subjuntivo pretérito imperfeito', 'subjuntivo futuro'] as $t) {
            $r["Verbo: $t"] = array_map(fn ($p) => "Verbo $t $p", $pes);
        }
        $r['Verbo: imperativo'] = ['Verbo imperativo singular', 'Verbo imperativo plural'];

        return $r;
    }
}
