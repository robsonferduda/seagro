<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Boletim extends Model
{
    use SoftDeletes;

    protected $connection = 'mysql';
    protected $table = 'boletim';

    protected $fillable = ['id','titulo','subtitulo','texto','dt_publicacao','arquivo','imagem','audio','fl_publicacao','acessos','downloads'];

    /**
     * Nomes dos arquivos de imagem, na ordem em que aparecem na página do boletim.
     * Boletins antigos podem ter a imagem só no HTML de texto.
     */
    public function arquivosImagem(): array
    {
        $arquivos = [];

        if ($this->texto && preg_match_all('/<img[^>]+src="([^"]+)"/i', $this->texto, $encontradas)) {
            foreach ($encontradas[1] as $src) {
                $caminho = parse_url($src, PHP_URL_PATH) ?: $src;
                $nome = basename($caminho);
                if ($nome !== '' && $nome !== '.' && $nome !== '..') {
                    $arquivos[] = $nome;
                }
            }
        }

        if ($this->imagem && !in_array($this->imagem, $arquivos, true)) {
            array_unshift($arquivos, $this->imagem);
        }

        return array_values(array_unique($arquivos));
    }

    public function urlImagem()
    {
        $arquivos = $this->arquivosImagem();

        return $arquivos ? asset('boletim/' . $arquivos[0]) : null;
    }

}