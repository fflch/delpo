/*
 * Metaplasmador: simula a evolução de uma palavra latina até o português.
 * Motor de regras (cadeia, regra, sílabas) de Marcelo Li Koga, do sistema antigo; interface refeita.
 * As regras ficam em /regras/*.txt e podem ser alteradas na própria tela para experimentar.
 */
(() => {
var _conjuntos = {}, _passos = [];
// Classe Cadeia
function Cadeia(silabas) {
    this.str = Cadeia.EMPTY_CHAR;
    this.silabaTonicaIdx = -1;
    if (silabas != undefined) {
        for (var i=0; i < silabas.length; i++) {
            this.str += silabas[i];
            if (silabas[i].tonica) {
                this.silabaTonicaIdx = i;
            }
            if (i < silabas.length - 1) {
                this.str += Cadeia.SILABA_CHAR;
            }
        }
    }
    this.str += Cadeia.EMPTY_CHAR;
    this.index = 0;
}

Cadeia.EMPTY_CHAR = '#';
Cadeia.SILABA_CHAR = '-';
Cadeia.SILABA_CHAR2 = '$';
Cadeia.TONICA_CHAR = '\u02c8';

/**
 * Dado o indice de um caractere, retorna o indice da sílaba que contém esse caractere.
 * @param charIdx
 */
Cadeia.prototype.encontrarSilabaIdx = function(charIdx) {
        var silabaIdx = 0;
        for (var i = 0; i <= charIdx && i < this.str.length; i++) {
            if (this.str[i] == Cadeia.SILABA_CHAR) {
                silabaIdx++;
            }
        }

        return silabaIdx;
}

// Retorna string completa, com #,$ e '
Cadeia.prototype.toFullString = function() {
    var silabas = this.str.replace(new RegExp(Cadeia.EMPTY_CHAR, 'gi'), '').split(Cadeia.SILABA_CHAR);
    silabas[this.silabaTonicaIdx] = Cadeia.TONICA_CHAR + silabas[this.silabaTonicaIdx];
    return Cadeia.EMPTY_CHAR + silabas.join(Cadeia.SILABA_CHAR2) + Cadeia.EMPTY_CHAR;
}

// Imprime palavra limpa, sem nenhum caractere especial
Cadeia.prototype.imprimir = function() {
    return this.str.replace(new RegExp('[#-]', 'gi'),'');
}

// Retorna string com tonica, mas sem # e $
Cadeia.prototype.toString = function() {
    return this.toFullString().replace(new RegExp('[#-$]', 'gi'),'');
};

Cadeia.prototype.equals = function(other) {
    return this.str == other.str;
}




// Classe Regra
function Regra(origem, destino) {

    // Inicialização dos mebros da classe
    this.origem = origem;
    this.patternCore = '';
    this.tonicidade = Regra.TIPOS.QUALQUER;
    // Verifica se origem tem mais símbolos $ que destino. Se sim, a regra diminui o múmero de sílabas.
    var findSilabaChar = new RegExp('\\' + Regra.SILABA_CHAR,'g');
    this.variacaoSilabica =  (destino.match(findSilabaChar) || []).length - (origem.match(findSilabaChar) || []).length;

    var pattern = '';

    // Parse da regra
    for (var i = 0; i < this.origem.length; i++) {
        var char = this.origem[i];

        switch(char) {
            // Conjuntos
            case Regra.CJ_START:
                if (typeof _conjuntos !== 'undefined') {
                    var cjIdx = i;
                    var cjIdx2 = cjIdx + this.origem.substr(cjIdx).search(Regra.CJ_END);
                    var cjNome = this.origem.slice(cjIdx + 1, cjIdx2);
                    var cj = _conjuntos[cjNome];
                    var cjRegex = '' + cj;
                    cjRegex = cjRegex.replace(new RegExp(',', 'g'), '');
                    pattern += '[' + cjRegex + ']';
                    i = cjIdx2; // Avança i
                }
                break;
            // Tonicidade
            case Regra.ATONA:
                this.tonicidade = Regra.TIPOS.ATONA;
                break;
            case Regra.TONICA:
            case Regra.TONICA2:
                this.tonicidade = Regra.TIPOS.TONICA;
                break;
            case Regra.PRETONICA:
                if (i+1 < this.origem.length) {
                    var nextChar = this.origem[i+1];
                    if (nextChar == Regra.IMEDIATA) {
                        this.tonicidade = Regra.TIPOS.PRETONICAIMEDIATA;
                        i = i + 1;
                    } else if (nextChar == Regra.PRETONICA) {
                        this.tonicidade = Regra.TIPOS.PRETONICANAOIMEDIATA;
                        i = i + 1;
                    } else {
                      this.tonicidade = Regra.TIPOS.PRETONICA;
                    }

                } else {
                    this.tonicidade = Regra.TIPOS.PRETONICA;
                }
                break;
            case Regra.POSTONICA:
                if (i+1 < this.origem.length) {
                    var nextChar = this.origem[i+1];
                    if (nextChar == Regra.IMEDIATA) {
                        this.tonicidade = Regra.TIPOS.POSTONICAIMEDIATA;
                        i = i + 1;
                    } else if (nextChar == Regra.POSTONICA) {
                        this.tonicidade = Regra.TIPOS.POSTONICANAOIMEDIATA;
                        i = i + 1;
                    } else {
                        this.tonicidade = Regra.TIPOS.POSTONICA;
                    }
                } else {
                    this.tonicidade = Regra.TIPOS.POSTONICA;
                }
                break;
            case Regra.ANY_QTY_CHAR:
            case Regra.ONE_MORE_CHAR:
                pattern += char;
                break;
            case Regra.SILABA_CHAR:
                pattern += Cadeia.SILABA_CHAR; // Trocar caracter pq $ dá probblema na regex
                this.patternCore += Cadeia.SILABA_CHAR;
                break;
            case Regra.EMPTY_CHAR:
                pattern += char;
                break;
            default:
                pattern += char;
                this.patternCore += char;
        }
    }

    this.regex = new RegExp(pattern, 'i');
    // Destino
    this.destino = destino.replace(findSilabaChar, Cadeia.SILABA_CHAR); // Troca o símbolo de separação de sílabas
    this.destino = this.destino.replace(Regra.EMPTY_CHAR, ''); // Limpa caracteres não permitidos do destino
}

Regra.EMPTY_CHAR = '#';
Regra.SILABA_CHAR = '$';
Regra.CJ_START = '\{';
Regra.CJ_END   = '\}';
Regra.ANY_QTY_CHAR = '*';
Regra.ONE_MORE_CHAR = '+';
Regra.TONICA = '\u02c8';
Regra.TONICA2 = '\'';
Regra.ATONA = 'º';
Regra.PRETONICA = '-';
Regra.POSTONICA = '=';
Regra.IMEDIATA = '!';
Regra.PRETONICAIMEDIATA = '-!';
Regra.POSTONICAIMEDIATA = '=!';
Regra.PRETONICANAOIMEDIATA = '--';
Regra.POSTONICANAOIMEDIATA = '==';

Regra.regexV = new RegExp('(a|e|i|o|u|ë|ɛ|ï|ɪ|ö|ɔ|ʊ)', 'gi');

Regra.TIPOS = {
    QUALQUER: 0,
    ATONA: 1,
    PRETONICA: 2,
    POSTONICA: 3,
    PRETONICAIMEDIATA: 4,
    POSTONICAIMEDIATA: 5,
    PRETONICANAOIMEDIATA: 6,
    POSTONICANAOIMEDIATA: 7
}

Regra.prototype.checarTonicidade = function (input, silabaIdx) {

    var ehAplicavel = false;
    switch(this.tonicidade) {
        case Regra.TIPOS.QUALQUER:
            ehAplicavel = true;
            break;
        case Regra.TIPOS.ATONA:
            ehAplicavel = (silabaIdx != input.silabaTonicaIdx);
            break;
        case Regra.TIPOS.TONICA:
            ehAplicavel = (silabaIdx == input.silabaTonicaIdx);
            break;
        case Regra.TIPOS.PRETONICA:
            ehAplicavel = (silabaIdx < input.silabaTonicaIdx);
            break;
        case Regra.TIPOS.POSTONICA:
            ehAplicavel = (silabaIdx > input.silabaTonicaIdx);
            break;
        case Regra.TIPOS.PRETONICAIMEDIATA:
            ehAplicavel = (silabaIdx + 1 == input.silabaTonicaIdx);
            break;
        case Regra.TIPOS.POSTONICAIMEDIATA:
            ehAplicavel = (silabaIdx - 1 == input.silabaTonicaIdx);
            break;
        case Regra.TIPOS.PRETONICANAOIMEDIATA:
            ehAplicavel = (silabaIdx + 1 < input.silabaTonicaIdx);
            break;
        case Regra.TIPOS.POSTONICANAOIMEDIATA:
            ehAplicavel = (silabaIdx - 1 > input.silabaTonicaIdx);
            break;
        default:
            ehAplicavel = true;
    }

    return ehAplicavel;
}

Regra.prototype.aplicar = function (input) {

    // Substituição
    var inputLeft = input.str; // input a ser lido
    var strOutput ='';
    var regexIdx = input.str.search(this.regex);
    var numMudancas = 0;
    var silabaTonicaIdx = input.silabaTonicaIdx;
    //var cadeiaIdx = input.index;
    while (regexIdx >= 0 && numMudancas < input.str.length) { // Verifica se essa regra se aplica ou não
        strOutput += inputLeft.substring(0, regexIdx); // output recebe inicio do input que não foi modificado
        var strMatch = inputLeft.match(this.regex)[0]; // pega trecho do input que interessa
        var coreIdx = strMatch.search(this.patternCore); // pega indice do core (ATENCAO: aqui dá erro se prefixo contiver o core)
        var silabaIdx = input.encontrarSilabaIdx(strOutput.length + coreIdx);
        strMatch = strMatch.slice(0, coreIdx + this.patternCore.length); // Corta contexto (sufixo) fora
        if (/*strOutput.length + coreIdx >= cadeiaIdx && */this.checarTonicidade(input, silabaIdx)) {
            strOutput += strMatch.replace(this.patternCore, this.destino); // realiza a substituição na string
            if (this.variacaoSilabica != 0 && silabaIdx < silabaTonicaIdx) { // Tem regras que mudma o número de sílabas
                silabaTonicaIdx = silabaTonicaIdx + this.variacaoSilabica;
            }
            if (this.variacaoSilabica > 0 && silabaIdx == silabaTonicaIdx) { // Caso em que há criação de novas sílabas, modificando a própria sílaba tônica
                // TODO - está apenas deixando a tonica pra frente, necessário lógica melhor.
                silabaTonicaIdx = silabaTonicaIdx + this.variacaoSilabica;
            }

            //cadeiaIdx = strOutput.length + coreIdx; // atualiza cadeiaIdx com length do que foi mudado
            numMudancas++;
        } else {
            strOutput += strMatch; // Não realiza substituição.
        }
        inputLeft = inputLeft.substr(regexIdx + strMatch.length); // atualiza input a ser lido
        regexIdx = inputLeft.search(this.regex); // procura se existem mais aplicações para a regra
    }
    if (numMudancas == input.str.length) {
        console.error("LOOP INFINITO!! Regra: " + this.toString() + " Input: " + input);
    }
    strOutput += inputLeft; // output recebe restante do input

    var output = new Cadeia();
    output.str = strOutput;
    output.silabaTonicaIdx = silabaTonicaIdx;

    if (numMudancas > 0) {
        {
            _passos.push([input.toFullString(), output.toFullString(), this.toString()]);
        }
    }
    return output;

};

// Override
Regra.prototype.toString = function() {
    return this.origem + " > " + this.destino;
};


// Classe Regra Ambigua
function RegraAmbigua(regras) {
    this.regras = regras; // Array de regras
}

// Retorna um array de saídas caso exista mais de uma saída
RegraAmbigua.prototype.aplicar = function (input) {

    var outputs = [];
    for (var i = 0; i < this.regras.length; i++) {
        outputs[i] = (this.regras[i].aplicar(input));
    }
    // Elimina duplicatas
    var uniqueOutputs = outputs.filter(function(item, pos, array) {
        for (var i = pos + 1; i < array.length; i++) {
            if (item.equals(array[i])) {
                return false;
            }
        }
        return true;
    });

    return uniqueOutputs.length > 1 ? uniqueOutputs : uniqueOutputs[0];
};


/**
 * Created by MLK on 25/01/2015.
 */

function Silaba(str) {
    this.str = str;
    this.tonica = false;
}

Silaba.prototype.toString = function() {
    return this.str;
};

var Silabas = {};

Silabas.acentoTonico = '\u02c8';
Silabas.regexV = new RegExp('(ae|oe|au|æ|œ|a|e|i|o|u|y|ā|ă|ē|ĕ|ī|ĭ|ō|ŏ|ū|ŭ)', 'gi');
Silabas.regexC = new RegExp('(b|c|d|f|g|k|l|m|n|p|q|r|s|t|x|z)', 'gi'); // Retirei o h dessa lista, pois em EncontrarTonica, encontros como ch e ph o h não conta como consoante.
Silabas.regexCC = new RegExp('(pl|pr|bl|br|tl|tr|dl|dr|cl|cr|gl|gr|ph|ch|th|rh|ps)', 'gi');
Silabas.regexMacron = new RegExp('(ā|ē|ī|ō|ū)', 'gi'); // Vogais longas
Silabas.regexBraquia = new RegExp('(ă|ĕ|ĭ|ŏ|ŭ)', 'gi'); // Vogais breves

Silabas.separar = function(input) {
    var silabas = [];

    var partes = input.split(Silabas.regexV);
    // As vogais estão nos indices ímpares sempre.

    if (partes.length <= 2) {
        silabas.push(input);
    } else {
        var silabaAnterior = partes[0] + partes[1];
        var quGuJaJuntados = false;
        for (var i = 2; i < partes.length; i = i + 2) {


            if (i >= partes.length - 1) { // ùltima sílaba
                silabas.push(silabaAnterior + partes[i]);
                break;
            }

            // # Regra 5 - QU e GU contam como consoante
            if (!quGuJaJuntados && silabaAnterior.search(new RegExp('(gu|qu)', 'gi')) > -1 && partes[i].length == 0) {
                silabaAnterior += partes[i] + partes[i + 1];
                quGuJaJuntados = true;
            } else {
                var consoantes = partes[i];
                if (consoantes.length <= 1) {
                    silabas.push(silabaAnterior);
                    quGuJaJuntados = false;
                    silabaAnterior = partes[i] + partes[i + 1];
                } else {
                    // Regra #4 - P,B,T,D,C,G seguidos de L ou R não se separam e vão com a vogal seguinte.
                    var idxCorte = consoantes.search(Silabas.regexCC);
                    if (idxCorte < 0) {
                        // Regra #3 Quando 2+ consoantes apoiam-se entre 2 vogais, a uiltima vai com a 2a vogal
                        idxCorte = consoantes.length - 1;
                    }

                    var c1 = consoantes.substr(0,idxCorte);
                    var c2 = consoantes.substr(idxCorte);

                    silabas.push(silabaAnterior + c1);
                    quGuJaJuntados = false;
                    silabaAnterior = c2 + partes[i+1];
                }
            }
        }
    }

    return silabas;
}

/**
 * Input: array de string, cada um contendo uma silaba.
 * Output: array de Silaba, uma delas com a propriedade tonica=true
 **/
Silabas.encontrarTonica = function(silabas) {

    // Transformando em objetos Silaba
    for (var i = 0; i < silabas.length; i++) {
        silabas[i] = new Silaba(silabas[i]);
    }

    if(silabas.length < 1) {
        return silabas;
    }
    if (silabas.length <= 2) {
        silabas[0].tonica = true;
    } else {
        var penultima = silabas[silabas.length - 2].str;
        if (penultima.search(Silabas.regexMacron) > -1) { // Longas
            silabas[silabas.length - 2].tonica = true;
        } else {
            var fimPalavra = penultima.substr(penultima.search(Silabas.regexV) + 1) + silabas[silabas.length - 1].str;
            if (fimPalavra.length > 1 && fimPalavra.search(Silabas.regexC) == 0 && fimPalavra.substr(1).search(Silabas.regexC) == 0) { // Se é breve seguida de 2+ consoantes.
                silabas[silabas.length - 2].tonica = true;
            } else {
                silabas[silabas.length - 3].tonica = true;
            }
        }
    }

    return silabas;
}

function parseRegras(text) {
    var mapaRegras = {}; // key: origem da regra; value: array de regras
    var regexSpaces = new RegExp('[ \\[\\]\r\n]', 'g');
    var lines = text.split('\n')
    for (var j = 0; j < lines.length; j++) {
        var line = lines[j].replace(regexSpaces, ''); // Limpa caracteres inúteis da regra
        if (!line || 0 === line.length)
            continue;

        var parts = line.split('>'); // Trim spaces
        var novaRegra;
        if (parts.length == 2) {
            novaRegra = new Regra(parts[0], parts[1]);
        } else if (parts.length == 1) {
            novaRegra = new Regra(parts[0], '');
        }
        if (novaRegra.origem in mapaRegras) {
            mapaRegras[novaRegra.origem].push(novaRegra); // Adiciona no array
        } else {
            mapaRegras[novaRegra.origem] = [ novaRegra ]; // Cria o array
        }
    }
    var regras = [];
    for (var key in mapaRegras) {
        // Verifica se existem regras ambiguas
        if (mapaRegras[key].length > 1) {
            regras.push(new RegraAmbigua(mapaRegras[key]));
        } else {
            regras.push(mapaRegras[key][0]);
        }
    }
    return regras;
}

function transformar(regras, input) {
    var inputAtual = [ input ];
    for (var j = 0; j < regras.length; j++) {
        var auxInputAtual = [];
        for (var k = 0; k < inputAtual.length; k++) {
            var regraOutputs = regras[j].aplicar(inputAtual[k]);
            auxInputAtual = auxInputAtual.concat(regraOutputs);
        }
        inputAtual = auxInputAtual;
    }
    return inputAtual;
}

const $ = DELPO.$, esc = DELPO.esc;
const ARQ = ['conjuntos', 'ortografico-fonetico', 's0', 's1', 's2', 's3', 's4', 's5', 'fonetico-ortografico'];
const campo = a => document.getElementById('r-' + a);
const base = $('#metaplasmador').dataset.regras;
Promise.all(ARQ.map(a => fetch(base + '/' + a + '.txt').then(r => r.text()).then(t => campo(a).value = campo(a).defaultValue = t.replace(/^\uFEFF/, '').trim()))).then(() => { if ($('#latim').value) rodar(); });

function rodar() {
  const w = $('#latim').value.trim().toLowerCase(), saida = $('#saida');
  if (!w) return;
  try {
    _conjuntos = {}; _passos = [];
    for (const l of campo('conjuntos').value.split('\n')) { const p = l.replace(/[ {}\r]/g, '').split('='); if (p.length === 2) _conjuntos[p[0]] = p[1].split(','); }
    const regras = Object.fromEntries(ARQ.slice(1).map(a => [a, parseRegras(campo(a).value)]));
    const sil = Silabas.encontrarTonica(Silabas.separar(w)), entrada = new Cadeia(sil), det = [];
    const etapa = (nome, f) => { _passos = []; const r = f(); det.push([nome, _passos]); return r; };
    let vias = etapa('Ortografia → pronúncia', () => transformar(regras['ortografico-fonetico'], entrada)).map(c => [c]);
    for (let s = 0; s < 6; s++) vias = etapa('S' + s, () => vias.flatMap(v => transformar(regras['s' + s], v[v.length - 1]).map(c => [...v, c])));
    const vistas = new Map();
    etapa('Pronúncia → ortografia', () => vias.forEach(v => { const o = [...new Set(transformar(regras['fonetico-ortografico'], v[v.length - 2]).map(c => c.imprimir()))]; const k = v.join('>') + o; if (!vistas.has(k)) vistas.set(k, {v, o}); }));
    const todas = [...new Set([...vistas.values()].flatMap(x => x.o))];
    const N = ['Latim clássico', 'S0 · latim vulgar', 'S1 · ibero-românico', 'S2 · noroeste peninsular', 'S3 · galego-português', 'S4 · português antigo', 'S5 · português moderno'];
    saida.innerHTML = `<div class="cartao"><h2>Formas possíveis em português</h2><p class="def"><b>${todas.map(o => `<a href="${esc($('#metaplasmador').dataset.busca)}?q=${encodeURIComponent(o)}">${esc(o)}</a>`).join(', ')}</b></p>
      <p class="fraco peq">Sílabas e acento: <span class="ipa">${sil.map(x => (x.tonica ? 'ˈ' : '') + esc(x.str)).join('-')}</span>. Clique em uma forma para procurá-la no dicionário.</p></div>
      <div class="cartao rola"><h2>Etapas</h2><table><thead><tr>${N.map(n => `<th>${n}</th>`).join('')}<th>Grafia</th></tr></thead><tbody>${[...vistas.values()].slice(0, 200).map(x => `<tr>${x.v.map(c => `<td class="ipa">[${esc(c.toString())}]</td>`).join('')}<td><b>${esc(x.o.join(', '))}</b></td></tr>`).join('')}</tbody></table></div>
      <details class="cartao mais"><summary>Ver cada regra aplicada</summary>${det.filter(d => d[1].length).map(d => `<h3>${d[0]}</h3><div class="rola"><table><tbody>${d[1].slice(0, 300).map(p => `<tr><td class="ipa">${esc(p[0])}</td><td class="ipa">→ ${esc(p[1])}</td><td class="fraco">${esc(p[2])}</td></tr>`).join('')}</tbody></table></div>`).join('')}</details>`;
  } catch (e) { saida.innerHTML = `<p class="aviso erro">Não foi possível aplicar as regras: ${esc(e.message)}. Se você alterou alguma, use “Restaurar regras”.</p>`; }
}
$('#metaplasmador').addEventListener('submit', e => { e.preventDefault(); rodar(); });
document.querySelectorAll('[data-ex]').forEach(b => b.addEventListener('click', () => { $('#latim').value = b.dataset.ex; rodar(); }));
$('#restaura').addEventListener('click', () => { ARQ.forEach(a => campo(a).value = campo(a).defaultValue); rodar(); });
})();
