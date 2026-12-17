@php
    $editando = isset($boletim) && $boletim->exists;
    $dataAtual = $editando && $boletim->dt_publicacao ? date('d/m/Y', strtotime($boletim->dt_publicacao)) : date('d/m/Y');
    $imagensAtuais = $editando ? $boletim->arquivosImagem() : [];
    $pdfAtual = $editando && $boletim->arquivo ? asset('boletim/' . $boletim->arquivo) : null;
    $audioAtual = $editando && $boletim->audio ? asset('boletim/' . $boletim->audio) : null;
@endphp

<div class="row align-items-start">
    <div class="col-lg-8">
        <div class="nf-panel">
            <div class="nf-panel-title">Conteúdo</div>

            <div class="form-group">
                <label>Título <span class="text-danger">*</span></label>
                <input type="text" class="form-control nf-titulo" name="titulo" id="titulo" minlength="3" maxlength="255" required
                       placeholder="Ex.: Boletim Campanha Salarial nº 007/2026 - SEAGRO-SC"
                       value="{{ old('titulo', $editando ? $boletim->titulo : '') }}">
                @error('titulo') <small class="text-danger">{!! $message !!}</small> @enderror
            </div>

            <div class="form-group mb-0">
                <label>Subtítulo <small class="text-muted">(opcional)</small></label>
                <input type="text" class="form-control" name="subtitulo" maxlength="255"
                       placeholder="Linha de apoio exibida abaixo do título"
                       value="{{ old('subtitulo', $editando ? $boletim->subtitulo : '') }}">
                @error('subtitulo') <small class="text-danger">{!! $message !!}</small> @enderror
            </div>
        </div>

        <div class="nf-panel">
            <div class="nf-panel-title">
                <span>Arquivos</span>
                @if($editando)
                    <small class="text-muted text-normal">Envie apenas o que quiser substituir</small>
                @endif
            </div>

            <div class="row">
                <div class="col-md-6">
                    <label class="nf-file {{ $pdfAtual ? 'tem-atual' : '' }}" for="pdf">
                        <span class="nf-file-icone pdf"><i class="fa fa-file-pdf-o"></i></span>
                        <span class="nf-file-texto">
                            <strong>Arquivo PDF @unless($editando)<span class="text-danger">*</span>@endunless</strong>
                            <span class="nf-file-nome" data-padrao="{{ $editando ? 'Clique para substituir' : 'Clique para selecionar' }}">{{ $editando ? 'Clique para substituir' : 'Clique para selecionar' }}</span>
                            <small>PDF · até 10MB</small>
                        </span>
                        <input type="file" name="pdf" id="pdf" class="nf-file-input" accept=".pdf,application/pdf" {{ $editando ? '' : 'required' }}>
                    </label>
                    @if($pdfAtual)
                        <a href="{{ $pdfAtual }}" target="_blank" class="nf-file-atual"><i class="fa fa-paperclip"></i> Atual: {{ $boletim->arquivo }}</a>
                    @endif
                    @error('pdf') <small class="text-danger d-block">{!! $message !!}</small> @enderror
                </div>

                <div class="col-md-6">
                    <label class="nf-file {{ $audioAtual ? 'tem-atual' : '' }}" for="audio">
                        <span class="nf-file-icone audio"><i class="fa fa-volume-up"></i></span>
                        <span class="nf-file-texto">
                            <strong>Áudio <small class="text-muted">(opcional)</small></strong>
                            <span class="nf-file-nome" data-padrao="{{ $audioAtual ? 'Clique para substituir' : 'Clique para selecionar' }}">{{ $audioAtual ? 'Clique para substituir' : 'Clique para selecionar' }}</span>
                            <small>MP3 ou WAV · até 20MB</small>
                        </span>
                        <input type="file" name="audio" id="audio" class="nf-file-input" accept=".mp3,.wav,audio/*">
                    </label>
                    @if($audioAtual)
                        <a href="{{ $audioAtual }}" target="_blank" class="nf-file-atual"><i class="fa fa-paperclip"></i> Atual: {{ $boletim->audio }}</a>
                    @endif
                    @error('audio') <small class="text-danger d-block">{!! $message !!}</small> @enderror
                </div>
            </div>

            <p class="nf-hint mb-0">
                <i class="fa fa-info-circle"></i>
                PDF e áudio são salvos como <code>boletim-AAAA-MM-DD</code>. A página do boletim, com o link de download e as imagens, é gerada automaticamente.
            </p>
        </div>

        <div class="nf-panel" id="zona-imagens">
            <div class="nf-panel-title">
                <span>Imagens do boletim @unless($editando)<span class="text-danger">*</span>@endunless</span>
                <small class="text-muted text-normal">Quantas forem necessárias</small>
            </div>

            <div class="bl-imagens" id="imagens-lista">
                @foreach($imagensAtuais as $arquivo)
                    <div class="bl-img-card" data-tipo="atual">
                        <img src="{{ asset('boletim/' . $arquivo) }}" alt="{{ $arquivo }}">
                        <span class="bl-img-ordem"></span>
                        <div class="bl-img-acoes">
                            <button type="button" class="bl-img-mover" data-dir="-1" title="Mover para a esquerda"><i class="fa fa-arrow-left"></i></button>
                            <button type="button" class="bl-img-mover" data-dir="1" title="Mover para a direita"><i class="fa fa-arrow-right"></i></button>
                            <button type="button" class="bl-img-remover" title="Remover esta imagem"><i class="fa fa-times"></i></button>
                        </div>
                        <input type="hidden" name="imagens_manter[]" value="{{ $arquivo }}">
                    </div>
                @endforeach
            </div>

            <div id="capa-empty" class="nf-capa-empty" style="{{ count($imagensAtuais) ? 'display:none;' : '' }}">
                <i class="fa fa-cloud-upload"></i>
                Arraste as imagens ou clique em adicionar<br>
                <small>JPG ou PNG · até 5MB cada · a ordem daqui é a ordem na página</small>
            </div>

            <label class="bl-img-adicionar" for="imagens">
                <i class="fa fa-plus"></i> Adicionar imagens
            </label>
            <input type="file" name="imagens[]" id="imagens" class="bl-img-input" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple>
            @if($editando)
                <input type="hidden" name="imagens_controle" value="1">
            @endif
            @error('imagens') <small class="text-danger d-block mt-1">{!! $message !!}</small> @enderror
            @foreach($errors->get('imagens.*') as $mensagens)
                @foreach($mensagens as $mensagem)
                    <small class="text-danger d-block mt-1">{!! $mensagem !!}</small>
                @endforeach
            @endforeach
        </div>
    </div>

    <div class="col-lg-4">
        <div class="nf-panel nf-panel-side">
            <div class="nf-panel-title">Publicação</div>

            <div class="form-group mb-2">
                <label>Data de publicação <span class="text-danger">*</span></label>
                <input type="text" class="form-control datepicker" name="dt_publicacao" required
                       value="{{ old('dt_publicacao', $dataAtual) }}" placeholder="dd/mm/aaaa" autocomplete="off">
                @error('dt_publicacao') <small class="text-danger">{!! $message !!}</small> @enderror
            </div>

            <label class="nf-switch">
                <span>Publicar<small>Visível na lista de boletins do site</small></span>
                <input type="checkbox" name="fl_publicacao" value="1" {{ old('fl_publicacao', $editando ? $boletim->fl_publicacao : 1) ? 'checked' : '' }}>
            </label>
        </div>

        @if($editando)
            <div class="nf-panel nf-panel-side">
                <div class="nf-panel-title">Estatísticas</div>
                <div class="bl-estat">
                    <div><strong>{{ number_format((int) $boletim->acessos, 0, ',', '.') }}</strong><span>Acessos</span></div>
                    <div><strong>{{ number_format((int) $boletim->downloads, 0, ',', '.') }}</strong><span>Downloads</span></div>
                </div>
            </div>
        @endif

        <div class="nf-actions">
            <a href="{{ url('gercont/boletins') }}" class="btn btn-default"><i class="fa fa-times"></i> Cancelar</a>
            <button type="submit" class="btn btn-success" id="btnSalvar">
                <i class="fa fa-save"></i> {{ $editando ? 'Salvar alterações' : 'Salvar boletim' }}
            </button>
        </div>
    </div>
</div>
