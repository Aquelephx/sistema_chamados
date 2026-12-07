<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Repositories\ChamadoRepository;

class ChamadoService
{
    private ChamadoRepository $chamados;

    public function __construct()
    {
        $this->chamados = new ChamadoRepository();
    }

    public function abrir(string $titulo, string $descricao, int $solicitanteId, ?int $localizacaoId = null, ?int $secretariaId = null, string $nomeSolicitante = ''): Result
    {
        $titulo = trim($titulo);
        $descricao = trim($descricao);

        if (empty($titulo) || empty($descricao)) {
            return Result::error('O título e a descrição são obrigatórios.');
        }


        $nomeSolicitante = trim(preg_replace('/\s+/', ' ', $nomeSolicitante));
        if ($nomeSolicitante === '') {
            return Result::error('Informe o seu nome.');
        }
        if (mb_strlen($nomeSolicitante) > 150) {
            return Result::error('O nome pode ter no máximo 150 caracteres.');
        }

        if (empty($localizacaoId)) {
            return Result::error('Você precisa selecionar o local do problema.');
        }

        if ($secretariaId !== null) {
            $local = (new \App\Repositories\LocalizacaoRepository())->find($localizacaoId);
            if ($local === null || $local->secretaria_id !== $secretariaId) {
                return Result::error('Esse local não pertence à sua secretaria.');
            }
        }

        $id = $this->chamados->create([
            'titulo' => $titulo,
            'descricao' => $descricao,
            'solicitante_id' => $solicitanteId,
            'localizacao_id' => $localizacaoId,
            'secretaria_id' => $secretariaId,
            'nome_solicitante' => $nomeSolicitante,
            'status' => 'aberto',
            'prioridade' => 'media'
        ]);

        return Result::ok($id);
    }
}
