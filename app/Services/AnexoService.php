<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Repositories\AnexoRepository;

class AnexoService
{
    private AnexoRepository $repo;

    public function __construct()
    {
        $this->repo = new AnexoRepository();
    }

    public function processarUploads(array $files, int $chamadoId, int $usuarioId): Result
    {
        if (empty($files)) {
            return Result::error('Nenhum arquivo selecionado.');
        }

        $anexosAtuais = $this->repo->contarPorChamado($chamadoId);
        $vagas = 5 - $anexosAtuais;

        if ($vagas <= 0) {
            return Result::error('Este chamado já atingiu o limite de 5 anexos.');
        }

        $enviados = 0;
        $erros = [];
        $limiteBytes = 5 * 1024 * 1024; // 5 MB

        foreach ($files as $file) {
            if ($enviados >= $vagas) {
                $erros[] = "Limite de 5 fotos atingido.";
                break;
            }

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $erros[] = in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? "A imagem {$file['name']} é grande demais para o servidor."
                    : "Erro no upload do arquivo {$file['name']}.";
                continue;
            }

            // TRAVA DE SEGURANÇA: Limite de Tamanho
            if ($file['size'] > $limiteBytes) {
                $erros[] = "A imagem {$file['name']} excede o limite de 5MB. Tire uma foto com qualidade menor ou compacte a imagem.";
                continue;
            }

            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            $tiposPermitidos = ['image/jpeg', 'image/png', 'image/webp'];

            if (!in_array($mime, $tiposPermitidos)) {
                $erros[] = "Formato inválido no arquivo {$file['name']}.";
                continue;
            }

            // Um arquivo pequeno pode "descomprimir" numa imagem gigante e estourar a memória.
            // Por isso conferimos as dimensões ANTES de decodificar.
            $dim = @getimagesize($file['tmp_name']);
            if (!$dim || $dim[0] > 10000 || $dim[1] > 10000 || ($dim[0] * $dim[1]) > 25000000) {
                $erros[] = "A imagem {$file['name']} tem dimensões grandes demais.";
                continue;
            }

            $image = @imagecreatefromstring(file_get_contents($file['tmp_name']));
            if (!$image) {
                $erros[] = "Não foi possível processar a imagem {$file['name']}.";
                continue;
            }

            // Fotos de câmera guardam a rotação no EXIF; sem isto elas ficariam deitadas/de cabeça para baixo.
            $image = $this->corrigirOrientacao($image, $file['tmp_name'], $mime);

            $largura = imagesx($image);
            $altura = imagesy($image);
            $maxSize = 1000;

            if ($largura > $maxSize || $altura > $maxSize) {
                $ratio = $largura > $altura ? $maxSize / $largura : $maxSize / $altura;
                $novaLargura = (int)($largura * $ratio);
                $novaAltura = (int)($altura * $ratio);
                
                $novaImagem = imagecreatetruecolor($novaLargura, $novaAltura);
                imagealphablending($novaImagem, false);
                imagesavealpha($novaImagem, true);
                imagecopyresampled($novaImagem, $image, 0, 0, 0, 0, $novaLargura, $novaAltura, $largura, $altura);
                imagedestroy($image);
                $image = $novaImagem;
            }

            // Fundo branco: PNG/WebP com transparência não vira preto ao converter para JPEG.
            $flat = imagecreatetruecolor(imagesx($image), imagesy($image));
            imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
            imagecopy($flat, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
            imagedestroy($image);
            $image = $flat;

            ob_start();
            imagejpeg($image, null, 70);
            $conteudo = ob_get_clean();
            imagedestroy($image);

            $this->repo->create([
                'chamado_id' => $chamadoId,
                'usuario_id' => $usuarioId,
                'nome_original' => pathinfo($file['name'], PATHINFO_FILENAME) . '.jpg',
                'mime' => 'image/jpeg',
                'tamanho' => strlen($conteudo),
                'conteudo' => $conteudo
            ]);
            $enviados++;
        }

        if ($enviados > 0 && empty($erros)) {
            return Result::ok("{$enviados} foto(s) anexada(s) com sucesso.");
        } elseif ($enviados > 0 && !empty($erros)) {
            return Result::ok("{$enviados} foto(s) enviada(s). " . implode(' ', $erros));
        }

        return Result::error(implode(' ', $erros));
    }

    /** Aplica a rotação EXIF (só JPEG, e só se a extensão exif existir). */
    private function corrigirOrientacao(\GdImage $image, string $caminho, string $mime): \GdImage
    {
        if ($mime !== 'image/jpeg' || !function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($caminho);
        $orientacao = (int) ($exif['Orientation'] ?? 1);
        $graus = [3 => 180, 6 => -90, 8 => 90][$orientacao] ?? 0;
        if ($graus === 0) {
            return $image;
        }
        $girada = imagerotate($image, $graus, 0);
        if ($girada === false) {
            return $image;
        }
        imagedestroy($image);
        return $girada;
    }
}
