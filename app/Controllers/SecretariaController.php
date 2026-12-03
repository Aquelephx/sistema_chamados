<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\View;
use App\Core\Auth;
use App\Core\Url;
use App\Core\Csrf;
use App\Core\Session;
use App\Models\Secretaria;
use App\Repositories\SecretariaRepository;
use App\Repositories\LocalizacaoRepository;

/**
 * As URLs de secretaria usam o NÚMERO (sequência própria 1,2,3...), nunca o id do banco.
 * Os vínculos internos (chamados, usuários, locais) continuam usando o id.
 */
class SecretariaController
{
    public function index(Request $request): string
    {
        if (!Auth::isAdmin()) { Url::redirect('/chamados'); exit; }

        return View::render('secretarias.index', [
            'secretarias' => (new SecretariaRepository())->all()
        ], 'layouts.main');
    }

    public function create(Request $request): string
    {
        if (!Auth::isAdmin()) { Url::redirect('/chamados'); exit; }
        return View::render('secretarias.novo', [], 'layouts.main');
    }

    public function store(Request $request): string
    {
        if (!Auth::isAdmin() || !Csrf::validate($request->input('_token'))) {
            Url::redirect('/secretarias'); exit;
        }

        $nome = trim((string) $request->input('nome', ''));

        if ($nome === '' || mb_strlen($nome) > 150) {
            return View::render('secretarias.novo', ['erro' => 'Informe o nome da secretaria (até 150 caracteres).'], 'layouts.main');
        }

        $repo = new SecretariaRepository();

        if ($repo->findByNome($nome) !== null) {
            return View::render('secretarias.novo', ['erro' => 'Esta secretaria já está cadastrada.'], 'layouts.main');
        }

        $repo->criarComProximoNumero($nome);
        Session::flash('sucesso', 'Secretaria cadastrada com sucesso.');
        Url::redirect('/secretarias'); exit;
    }

    /** Página exclusiva da secretaria: lista e cadastra os locais dela. */
    public function show(Request $request, string $numero): string
    {
        if (!Auth::isAdmin()) { Url::redirect('/chamados'); exit; }

        $secretaria = $this->resolver($numero);
        return View::render('secretarias.show', [
            'secretaria' => $secretaria,
            'locais' => (new LocalizacaoRepository())->findBySecretaria($secretaria->id),
        ], 'layouts.main');
    }

    public function storeLocal(Request $request, string $numero): string
    {
        if (!Auth::isAdmin()) { Url::redirect('/chamados'); exit; }
        $secretaria = $this->resolver($numero);
        $voltar = '/secretarias/' . $secretaria->numero;

        if (!Csrf::validate($request->input('_token'))) {
            Session::flash('erro', 'Sessão expirada. Tente novamente.');
            Url::redirect($voltar); exit;
        }

        $nome = trim((string) $request->input('nome', ''));
        $repo = new LocalizacaoRepository();

        $erro = null;
        if ($nome === '' || mb_strlen($nome) > 150) {
            $erro = 'Informe o nome do local (até 150 caracteres).';
        } elseif ($repo->findByNome($nome, $secretaria->id) !== null) {
            $erro = 'Este local já está cadastrado nesta secretaria.';
        }

        if ($erro !== null) {
            return View::render('secretarias.show', [
                'secretaria' => $secretaria,
                'locais' => $repo->findBySecretaria($secretaria->id),
                'erro' => $erro,
                'nomeDigitado' => $nome,
            ], 'layouts.main');
        }

        // A secretaria vem da URL, nunca de um campo do formulário.
        $repo->create(['nome' => $nome, 'secretaria_id' => $secretaria->id, 'ativo' => 1]);
        Session::flash('sucesso', 'Local cadastrado em ' . $secretaria->nome . '.');
        Url::redirect($voltar); exit;
    }

    public function alterarStatusLocal(Request $request, string $numero, string $localId): void
    {
        $secretaria = $this->resolverAdminPost($request, $numero);
        $repo = new LocalizacaoRepository();
        $local = $repo->find((int) $localId);

        if ($local && $local->secretaria_id === $secretaria->id) {
            $novo = $local->ativo === 1 ? 0 : 1;
            $repo->update($local->id, ['ativo' => $novo]);
            Session::flash('sucesso', $novo === 1 ? 'Local ativado.' : 'Local desativado.');
        } else {
            Session::flash('erro', 'Local não encontrado nesta secretaria.');
        }

        Url::redirect('/secretarias/' . $secretaria->numero); exit;
    }

    public function destroyLocal(Request $request, string $numero, string $localId): void
    {
        $secretaria = $this->resolverAdminPost($request, $numero);
        $repo = new LocalizacaoRepository();
        $local = $repo->find((int) $localId);

        if ($local && $local->secretaria_id === $secretaria->id) {
            try {
                $repo->delete($local->id);
                Session::flash('sucesso', 'Local excluído com sucesso.');
            } catch (\PDOException $e) {
                Session::flash('erro', 'Não é possível excluir este local pois ele está vinculado a chamados existentes. Tente apenas desativá-lo.');
            }
        } else {
            Session::flash('erro', 'Local não encontrado nesta secretaria.');
        }

        Url::redirect('/secretarias/' . $secretaria->numero); exit;
    }

    public function alterarStatus(Request $request, string $numero): void
    {
        if (!Auth::isAdmin() || !Csrf::validate($request->input('_token'))) {
            Url::redirect('/secretarias'); exit;
        }

        $repo = new SecretariaRepository();
        $secretaria = $repo->findByNumero((int) $numero);

        if ($secretaria) {
            $novoStatus = $secretaria->ativo === 1 ? 0 : 1;
            $repo->update($secretaria->id, ['ativo' => $novoStatus]);
            Session::flash('sucesso', $novoStatus === 1 ? 'Secretaria ativada.' : 'Secretaria desativada.');
        }

        Url::redirect('/secretarias'); exit;
    }

    public function destroy(Request $request, string $numero): void
    {
        if (!Auth::isAdmin() || !Csrf::validate($request->input('_token'))) {
            Url::redirect('/secretarias'); exit;
        }

        $repo = new SecretariaRepository();
        $secretaria = $repo->findByNumero((int) $numero);

        if ($secretaria) {
            try {
                $repo->excluirERenumerar($secretaria->id);
                Session::flash('sucesso', 'Secretaria excluída com sucesso.');
            } catch (\PDOException $e) {
                Session::flash('erro', 'Não é possível excluir esta secretaria pois existem locais ou usuários vinculados a ela. Tente apenas desativá-la.');
            }
        }

        Url::redirect('/secretarias'); exit;
    }

    /** Busca pelo número da URL; 404 se não for número válido ou não existir. */
    private function resolver(string $numero): Secretaria
    {
        $secretaria = ctype_digit($numero) ? (new SecretariaRepository())->findByNumero((int) $numero) : null;
        if ($secretaria === null) {
            http_response_code(404);
            echo View::render('errors.404', [], 'layouts.main');
            exit;
        }
        return $secretaria;
    }

    private function resolverAdminPost(Request $request, string $numero): Secretaria
    {
        if (!Auth::isAdmin()) { Url::redirect('/chamados'); exit; }
        $secretaria = $this->resolver($numero);
        if (!Csrf::validate($request->input('_token'))) {
            Session::flash('erro', 'Sessão expirada. Tente novamente.');
            Url::redirect('/secretarias/' . $secretaria->numero); exit;
        }
        return $secretaria;
    }
}
