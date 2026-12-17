<?php

namespace App\Http\Controllers;

use App\Models\Boletim;
use App\Models\Evento;
use App\Models\Pagina;
use App\Models\Estatistica;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PaginaController extends Controller
{
    public function __construct()
    {
        
    }

    public function index()
    {
        $eventos = Evento::all();

        return view('home',compact('eventos'));
    }

    public function destaque($pagina)
    {

        switch ($pagina) {
            case 'boletim':
                $boletins = Boletim::where('fl_publicacao', 1)->orderBy('dt_publicacao','desc')->get();
                return view('destaque/boletim',compact('boletins'));
                break;

            case 'contribuicao-sindical':
                return view('destaque/contribuicao');
                break;

            case 'linha_do_tempo':
                return view('destaque/linha_tempo');
                break;
            
            default:
                return view('home');
                break;
        }

    }

    public function evento()
    {
        return view('eventos');
    }

    public function buscar($pagina)
    {
        $pagina = Pagina::where('apelido', $pagina)->first();

        if(!$pagina){
            return redirect()->route('home');
        }

        if($pagina->fl_publicacao == 0){
            return redirect()->route('home');
        }

        $pagina->timestamps = false;
        $pagina->increment('nu_visualizacoes');
        $pagina->timestamps = true;

        $dados_acesso = array('pagina' => $pagina->apelido);
        
        Estatistica::create($dados_acesso);

        if ($pagina->apelido === 'estatuto-social') {
            return view('paginas/estatuto_social', compact('pagina'));
        }

        if ($pagina->apelido === 'publicacoes') {
            $publicacoes = \App\Models\Publicacao::ativas()
                ->orderBy('nu_ordem')
                ->orderBy('titulo')
                ->get();

            return view('publicacoes/index', compact('publicacoes', 'pagina'));
        }
        
        $documentos = $pagina->documentos()->ativos()->ordenados()->get();

        return view('paginas/conteudo', compact('pagina', 'documentos'));
    }

    public function contato()
    {        
        return view('formulario');
    } 

    public function atualizacaoCadastro()
    {
        return view('atualizacao-cadastro');
    }
    
    public function getBoletim($chave)
    {
        if (preg_match('/^\d+$/', (string) $chave)) {
            $boletim = Boletim::find($chave);
        } else {
            $boletim = Boletim::where('dt_publicacao', $chave)->orderByDesc('id')->first();
        }

        if (!$boletim) {
            abort(404);
        }

        $boletim->acessos = $boletim->acessos + 1;
        $boletim->save();

        return view('boletim/detalhes', compact('boletim'));
    }
    
    public function boletim($id)
    {        
        $boletim = Boletim::find($id);
        $boletim->downloads = $boletim->downloads + 1;
        $boletim->save();

        $file = public_path()."/boletim/".$boletim->arquivo;

        $headers = array('Content-Type: application/pdf',);

        return response()->download($file, $boletim->arquivo, $headers);
    }
}