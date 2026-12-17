<script>
$(document).ready(function () {
    $('.datepicker').datetimepicker({
        format: 'DD/MM/YYYY',
        icons: {
            time: 'fa fa-clock-o', date: 'fa fa-calendar',
            up: 'fa fa-chevron-up', down: 'fa fa-chevron-down',
            previous: 'fa fa-chevron-left', next: 'fa fa-chevron-right',
            today: 'fa fa-screenshot', clear: 'fa fa-trash', close: 'fa fa-remove'
        }
    });

    function tamanho(bytes) {
        return bytes >= 1048576 ? (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.ceil(bytes / 1024) + ' KB';
    }

    $('.nf-file-input').on('change', function () {
        var $box = $(this).closest('.nf-file');
        var $nome = $box.find('.nf-file-nome');
        var arquivo = this.files && this.files[0];
        $box.toggleClass('selecionado', !!arquivo);
        $nome.text(arquivo ? arquivo.name + ' (' + tamanho(arquivo.size) + ')' : $nome.data('padrao'));
    });

    var limites = [
        { id: 'pdf', max: 10, tipo: /pdf/i, nome: 'O PDF', formato: 'PDF' },
        { id: 'audio', max: 20, tipo: /audio|mpeg/i, nome: 'O áudio', formato: 'MP3 ou WAV' }
    ];

    function erroImagem(arquivo) {
        if (!arquivo || arquivo.size <= 0) return 'está vazio';
        var nome = (arquivo.name || '').toLowerCase();
        var tipoOk = /^image\/(jpe?g|png)$/i.test(arquivo.type || '') || /\.jpe?g$|\.png$/.test(nome);
        if (!tipoOk) return 'deve ser JPG ou PNG';
        if (arquivo.size > 5 * 1024 * 1024) return 'não pode ser maior que 5MB';
        return '';
    }

    function cardImagem(src, alt) {
        return $(
            '<div class="bl-img-card" data-tipo="nova">' +
                '<img alt="">' +
                '<span class="bl-img-ordem"></span>' +
                '<div class="bl-img-acoes">' +
                    '<button type="button" class="bl-img-mover" data-dir="-1" title="Mover para a esquerda"><i class="fa fa-arrow-left"></i></button>' +
                    '<button type="button" class="bl-img-mover" data-dir="1" title="Mover para a direita"><i class="fa fa-arrow-right"></i></button>' +
                    '<button type="button" class="bl-img-remover" title="Remover esta imagem"><i class="fa fa-times"></i></button>' +
                '</div>' +
            '</div>'
        ).find('img').attr({ src: src, alt: alt }).end();
    }

    function sincronizarOrdem() {
        var indiceNova = 0;
        $('#imagens-lista .bl-img-card').each(function () {
            var card = $(this);
            var campo = card.children('input[name="imagens_ordem[]"]');
            if (!campo.length) {
                campo = $('<input type="hidden" name="imagens_ordem[]">').appendTo(card);
            }
            if (card.data('tipo') === 'atual') {
                campo.val('atual:' + card.children('input[name="imagens_manter[]"]').val());
            } else {
                campo.val('nova:' + indiceNova);
                indiceNova++;
            }
        });
    }

    function numerarImagens() {
        var cards = $('#imagens-lista .bl-img-card');
        cards.each(function (i) {
            $(this).find('.bl-img-ordem').text(i + 1);
            $(this).find('[data-dir="-1"]').prop('disabled', i === 0);
            $(this).find('[data-dir="1"]').prop('disabled', i === cards.length - 1);
        });
        $('#capa-empty').toggle(cards.length === 0);
        sincronizarOrdem();
    }

    function sincronizarImagens() {
        var input = document.getElementById('imagens');
        if (typeof DataTransfer === 'undefined') return;
        var transferencia = new DataTransfer();
        $('#imagens-lista .bl-img-card[data-tipo="nova"]').each(function () {
            var arquivo = $(this).data('arquivo');
            if (arquivo) transferencia.items.add(arquivo);
        });
        ignorarSelecao = true;
        input.files = transferencia.files;
        ignorarSelecao = false;
    }

    var ignorarSelecao = false;

    function adicionarImagens(lista) {
        var erros = [];
        var adicionou = false;
        Array.from(lista || []).forEach(function (arquivo) {
            var erro = erroImagem(arquivo);
            if (erro) {
                erros.push(arquivo.name + ' ' + erro + '.');
                return;
            }
            var repetida = false;
            $('#imagens-lista .bl-img-card[data-tipo="nova"]').each(function () {
                var atual = $(this).data('arquivo');
                if (atual && atual.name === arquivo.name && atual.size === arquivo.size && atual.lastModified === arquivo.lastModified) {
                    repetida = true;
                }
            });
            if (repetida) return;
            var url = URL.createObjectURL(arquivo);
            $('#imagens-lista').append(cardImagem(url, arquivo.name).data('arquivo', arquivo));
            adicionou = true;
        });
        if (adicionou) sincronizarImagens();
        numerarImagens();
        if (erros.length) {
            Swal.fire({ icon: 'error', title: 'Algumas imagens não foram adicionadas', html: erros.join('<br>') });
        }
    }

    $('#imagens').on('change', function () {
        if (ignorarSelecao) return;
        adicionarImagens(Array.from(this.files));
    });

    var zona = document.getElementById('zona-imagens');
    ['dragenter', 'dragover'].forEach(function (evento) {
        zona.addEventListener(evento, function (e) {
            e.preventDefault();
            zona.classList.add('is-drag');
        });
    });
    zona.addEventListener('dragleave', function (e) {
        if (!zona.contains(e.relatedTarget)) zona.classList.remove('is-drag');
    });
    zona.addEventListener('drop', function (e) {
        e.preventDefault();
        zona.classList.remove('is-drag');
        adicionarImagens(e.dataTransfer.files);
    });

    $('#imagens-lista').on('click', '.bl-img-remover', function () {
        var card = $(this).closest('.bl-img-card');
        var src = card.find('img').attr('src') || '';
        if (src.indexOf('blob:') === 0) URL.revokeObjectURL(src);
        card.remove();
        sincronizarImagens();
        numerarImagens();
    });

    $('#imagens-lista').on('click', '.bl-img-mover', function () {
        var card = $(this).closest('.bl-img-card');
        var dir = parseInt($(this).data('dir'), 10);
        var irmao = dir < 0 ? card.prev('.bl-img-card') : card.next('.bl-img-card');
        if (!irmao.length) return;
        if (dir < 0) card.insertBefore(irmao);
        else card.insertAfter(irmao);
        sincronizarImagens();
        numerarImagens();
    });

    numerarImagens();

    $('#formBoletim').on('submit', function (e) {
        sincronizarImagens();
        sincronizarOrdem();
        var erros = [];

        limites.forEach(function (l) {
            var arquivo = $('#' + l.id)[0].files[0];
            if (!arquivo) return;
            if (arquivo.size > l.max * 1024 * 1024) erros.push(l.nome + ' não pode ser maior que ' + l.max + 'MB.');
            if (arquivo.type && !l.tipo.test(arquivo.type)) erros.push(l.nome + ' deve estar no formato ' + l.formato + '.');
        });

        if (!$('#imagens-lista .bl-img-card').length) {
            erros.push('Envie ao menos uma imagem do boletim.');
        }

        $('#imagens-lista .bl-img-card[data-tipo="nova"]').each(function () {
            var arquivo = $(this).data('arquivo');
            var erro = arquivo ? erroImagem(arquivo) : '';
            if (erro) erros.push(arquivo.name + ' ' + erro + '.');
        });

        if (erros.length) {
            e.preventDefault();
            Swal.fire({ icon: 'error', title: 'Verifique os arquivos', html: erros.join('<br>') });
            return;
        }

        $('#btnSalvar').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Enviando...');
    });
});
</script>
