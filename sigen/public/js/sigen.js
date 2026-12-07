/* SIGEN - funcoes da interface. */
(function () {
    'use strict';

    var botaoMenu = document.querySelector('[data-alternar-menu]');
    var fundoMenu = document.querySelector('[data-fundo-menu]');

    function definirMenu(aberto) {
        document.body.classList.toggle('menu-aberto', aberto);
        if (botaoMenu) {
            botaoMenu.setAttribute('aria-expanded', aberto ? 'true' : 'false');
        }
    }

    if (botaoMenu) {
        botaoMenu.addEventListener('click', function () {
            definirMenu(!document.body.classList.contains('menu-aberto'));
        });
    }
    if (fundoMenu) {
        fundoMenu.addEventListener('click', function () { definirMenu(false); });
    }
    document.addEventListener('keydown', function (evento) {
        if (evento.key === 'Escape') { definirMenu(false); }
    });

    /* Pede confirmacao antes de enviar formularios que tenham essa opcao.
       Usado para inativar e cancelar registros. */
    var formularios = document.querySelectorAll('form[data-confirmar]');
    Array.prototype.forEach.call(formularios, function (formulario) {
        formulario.addEventListener('submit', function (evento) {
            if (!window.confirm(formulario.getAttribute('data-confirmar'))) {
                evento.preventDefault();
            }
        });
    });

    /* Na movimentacao, o ajuste usa a quantidade contada como novo saldo. */
    var seletorTipo = document.querySelector('[data-tipo-movimentacao]');
    var rotuloQuantidade = document.querySelector('[data-rotulo-quantidade]');
    var ajudaQuantidade = document.querySelector('[data-ajuda-quantidade]');

    function atualizarRotuloQuantidade() {
        if (!seletorTipo || !rotuloQuantidade) { return; }
        var ajuste = seletorTipo.value === 'ajuste';
        rotuloQuantidade.textContent = ajuste ? 'Quantidade contada (novo saldo)' : 'Quantidade';
        if (ajudaQuantidade) {
            ajudaQuantidade.textContent = ajuste
                ? 'Informe quantas unidades existem de fato. O sistema calcula a diferenca.'
                : 'Numero inteiro de unidades.';
        }
    }
    if (seletorTipo) {
        seletorTipo.addEventListener('change', atualizarRotuloQuantidade);
        atualizarRotuloQuantidade();
    }

    /* Mostra uma previa da foto e avisa se o arquivo nao for aceito.
       O sistema tambem verifica o arquivo antes de salvar. */
    var campoImagem = document.getElementById('imagem');
    if (campoImagem && campoImagem.getAttribute('data-previa')) {
        var previa = document.getElementById(campoImagem.getAttribute('data-previa'));
        var aviso = document.querySelector('[data-erro-imagem]');
        var caixaRemover = document.querySelector('[data-remover-imagem]');
        var maximo = parseInt(campoImagem.getAttribute('data-max-bytes'), 10) || 0;
        var tiposOk = ['image/jpeg', 'image/png', 'image/webp'];
        var urlTemporaria = null;

        var mostrarAviso = function (texto) {
            if (!aviso) { return; }
            aviso.textContent = texto;
            aviso.hidden = texto === '';
        };
        var voltarOriginal = function () {
            if (previa) { previa.src = previa.getAttribute('data-original'); }
        };

        campoImagem.addEventListener('change', function () {
            mostrarAviso('');
            if (urlTemporaria) { URL.revokeObjectURL(urlTemporaria); urlTemporaria = null; }

            var arquivo = campoImagem.files && campoImagem.files[0];
            if (!arquivo) { voltarOriginal(); return; }

            if (arquivo.type !== '' && tiposOk.indexOf(arquivo.type) === -1) {
                mostrarAviso('Formato nao permitido. Use JPG, JPEG, PNG ou WebP.');
                campoImagem.value = '';
                voltarOriginal();
                return;
            }
            if (maximo > 0 && arquivo.size > maximo) {
                mostrarAviso('A imagem e maior que o limite permitido.');
                campoImagem.value = '';
                voltarOriginal();
                return;
            }

            urlTemporaria = URL.createObjectURL(arquivo);
            if (previa) { previa.src = urlTemporaria; previa.classList.remove('produto-foto--removida'); }
            if (caixaRemover) { caixaRemover.checked = false; }
        });

        if (caixaRemover) {
            caixaRemover.addEventListener('change', function () {
                if (previa) { previa.classList.toggle('produto-foto--removida', caixaRemover.checked); }
            });
        }
    }
})();