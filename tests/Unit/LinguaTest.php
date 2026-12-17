<?php

namespace Tests\Unit;

use App\Models\Historico;
use App\Support\Corpus;
use App\Support\Etimologia;
use App\Support\Grafia;
use App\Support\Texto;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Regras de grafia, notação etimológica, datas e marcas do corpus. Não usa banco. */
class LinguaTest extends TestCase
{
    #[DataProvider('grafias')]
    public function test_grafia_antiga_e_atual_tem_o_mesmo_esqueleto(string $antiga, string $atual): void
    {
        $this->assertSame(Grafia::esqueleto($atual), Grafia::esqueleto($antiga));
    }

    public static function grafias(): array
    {
        return [['pharmacia', 'farmácia'], ['naçaõ', 'nação'], ['ella', 'ela'], ['theatro', 'teatro'], ['elle', 'ele']];
    }

    public function test_datas(): void
    {
        // só o ano: guarda o último dia, para não passar na frente de quem tem data exata
        $this->assertSame('1712-12-31', Texto::lerData('1712'));
        $this->assertSame('1922-05-15', Texto::lerData('15/05/1922'));
        $this->assertNull(Texto::lerData('ontem'));
        $this->assertSame('15/05/1922', Texto::data('1922-05-15'));
        $this->assertSame('1712', Texto::data('1712-12-31'));
    }

    public function test_html_perigoso_e_removido(): void
    {
        $h = Texto::html('<i onclick="x()">manus</i><script>alert(1)</script><img src=x onerror=alert(1)>');
        $this->assertStringContainsString('manus', $h);
        foreach (['onclick', '<script', 'onerror'] as $x) {
            $this->assertStringNotContainsString($x, $h);
        }
    }

    public function test_marcas_do_corpus(): void
    {
        $h = Corpus::exibir('Veyo da_casa a=inda <script>x</script> [[ora pro nobis]]', 'casa');
        $this->assertStringContainsString('ainda', $h);
        $this->assertStringContainsString('da ', $h);
        $this->assertStringNotContainsString('<script', $h);
        $this->assertStringNotContainsString('[[', $h);
    }

    public function test_etimologia(): void
    {
        $e = Etimologia::exibir('der de abacate+eiro');
        $this->assertStringContainsString('abacate', $e);
    }

    public function test_historico_separa_o_trecho_que_mudou(): void
    {
        $d = fn ($a, $b) => Historico::diferenca($a, $b);
        $this->assertSame(['um ', 'dois', 'três', ' fim'], $d('um dois fim', 'um três fim'));
        $this->assertSame(['', null, 'x', ''], $d(null, 'x'));
        $this->assertSame(['', 'ação', 'açúcar', ' é'], $d('ação é', 'açúcar é'));
        foreach ([['a b', 'a b c'], ['a a', 'a a a'], ['x', 'x'], ['', 'a b'], ['a b c', 'c']] as [$a, $b]) {
            [$ini, $x, $y, $fim] = $d($a, $b);
            $this->assertSame([$a, $b], [$ini.$x.$fim, $ini.$y.$fim]);
        }
        [, $x, $y] = $d('<p>Um&nbsp;dois</p><p>três</p>', "<p>Um dois</p>\r\n<p>três</p>\n<p>novo</p>");
        $this->assertSame(['', 'novo'], [trim($x), trim(strip_tags($y))]);
    }
}
