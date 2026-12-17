<?php

namespace App\Console\Commands;

use App\Services\Indexador;
use Illuminate\Console\Command;

class Reindexar extends Command
{
    protected $signature = 'delpo:reindexar {--so= : grafias, corpus, etimologias ou contagens}';

    protected $description = 'Recalcula tudo o que é derivado: chaves de busca, palavras do corpus, análise das etimologias, datas e contagens';

    public function handle(Indexador $ix): int
    {
        foreach (['grafias', 'corpus', 'etimologias', 'contagens'] as $passo) {
            if ($this->option('so') && $this->option('so') !== $passo) {
                continue;
            }
            $t = microtime(true);
            $this->output->write($passo.'… ');
            $n = $ix->$passo();
            $this->info($n.' ('.round(microtime(true) - $t, 1).'s)');
        }

        return self::SUCCESS;
    }
}
