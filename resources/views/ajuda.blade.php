@extends('layouts.app') @section('titulo', 'Ajuda') @section('descricao', 'Como consultar o DELPo e como cadastrar obras, palavras, datas e etimologias.')
@section('content')
<h1>Ajuda</h1><p class="intro">Consultar é livre. Para cadastrar, é preciso entrar com a Senha Única da USP e ter nível de Pesquisador.</p>
<div class="lado"><div>

<section class="cartao" id="cadastrar"><h2>Cadastrar: por onde começo?</h2>
<div class="rola"><table><thead><tr><th>Quero</th><th>Vá em</th></tr></thead><tbody>
<tr><td>Pôr um texto antigo no sistema</td><td><a href="#obra">Cadastrar uma obra</a></td></tr>
<tr><td>Registrar que uma palavra aparece num texto que já está aqui</td><td><a href="#ficha">Datar uma palavra</a></td></tr>
<tr><td>Registrar uma palavra vista num livro que não está aqui</td><td><a href="#avulsa">Datar sem ter o texto completo</a></td></tr>
<tr><td>Criar uma palavra nova no dicionário</td><td><a href="#ficha">Datar uma palavra</a>: o lema é criado junto</td></tr>
<tr><td>Escrever ou corrigir etimologia e definição</td><td><a href="#editar">Corrigir um verbete</a></td></tr>
<tr><td>Cadastrar uma raiz latina, grega…</td><td><a href="#origem">Cadastrar uma origem</a></td></tr>
<tr><td>Conferir o que veio do sistema antigo</td><td><a href="#pendencias">Resolver pendências</a></td></tr></tbody></table></div>
<h3 style="margin-top:18px">Antes de tudo: acesso</h3><ol class="passos"><li>Clique em <b>Entrar</b>, no alto da página, e use sua Senha Única.</li><li>No primeiro acesso você entra como <b>Registrado</b>, que só consulta. Peça à coordenação para mudar seu nível para <b>Pesquisador</b>.</li><li>Depois disso, seu nome no menu mostra <b>Área de trabalho</b>, <b>Nova ficha</b> e <b>Nova obra</b>.</li></ol></section>

<section class="cartao" id="obra"><h2>Cadastrar uma obra</h2><p>Obra é qualquer texto com data: carta, lei, notícia, romance, dicionário.</p>
<ol class="passos"><li>No menu com seu nome, clique em <b>Nova obra</b>.</li>
<li>Preencha o <b>título</b> e a <b>data em que o texto foi escrito</b>. Pode ser só o ano (<code>1712</code>). Essa data vai valer para todas as palavras do texto, então confira.</li>
<li>Escreva os <b>autores</b>, um por linha. Se não tem certeza, acrescente <code>(?)</code> depois do nome.</li>
<li><b>Cole o texto</b> ou envie um arquivo .txt. Mantenha a grafia original. Não corrija nada.</li>
<li>Deixe marcado <b>Passar no Moedor</b> e clique em <b>Gravar obra</b>. O sistema mostra as palavras que valem uma data nova.</li></ol>
<p><b>Se o texto tem trechos em latim, palavras coladas ou quebradas</b>, use estas marcas antes de gravar:</p>@include('partes.marcas')
<p class="peq fraco" style="margin-top:10px">Depois que houver palavras datadas, o texto não pode mais ser trocado, só aumentado. Assim nenhuma data se perde.</p></section>

<section class="cartao" id="moagem"><h2>Trabalhar a lista do Moedor</h2><p>O Moedor não grava datas sozinho: ele sugere, você decide.</p>
<ol class="passos"><li>Abra <b>Corpus → Moagens</b> e escolha a obra.</li><li>Comece pela aba <b>Possível retrodatação</b>: são as palavras que o texto mostra mais antigas do que se sabia.</li><li>Leia o trecho. Se a palavra é mesmo aquela, clique em <b>Datar</b> e preencha a ficha. Se não interessa, clique em <b>Dispensar</b>.</li><li>Ao gravar, você volta para a lista e a palavra sai dos pendentes.</li></ol>
<p>Em <b>Palavra não reconhecida</b> há palavras novas, mas também erros de digitação. Confira no original antes de criar um lema.</p></section>

<section class="cartao" id="ficha"><h2>Datar uma palavra (fazer a ficha)</h2><p>A ficha diz: “esta palavra, com este significado, aparece neste trecho”. A data vem da obra.</p>
<ol class="passos"><li><b>Ache a palavra no texto.</b> Há três caminhos: a lista do Moedor, o <a href="{{ route('concordanciador') }}">Concordanciador</a> ou a leitura da obra. Em todos há um botão <b>datar</b>. Na leitura, selecione a palavra com o mouse antes de clicar.</li>
<li><b>Lema.</b> É a forma de dicionário em grafia atual: para <i>fizeraõ</i>, o lema é <i>fazer</i>. Clique em uma sugestão ou digite e escolha da lista. Só escreva um lema novo se ele não aparecer.</li>
<li><b>Significado.</b> Se uma das acepções já serve, escolha. Se não, deixe em “Criar nova acepção” e preencha definição, etimologia e classes.</li>
<li><b>Flexão.</b> Escolha ou crie: grafia atual (<i>fizeram</i>) e classificação (<i>Verbo indicativo pretérito perfeito 3ª pessoa plural</i>). Pode ficar em branco.</li>
<li><b>Quem fez.</b> Seu nome já vem preenchido. Troque se estiver lançando o trabalho de outra pessoa.</li>
<li>Clique em <b>Gravar ficha</b>. Se o texto for mais antigo que a data conhecida, a primeira atestação do verbete muda na hora.</li></ol>
<div class="dica"><b>É uma abreviatura?</b> Marque “uma abreviatura” no passo 1 e escreva por extenso. Não precisa de lema.</div></section>

<section class="cartao" id="avulsa"><h2>Datar sem ter o texto completo</h2><ol class="passos"><li>Veja se a obra já existe em <a href="{{ route('obras') }}">Obras</a>. Se não, cadastre com título, data e autor, <b>sem colar texto</b>.</li><li>No menu, clique em <b>Nova ficha</b>, escolha a obra e digite a frase em que a palavra aparece.</li><li>Siga a ficha normalmente.</li></ol></section>

<section class="cartao" id="etimologia"><h2>Como escrever a etimologia</h2><p>Use a notação do DELPo. O sistema a lê e, a partir dela, liga a palavra à base, ao afixo e à língua de origem.</p>
<div class="rola"><table><thead><tr><th>Situação</th><th>Escreva</th></tr></thead><tbody><tr><td>Veio direto de outra língua</td><td><code>lat manus</code> · <code>ár az-zayt</code> · <code>tupi ywa-wasú</code></td></tr><tr><td>Derivada com afixo</td><td><code>der de abacate+eiro</code></td></tr><tr><td>Derivada de base estrangeira</td><td><code>der do lat suber+oso</code></td></tr><tr><td>Prefixo e sufixo juntos</td><td><code>der de a+babado+ar</code></td></tr><tr><td>Composta</td><td><code>voc comp de guarda+chuva</code></td></tr><tr><td>Derivação regressiva</td><td><code>der regr de abafar</code></td></tr><tr><td>Forma reconstruída</td><td><code>lat vulg *abbassiare</code></td></tr><tr><td>Passou por outra língua</td><td><code>gr anabaptistēs, via fr anabaptiste</code></td></tr><tr><td>Paralelo em outra língua</td><td><code>der de oncologia+ico, como ingl oncologic</code></td></tr></tbody></table></div>
<p style="margin-top:10px">Todas as abreviaturas estão no <a href="{{ route('glossario') }}">glossário</a>. Um comentário longo também é aceito, mas não gera as ligações automáticas.</p></section>

<section class="cartao" id="editar"><h2>Corrigir um verbete</h2><ul><li><b>Definição, etimologia ou classe:</b> abra o verbete e clique em <b>Editar</b> ao lado da acepção. A versão anterior fica guardada no histórico.</li><li><b>Uma forma ligada à palavra errada:</b> na tabela “Formas encontradas nos textos”, clique em <b>Corrigir</b>.</li><li><b>Acepção no lema errado:</b> em Editar, troque o campo <b>Lema</b>. As formas datadas vão junto.</li><li><b>Grafia do lema:</b> use <b>Editar o lema</b>, na coluna da direita.</li><li><b>Excluir:</b> só moderadores.</li></ul></section>

<section class="cartao" id="origem"><h2>Cadastrar uma origem (raiz)</h2><ol class="passos"><li>Vá em <b>Área de trabalho → Origens</b> e clique em <b>Novo registro</b>.</li><li>Se a raiz tem origem mais remota, cadastre primeiro a remota, marcando <b>É origem remota</b> (<code>*SÉH₂UL-</code>, indoeuropeu).</li><li>Cadastre a origem comum (<code>SOL-</code>, latim) e indique de qual remota ela vem.</li><li>Ligue às palavras: abra o verbete, clique em <b>Editar</b> na acepção e marque a raiz.</li></ol></section>

<section class="cartao" id="pendencias"><h2>Resolver pendências</h2><p>Algumas ligações do sistema antigo se perderam e foram refeitas por comparação automática. Em <b>Área de trabalho → Pendências</b>, leia o trecho e clique em <b>Está certo</b> ou <b>Corrigir</b>. As datas e os trechos são originais; o que se confere é a que palavra eles pertencem.</p></section>

<section class="cartao" id="paginas"><h2>Editar as páginas do site</h2><p>Equipe, Projeto, Bibliografia e as outras páginas do menu Sobre podem ser editadas por moderadores.</p>
<ol class="passos"><li>Abra a página e clique em <b>Editar esta página</b>, acima do texto. Para criar outra, clique em <b>Nova página</b>.</li><li>Escreva como num editor de texto. Para um link, marque o trecho e clique em <b>Link</b>.</li><li>Deixe <b>Publicada</b> desmarcada se ainda for rascunho e clique em <b>Gravar</b>.</li><li>Para mudar a ordem do menu, clique em <b>Organizar páginas</b> e use as setas.</li></ol>
<p>Errou? Em <b>Versões anteriores</b>, no fim da edição, escolha a versão boa e grave.</p></section>

<section class="cartao" id="historico"><h2>Saber quem mudou o quê</h2><p>O <b>Histórico</b>, no menu com seu nome, lista tudo o que foi inserido, alterado ou apagado, com o antes e o depois. No verbete, <b>Histórico desta palavra</b> mostra só o que diz respeito a ela.</p></section>

<section class="cartao" id="consultar"><h2>Consultar</h2><div class="rola"><table><thead><tr><th>Quero saber</th><th>Use</th></tr></thead><tbody>
<tr><td>A origem e a idade de uma palavra</td><td>A caixa de busca do início. Aceita grafia antiga e flexões.</td></tr>
<tr><td>Palavras com certo final, começo ou significado</td><td><a href="{{ route('busca.avancada') }}">Busca avançada</a>. <code>*eiro</code> acha tudo que termina em -eiro.</td></tr>
<tr><td>Palavras vindas do tupi, do árabe…</td><td><a href="{{ route('origens') }}">Origens</a></td></tr>
<tr><td>Como uma palavra era usada</td><td><a href="{{ route('concordanciador') }}">Concordanciador</a>. <code>@fazer</code> junta todas as formas do verbo.</td></tr>
<tr><td>Se uma palavra ficou mais ou menos comum</td><td><a href="{{ route('ngram') }}">N-Gram</a></td></tr>
<tr><td>Se meu texto tem palavras mais antigas do que se sabe</td><td><a href="{{ route('moedor') }}">Moedor</a>. Nada é gravado.</td></tr>
<tr><td>Como uma palavra latina chegaria ao português</td><td><a href="{{ route('metaplasmador') }}">Metaplasmador</a></td></tr>
<tr><td>A grafia atual de uma palavra antiga</td><td><a href="{{ route('ortografia') }}">Grafia antiga e flexões</a></td></tr></tbody></table></div></section>

<section class="cartao" id="dados"><h2>De onde vêm os dados</h2><ul><li><b>Datas:</b> do texto mais antigo do corpus em que a palavra foi fichada. Não são a data de nascimento da palavra na língua.</li><li><b>Etimologias:</b> do levantamento do NEHiLP, com cerca de 139 mil entradas provisórias, e das fichas feitas pela equipe.</li><li><b>Frequências:</b> contagem de palavras nos textos do corpus. Períodos com pouco texto são pouco confiáveis.</li><li><b>Língua de origem, processo e afixos:</b> lidos automaticamente da notação da etimologia.</li></ul></section>
</div>
<aside class="cartao sumario"><h3>Cadastrar</h3><ul><li><a href="#cadastrar">Por onde começo</a></li><li><a href="#obra">Cadastrar uma obra</a></li><li><a href="#moagem">Trabalhar a lista do Moedor</a></li><li><a href="#ficha">Datar uma palavra</a></li><li><a href="#avulsa">Datar sem o texto completo</a></li><li><a href="#etimologia">Escrever a etimologia</a></li><li><a href="#editar">Corrigir um verbete</a></li><li><a href="#origem">Cadastrar uma origem</a></li><li><a href="#pendencias">Resolver pendências</a></li><li><a href="#paginas">Editar as páginas do site</a></li><li><a href="#historico">Saber quem mudou o quê</a></li></ul><h3 style="margin-top:14px">Consultar</h3><ul><li><a href="#consultar">O que usar para quê</a></li><li><a href="#dados">De onde vêm os dados</a></li></ul></aside></div>
@endsection
