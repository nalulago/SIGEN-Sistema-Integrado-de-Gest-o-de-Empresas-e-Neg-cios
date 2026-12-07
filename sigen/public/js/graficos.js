/* SIGEN - graficos do painel.
 *
 * Cada grafico usa um elemento com data-grafico e data-dados.
 * Os dados vem do banco e sao separados por empresa.
 * As funcoes abaixo montam os graficos e tambem podem ser
 * testadas no Node.
 */
(function (global) {
    'use strict';

    var CORES = ['#1E63F5', '#19C7E6', '#0B1F3A', '#F59E0B', '#7C5CFC', '#12A15A', '#E0508A', '#64748B'];
    var COR_TEXTO = '#5B6B82';
    var COR_GRADE = '#DDE3EC';

    function esc(texto) {
        return String(texto).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function num(valor, casas) {
        return Number(valor).toLocaleString('pt-BR', { minimumFractionDigits: casas || 0, maximumFractionDigits: casas || 0 });
    }

    function moeda(valor) {
        return 'R$ ' + num(valor, 2);
    }

    function percentual(parte, total) {
        if (!total) { return '0%'; }
        return Number((parte / total) * 100).toLocaleString('pt-BR', { maximumFractionDigits: 1 }) + '%';
    }

    // Deixa os valores grandes mais curtos, como 1,2 mil.
    function curto(valor) {
        if (valor >= 1000) { return Number(valor / 1000).toLocaleString('pt-BR', { maximumFractionDigits: 1 }) + ' mil'; }
        return Number(valor).toLocaleString('pt-BR', { maximumFractionDigits: 2 });
    }

    // Calcula os valores que aparecem no eixo do grafico.
    function escala(maximo) {
        if (!(maximo > 0)) { return { teto: 1, passo: 0.25 }; }
        var potencia = Math.pow(10, Math.floor(Math.log10(maximo)));
        var candidatos = [1, 2, 2.5, 5, 10];
        for (var i = 0; i < candidatos.length; i++) {
            var passo = candidatos[i] * potencia / 2;
            var teto = Math.ceil(maximo / passo) * passo;
            if (teto / passo <= 5) { return { teto: teto, passo: passo }; }
        }
        return { teto: maximo, passo: maximo / 4 };
    }

    // Monta o grafico de barras com os valores e as quantidades de vendas.
    function barras(dados) {
        var rotulos = dados.rotulos || [];
        var valores = dados.valores || [];
        var qtds = dados.quantidades || [];
        var n = rotulos.length;
        var L = 640, A = 280, mE = 56, mD = 12, mT = 14, mB = 34;
        var largPlot = L - mE - mD, altPlot = A - mT - mB;

        var maximo = 0;
        for (var i = 0; i < n; i++) { if (valores[i] > maximo) { maximo = valores[i]; } }
        var esc_ = escala(maximo);
        var svg = '<svg class="g-svg" viewBox="0 0 ' + L + ' ' + A + '" role="img" aria-label="Gráfico de barras das vendas por período" xmlns="http://www.w3.org/2000/svg">';

        // Desenha as linhas e os valores que aparecem na lateral.
        for (var v = 0; v <= esc_.teto + esc_.passo / 1000; v += esc_.passo) {
            var y = mT + altPlot - (v / esc_.teto) * altPlot;
            svg += '<line x1="' + mE + '" y1="' + y.toFixed(1) + '" x2="' + (L - mD) + '" y2="' + y.toFixed(1) + '" stroke="' + COR_GRADE + '" stroke-width="1"/>';
            svg += '<text x="' + (mE - 8) + '" y="' + (y + 4).toFixed(1) + '" text-anchor="end" font-size="11" fill="' + COR_TEXTO + '">' + esc('R$ ' + curto(v)) + '</text>';
        }

        var faixa = largPlot / Math.max(n, 1);
        var larguraBarra = Math.max(3, Math.min(28, faixa * 0.62));
        var porRotulo = Math.max(1, Math.ceil(n / Math.max(1, Math.floor(largPlot / 46))));

        for (var k = 0; k < n; k++) {
            var x = mE + k * faixa + (faixa - larguraBarra) / 2;
            var altura = esc_.teto > 0 ? (valores[k] / esc_.teto) * altPlot : 0;
            var texto = rotulos[k] + ': ' + moeda(valores[k]) + ' em ' + (qtds[k] || 0) + (qtds[k] === 1 ? ' venda' : ' vendas');

            if (altura > 0) {
                svg += '<rect class="g-barra-svg" x="' + x.toFixed(1) + '" y="' + (mT + altPlot - altura).toFixed(1) + '" width="' + larguraBarra.toFixed(1) +
                    '" height="' + altura.toFixed(1) + '" rx="2" fill="#1E63F5"><title>' + esc(texto) + '</title></rect>';
            }
            // Mostra os valores ao passar o mouse, mesmo quando nao houve venda.
            svg += '<rect x="' + (mE + k * faixa).toFixed(1) + '" y="' + mT + '" width="' + faixa.toFixed(1) + '" height="' + altPlot + '" fill="transparent"><title>' + esc(texto) + '</title></rect>';

            if (k % porRotulo === 0) {
                svg += '<text x="' + (mE + k * faixa + faixa / 2).toFixed(1) + '" y="' + (A - 12) + '" text-anchor="middle" font-size="11" fill="' + COR_TEXTO + '">' + esc(rotulos[k]) + '</text>';
            }
        }
        return svg + '</svg>';
    }

    // Monta o grafico de rosca com os produtos de cada categoria.
    function pizza(dados) {
        var itens = (dados || []).slice();
        var total = 0, i;
        for (i = 0; i < itens.length; i++) { total += itens[i].total; }

        // Junta as categorias menores em "Outras" quando houver mais de 8.
        if (itens.length > 8) {
            var resto = 0;
            for (i = 7; i < itens.length; i++) { resto += itens[i].total; }
            itens = itens.slice(0, 7);
            itens.push({ nome: 'Outras', total: resto });
        }

        var R = 80, C = 2 * Math.PI * R, acumulado = 0;
        var svg = '<svg class="g-pizza" viewBox="0 0 220 220" role="img" aria-label="Distribuição dos produtos por categoria" xmlns="http://www.w3.org/2000/svg">' +
            '<circle cx="110" cy="110" r="' + R + '" fill="none" stroke="#EDF1F6" stroke-width="38"/>';
        var legenda = '<ul class="g-legenda">';

        for (i = 0; i < itens.length; i++) {
            var cor = CORES[i % CORES.length];
            var comprimento = total > 0 ? (itens[i].total / total) * C : 0;
            var rotulo = itens[i].nome + ': ' + itens[i].total + (itens[i].total === 1 ? ' produto' : ' produtos') + ' (' + percentual(itens[i].total, total) + ')';

            if (comprimento > 0) {
                svg += '<circle cx="110" cy="110" r="' + R + '" fill="none" stroke="' + cor + '" stroke-width="38" ' +
                    'stroke-dasharray="' + comprimento.toFixed(2) + ' ' + (C - comprimento).toFixed(2) + '" ' +
                    'stroke-dashoffset="' + (-acumulado).toFixed(2) + '" transform="rotate(-90 110 110)"><title>' + esc(rotulo) + '</title></circle>';
            }
            acumulado += comprimento;

            legenda += '<li><span class="g-cor" style="background:' + cor + '"></span>' +
                '<span class="g-legenda-nome">' + esc(itens[i].nome) + '</span>' +
                '<span class="g-legenda-valor">' + itens[i].total + ' <span class="g-percentual">(' + percentual(itens[i].total, total) + ')</span></span></li>';
        }

        svg += '<text x="110" y="106" text-anchor="middle" font-size="26" font-weight="800" fill="#0B1F3A">' + total + '</text>' +
            '<text x="110" y="126" text-anchor="middle" font-size="12" fill="' + COR_TEXTO + '">' + (total === 1 ? 'produto' : 'produtos') + '</text></svg>';
        return '<div class="g-pizza-bloco">' + svg + legenda + '</ul></div>';
    }

    // Mostra quantos produtos estao com estoque normal, baixo ou zerado.
    function estoque(dados) {
        var linhas = [
            { rotulo: 'Normal', valor: dados.normal || 0, cor: '#12A15A' },
            { rotulo: 'Baixo', valor: dados.baixo || 0, cor: '#E59A0B' },
            { rotulo: 'Zerado', valor: dados.zerado || 0, cor: '#D13438' }
        ];
        var total = linhas[0].valor + linhas[1].valor + linhas[2].valor;
        var html = '<div class="g-estoque" role="img" aria-label="Produtos por situação de estoque">';

        for (var i = 0; i < linhas.length; i++) {
            var largura = total > 0 ? (linhas[i].valor / total) * 100 : 0;
            html += '<div class="g-linha">' +
                '<span class="g-rotulo">' + linhas[i].rotulo + '</span>' +
                '<div class="g-trilho"><div class="g-barra" style="width:' + largura.toFixed(1) + '%;background:' + linhas[i].cor + '"></div></div>' +
                '<span class="g-valor">' + linhas[i].valor + ' <span class="g-percentual">(' + percentual(linhas[i].valor, total) + ')</span></span>' +
                '</div>';
        }
        return html + '<p class="g-total">' + total + (total === 1 ? ' produto ativo' : ' produtos ativos') + '</p></div>';
    }

    var TIPOS = { barras: barras, pizza: pizza, estoque: estoque };

    // Monta o grafico escolhido com os dados do elemento.
    function montar(elemento) {
        var tipo = elemento.getAttribute('data-grafico');
        try {
            var dados = JSON.parse(elemento.getAttribute('data-dados') || 'null');
            if (TIPOS[tipo] && dados !== null) { elemento.innerHTML = TIPOS[tipo](dados); }
        } catch (erro) {
            /* Mantem a tabela que ja esta na pagina se houver erro. */
        }
    }

    function iniciar() {
        var elementos = document.querySelectorAll('[data-grafico]');
        for (var i = 0; i < elementos.length; i++) { montar(elementos[i]); }
    }

    var api = { barras: barras, pizza: pizza, estoque: estoque, escala: escala, montar: montar };
    if (typeof module !== 'undefined' && module.exports) { module.exports = api; }
    global.SigenGraficos = api;

    if (typeof document !== 'undefined') {
        if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', iniciar); } else { iniciar(); }
    }
})(typeof window !== 'undefined' ? window : globalThis);