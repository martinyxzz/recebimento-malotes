(function () {
    'use strict';

    var TAMANHO_MAXIMO_MB = 25;
    var ATRASO_BUSCA_MS = 1000;

    var form = document.getElementById('form-malote');
    var campoId = document.getElementById('id-otica');
    var campoNome = document.getElementById('nome-otica');
    var campoFoto = document.getElementById('foto');
    var statusOtica = document.getElementById('status-otica');
    var previaFoto = document.getElementById('previa-foto');
    var botaoEnviar = document.getElementById('botao-enviar');
    var caixaMensagem = document.getElementById('mensagem');

    if (!form || !campoId || !campoNome || !campoFoto ||
        !statusOtica || !previaFoto || !botaoEnviar || !caixaMensagem) {
        return;
    }

    var temporizador = null;
    var controladorBusca = null;
    var numeroBusca = 0;
    var oticaValida = false;
    var enviando = false;
    var urlPrevia = null;
    var fotoFinal = null;
    var processandoFoto = false;
    var numeroFoto = 0;

    function atualizarBotao() {
        botaoEnviar.disabled = !(
            oticaValida &&
            fotoFinal !== null &&
            !processandoFoto &&
            !enviando
        );
    }

    function mostrarStatus(texto, tipo) {
        statusOtica.textContent = texto;
        statusOtica.className = 'ajuda' + (tipo ? ' ajuda-' + tipo : '');
    }

    function mostrarMensagem(texto, tipo) {
        caixaMensagem.textContent = texto;
        caixaMensagem.className = 'mensagem mensagem-' + tipo;
        caixaMensagem.hidden = false;
    }

    function limparMensagem() {
        caixaMensagem.hidden = true;
        caixaMensagem.textContent = '';
    }

    function limparOtica() {
        oticaValida = false;
        campoNome.value = '';
        atualizarBotao();
    }

    function lerJson(resposta) {
        return resposta.json().catch(function () {
            return {
                ok: false,
                mensagem: 'Resposta inválida do servidor.'
            };
        });
    }

    function buscarOtica(id) {
        var minhaBusca = ++numeroBusca;

        if (controladorBusca) {
            controladorBusca.abort();
        }

        controladorBusca = new AbortController();
        mostrarStatus('Buscando ótica...', '');

        fetch('buscar-otica.php?id=' + encodeURIComponent(id), {
            method: 'GET',
            headers: {
                'Accept': 'application/json'
            },
            cache: 'no-store',
            signal: controladorBusca.signal
        })
            .then(lerJson)
            .then(function (dados) {
                if (minhaBusca !== numeroBusca) {
                    return;
                }

                if (dados.ok) {
                    campoNome.value = dados.nome;
                    oticaValida = true;
                    mostrarStatus('Ótica encontrada.', 'ok');
                } else {
                    limparOtica();
                    mostrarStatus(
                        dados.mensagem || 'Não foi possível buscar a ótica.',
                        'erro'
                    );
                }

                atualizarBotao();
            })
            .catch(function (erro) {
                if (erro.name === 'AbortError' || minhaBusca !== numeroBusca) {
                    return;
                }

                limparOtica();
                mostrarStatus('Falha de comunicação com o servidor.', 'erro');
            });
    }

    campoId.addEventListener('input', function () {
        limparMensagem();

        var somenteNumeros = campoId.value.replace(/\D/g, '');

        if (somenteNumeros !== campoId.value) {
            campoId.value = somenteNumeros;
        }

        clearTimeout(temporizador);
        numeroBusca++;

        if (controladorBusca) {
            controladorBusca.abort();
        }

        limparOtica();

        if (somenteNumeros === '') {
            mostrarStatus('', '');
            return;
        }

        mostrarStatus('Digitando...', '');

        temporizador = setTimeout(function () {
            buscarOtica(somenteNumeros);
        }, ATRASO_BUSCA_MS);
    });

    function limparPrevia() {
        if (urlPrevia) {
            URL.revokeObjectURL(urlPrevia);
            urlPrevia = null;
        }

        previaFoto.removeAttribute('src');
        previaFoto.hidden = true;
    }

        campoFoto.addEventListener('change', function () {
        limparMensagem();
        limparPrevia();

        var minhaFoto = ++numeroFoto;
        var arquivo = campoFoto.files[0];

        fotoFinal = null;

        if (!arquivo) {
            atualizarBotao();
            return;
        }

        if (arquivo.size > TAMANHO_MAXIMO_MB * 1024 * 1024) {
            campoFoto.value = '';
            mostrarMensagem(
                'A foto passa de ' + TAMANHO_MAXIMO_MB +
                ' MB. Tire outra foto ou escolha uma menor.',
                'erro'
            );
            atualizarBotao();
            return;
        }

        processandoFoto = true;
        atualizarBotao();

        reduzirImagem(arquivo, 1600, 0.75)
            .catch(function () {
                return arquivo;
            })
            .then(function (reduzida) {
                if (minhaFoto !== numeroFoto) {
                    return;
                }

                fotoFinal = reduzida;
                urlPrevia = URL.createObjectURL(reduzida);
                previaFoto.src = urlPrevia;
                previaFoto.hidden = false;
            })
            .then(function () {
                if (minhaFoto === numeroFoto) {
                    processandoFoto = false;
                    atualizarBotao();
                }
            });
    });

    form.addEventListener('submit', function (evento) {
        evento.preventDefault();

        if (!oticaValida || fotoFinal === null || processandoFoto || enviando) {
            return;
        }

        enviando = true;
        botaoEnviar.textContent = 'Enviando...';
        atualizarBotao();
        limparMensagem();

        var dados = new FormData();
        dados.append('id_otica', campoId.value);
        dados.append('foto', fotoFinal, fotoFinal.name);

        fetch('registrar-malote.php', {
            method: 'POST',
            headers: {
                'Accept': 'application/json'
            },
            body: dados
        })
            .then(lerJson)
            .then(function (resposta) {
                if (resposta.ok) {
                    mostrarMensagem(
                        resposta.mensagem || 'Malote registrado com sucesso.',
                        'sucesso'
                    );

                    form.reset();
	  fotoFinal = null;
                    limparPrevia();
                    mostrarStatus('', '');
                    limparOtica();
                } else {
                    mostrarMensagem(
                        resposta.mensagem ||
                        'Não foi possível registrar o malote.',
                        'erro'
                    );
                }
            })
            .catch(function () {
                mostrarMensagem(
                    'Falha de comunicação com o servidor. ' +
                    'O malote não foi registrado.',
                    'erro'
                );
            })
            .then(function () {
                enviando = false;
                botaoEnviar.textContent = 'Registrar malote';
                atualizarBotao();
            });
    });
}());