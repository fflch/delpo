# DELPo

Dicionário Etimológico da Língua Portuguesa, do NEHiLP/USP. Reúne etimologias, a primeira data de uso de cada palavra e os textos que provam essas datas.

- **Consulta, análises e marcações são públicas.** Só inserir e editar dados exige Senha Única e nível Pesquisador.
- **Todos os dados ficam no banco.** Nada é gravado em `storage/app`; `storage` guarda só logs e views compiladas.
- A página `/ajuda` ensina a consultar e a cadastrar.

## Colocar em produção

Requer PHP 8.3+, MariaDB 11 e um servidor web apontado para `public/`. Não há etapa de build de CSS ou JS.

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env          # ajuste conforme a tabela abaixo
php artisan key:generate

php artisan migrate --force

php artisan config:cache && php artisan route:cache && php artisan view:cache
```

| Variável | Em produção |
|---|---|
| `APP_ENV`, `APP_DEBUG` | `production`, `false` |
| `APP_URL` | endereço público, com `https://` |
| `SESSION_SECURE_COOKIE` | `true` |
| `DB_*` | dados do banco |
| `SENHAUNICA_KEY`, `SENHAUNICA_SECRET`, `SENHAUNICA_CALLBACK_ID` | fornecidos pela USP; o callback é `APP_URL/callback` |
| `SENHAUNICA_DEV` | apague a linha |
| `SENHAUNICA_ADMINS` | números USP dos administradores |

Cada pessoa é criada no primeiro acesso como Registrado; um administrador ajusta o nível em **Área de trabalho → Usuários**.

## Desenvolvimento

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec delpo composer install
docker compose exec delpo php artisan key:generate
docker compose exec delpo php artisan migrate
```

Abra http://localhost:8000. Para entrar, acrescente `127.0.0.1 auth.local` ao `/etc/hosts` e use o usuário `111111` no simulador, com callback `http://localhost:8000/callback`.

Testes: `docker compose exec delpo vendor/bin/phpunit` (usam SQLite em memória, não tocam no banco).

## Níveis

| Nível | Pode |
|---|---|
| 1 Registrado | consultar |
| 2 Autorizado | + ler obras com texto reservado |
| 3 Pesquisador | + inserir obras, fazer fichas, editar verbetes |
| 4 Moderador | + excluir, editar listas e páginas |
| 5 Administrador | + definir níveis e exportar a base |

## Onde está cada coisa

| Parte | Arquivo |
|---|---|
| Grafia antiga → atual | `app/Support/Grafia.php` |
| Leitura da notação etimológica | `app/Support/Etimologia.php` |
| Marcas do corpus | `app/Support/Corpus.php` |
| Moedor (retrodatações) | `app/Services/Moedor.php` |
| Frequências e N-Gram | `app/Services/Frequencia.php` |
| Índices e contagens | `app/Services/Indexador.php` |
| Metaplasmador | `public/js/metaplasmador.js`, regras em `public/regras/` |

`php artisan delpo:reindexar` refaz índices, frequências, datas e a leitura das etimologias (cerca de 1 minuto). Rode se alterar dados direto no banco ou mudar as regras de grafia.
