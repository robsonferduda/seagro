@extends('layouts.app')
@section('content')
    <style>
    .boletim-conteudo img {
        display: block;
        width: 100%;
        max-width: 100%;
        height: auto;
        margin: 0 auto 16px;
    }
    </style>
    <main id="main">
        <section id="services" class="services">
            <div class="container" data-aos="">
                <div class="section-title">
                    <h2 class="title">{{ $boletim->titulo }}</h2>
                    <p>{{ \Carbon\Carbon::parse($boletim->dt_publicacao)->format('d/m/Y') }}</p>
                </div>
                <div class="row">
                    <div class="col-lg-12 col-md-12 icon-box" data-aos="fade-up">
                        <div class="boletim-conteudo">
                            {!! $boletim->texto !!}
                            @foreach($boletim->arquivosImagem() as $arquivo)
                                @if(!$boletim->texto || strpos($boletim->texto, $arquivo) === false)
                                    <p><img src="{{ url('boletim/'.$arquivo) }}" width="100%" alt=""></p>
                                @endif
                            @endforeach
                        </div>
                        <a href="{{ URL::previous() }}">Voltar para o Início</a>
                    </div>
                </div>
            </div>
        </section>
    </main>
@endsection