<?php

namespace App\Http\Controllers;

use App\User;
use App\Models\Boletim;
use Laracasts\Flash\Flash;
use Illuminate\Http\Request;
use App\Http\Requests\BoletimRequest;
use App\Http\Requests\BoletimUpdateRequest;
use Illuminate\Support\Facades\Session;

class BoletimController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        Session::put('url','boletins');
    }

    public function index()
    {
        $dados = Boletim::orderBy('dt_publicacao','desc')->get();

        return view('boletim/index', compact('dados'));
    }

    public function atualizar($id)
    {
        $boletim = Boletim::find($id);
        $boletim->fl_publicacao = !$boletim->fl_publicacao;
        $boletim->save();

        Flash::success('<i class="fa fa-check"></i> Informações de publicação atualizadas com sucesso');
        return redirect('gercont/boletins')->withInput();
    }

    public function show(Boletim $boletim)
    {
        return view('boletim/detalhes', compact('boletim'));
    }

    public function create()
    {
        return view('boletim/create');
    }

    public function store(BoletimRequest $request)
    {
        $pdf = $request->file('pdf');
        $audio = $request->file('audio');

        $data = implode('-', array_reverse(explode('/', $request->dt_publicacao)));

        $nome_arquivo = 'boletim-'.$data;

        $arquivo_pdf = $nome_arquivo.'.'.$pdf->getClientOriginalExtension();
        $arquivo_audio = null;

        $pdf->storeAs('', $arquivo_pdf, 'boletim');

        if ($audio) {
            $arquivo_audio = $nome_arquivo.'.'.$audio->getClientOriginalExtension();
            $audio->storeAs('', $arquivo_audio, 'boletim');
        }

        $boletim = Boletim::create([
            'titulo' => $request->titulo,
            'subtitulo' => $request->subtitulo,
            'dt_publicacao' => $data,
            'arquivo' => $arquivo_pdf,
            'imagem' => null,
            'audio' => $arquivo_audio,
            'fl_publicacao' => $request->has('fl_publicacao') ? 1 : 0,
            'acessos' => 0,
            'downloads' => 0
        ]);

        $imagens = $this->ordenarImagens(
            $request,
            [],
            $this->salvarImagens($this->arquivosEnviados($request), $boletim->id)
        );

        if (count($imagens) < 1) {
            $this->excluirArquivo($arquivo_pdf);
            $this->excluirArquivo($arquivo_audio);
            $boletim->forceDelete();

            return back()
                ->withErrors(['imagens' => 'Envie ao menos uma imagem do boletim.'])
                ->withInput();
        }

        $boletim->imagem = $imagens[0];
        $boletim->texto = $this->montarTexto($boletim, $imagens);
        $boletim->save();

        Flash::success('<i class="fa fa-check"></i> Boletim cadastrado com sucesso');

        return redirect('gercont/boletins')->withInput();
    }

    public function edit(Boletim $boletim)
    {
        return view('boletim/edit', compact('boletim'));
    }

    public function update(BoletimUpdateRequest $request, $id)
    {
        $boletim = Boletim::findOrFail($id);

        $imagensAtuais = $boletim->arquivosImagem();
        $imagensMantidas = $this->imagensMantidas($request, $boletim);
        $enviadas = $this->arquivosEnviados($request);

        if (count($imagensMantidas) + count($enviadas) < 1) {
            return back()
                ->withErrors(['imagens' => 'O boletim precisa de ao menos uma imagem.'])
                ->withInput();
        }

        $data = implode('-', array_reverse(explode('/', $request->dt_publicacao)));
        $nome_arquivo = 'boletim-'.$data;

        // Atualizar PDF se enviado
        if ($request->hasFile('pdf')) {
            // Excluir arquivo antigo se existir
            if ($boletim->arquivo && file_exists(public_path('boletim/'.$boletim->arquivo))) {
                unlink(public_path('boletim/'.$boletim->arquivo));
            }
            
            $pdf = $request->file('pdf');
            $arquivo_pdf = $nome_arquivo.'.'.$pdf->getClientOriginalExtension();
            $pdf->storeAs('', $arquivo_pdf, 'boletim');
            $boletim->arquivo = $arquivo_pdf;
        }

        $imagensNovas = $this->salvarImagens($enviadas, $boletim->id);
        $imagens = $this->ordenarImagens($request, $imagensMantidas, $imagensNovas);

        // Atualizar Áudio se enviado
        if ($request->hasFile('audio')) {
            // Excluir arquivo antigo se existir
            if ($boletim->audio && file_exists(public_path('boletim/'.$boletim->audio))) {
                unlink(public_path('boletim/'.$boletim->audio));
            }
            
            $audio = $request->file('audio');
            $arquivo_audio = $nome_arquivo.'.'.$audio->getClientOriginalExtension();
            $audio->storeAs('', $arquivo_audio, 'boletim');
            $boletim->audio = $arquivo_audio;
        }

        // Atualizar campos básicos
        $boletim->titulo = $request->titulo;
        $boletim->subtitulo = $request->subtitulo;
        $boletim->dt_publicacao = $data;
        $boletim->fl_publicacao = $request->has('fl_publicacao') ? 1 : 0;

        if ($imagens !== $imagensAtuais) {
            foreach (array_diff($imagensAtuais, $imagensMantidas) as $nome) {
                $this->excluirImagemSeExclusiva($nome, $boletim->id);
            }

            $boletim->imagem = $imagens[0];
            $boletim->texto = $this->montarTexto($boletim, $imagens);
        }

        $boletim->save();

        Flash::success('<i class="fa fa-check"></i> Boletim atualizado com sucesso');

        return redirect('gercont/boletins');
    }

    public function destroy($id)
    {
        $boletim = Boletim::findOrFail($id);

        // Excluir arquivos físicos
        if ($boletim->arquivo && file_exists(public_path('boletim/'.$boletim->arquivo))) {
            unlink(public_path('boletim/'.$boletim->arquivo));
        }

        foreach ($boletim->arquivosImagem() as $imagem) {
            $this->excluirImagemSeExclusiva($imagem, $boletim->id);
        }

        if ($boletim->audio && file_exists(public_path('boletim/'.$boletim->audio))) {
            unlink(public_path('boletim/'.$boletim->audio));
        }

        // Excluir registro do banco
        $boletim->delete();

        Flash::success('<i class="fa fa-check"></i> Boletim excluído com sucesso');

        return redirect('gercont/boletins');
    }

    private function arquivosEnviados(Request $request): array
    {
        $enviados = $request->file('imagens', []);

        if ($enviados instanceof \Illuminate\Http\UploadedFile) {
            $enviados = [$enviados];
        }

        if (!is_array($enviados)) {
            return [];
        }

        return array_values(array_filter($enviados, function ($arquivo) {
            return $arquivo instanceof \Illuminate\Http\UploadedFile && $arquivo->isValid();
        }));
    }

    private function imagensMantidas(Request $request, Boletim $boletim): array
    {
        $atuais = $boletim->arquivosImagem();

        if (!$request->boolean('imagens_controle')) {
            return $atuais;
        }

        $mantidas = [];

        foreach ((array) $request->input('imagens_manter', []) as $nome) {
            $nome = basename((string) $nome);
            if ($nome !== '' && in_array($nome, $atuais, true) && !in_array($nome, $mantidas, true)) {
                $mantidas[] = $nome;
            }
        }

        return $mantidas;
    }

    private function salvarImagens(array $arquivos, int $boletimId): array
    {
        $salvos = [];
        $indice = 1;

        foreach ($arquivos as $arquivo) {
            $extensao = strtolower($arquivo->getClientOriginalExtension());
            if (!in_array($extensao, ['jpg', 'jpeg', 'png'], true)) {
                $extensao = 'jpg';
            }

            do {
                $nome = 'boletim-'.$boletimId.'-'.$indice.'.'.$extensao;
                $indice++;
            } while (is_file(public_path('boletim/'.$nome)));

            $arquivo->storeAs('', $nome, 'boletim');
            $salvos[] = $nome;
        }

        return $salvos;
    }

    private function ordenarImagens(Request $request, array $mantidas, array $novas): array
    {
        $ordem = $request->input('imagens_ordem', []);
        $base = array_merge($mantidas, $novas);

        if (!is_array($ordem) || count($ordem) === 0) {
            return $base;
        }

        $resultado = [];

        foreach ($ordem as $item) {
            $item = (string) $item;

            if (strpos($item, 'atual:') === 0) {
                $nome = basename(substr($item, 6));
                if (in_array($nome, $mantidas, true) && !in_array($nome, $resultado, true)) {
                    $resultado[] = $nome;
                }
                continue;
            }

            if (preg_match('/^nova:(\d+)$/', $item, $encontrado)) {
                $indice = (int) $encontrado[1];
                if (isset($novas[$indice]) && !in_array($novas[$indice], $resultado, true)) {
                    $resultado[] = $novas[$indice];
                }
            }
        }

        foreach ($base as $nome) {
            if (!in_array($nome, $resultado, true)) {
                $resultado[] = $nome;
            }
        }

        return $resultado;
    }

    private function montarTexto(Boletim $boletim, array $imagens): string
    {
        $texto = '<p><a href="'.url('boletim/download/'.$boletim->id).'" class="forum-item-title">Clique aqui para baixar</a></p>'."\n";

        foreach ($imagens as $arquivo) {
            $texto .= '<p><img src="'.url('boletim/'.$arquivo).'" width="100%"  alt=""></p>'."\n";
        }

        return $texto;
    }

    private function excluirArquivo(?string $nome): void
    {
        if (!$nome) {
            return;
        }

        $caminho = public_path('boletim/'.basename($nome));
        if (is_file($caminho)) {
            unlink($caminho);
        }
    }

    /**
     * Não apaga o arquivo quando outro boletim ainda aponta para o mesmo nome.
     * Cadastros antigos usavam só a data no nome e podem compartilhar a imagem.
     */
    private function excluirImagemSeExclusiva(string $nome, int $excetoId): void
    {
        $nome = basename($nome);
        if ($nome === '' || $nome === '.' || $nome === '..') {
            return;
        }

        $usada = Boletim::where('id', '!=', $excetoId)
            ->where(function ($query) use ($nome) {
                $query->where('imagem', $nome)
                    ->orWhere('texto', 'like', '%/'.$nome.'"%');
            })
            ->exists();

        if (!$usada) {
            $this->excluirArquivo($nome);
        }
    }
}