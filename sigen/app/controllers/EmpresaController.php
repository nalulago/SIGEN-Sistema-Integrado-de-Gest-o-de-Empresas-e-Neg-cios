<?php
declare(strict_types=1);

/**
 * Permite alterar o nome e o CNPJ da empresa do usuário logado.
 * Apenas administradores podem acessar.
 * O ID da empresa é sempre obtido por Auth::empresaId(), nunca pela requisição.
 */
class EmpresaController extends Controller
{
    public function __construct()
    {
        $this->exigirAdmin();
    }

    public function acaoIndex(): void
    {
        $empresa = (new EmpresaDAO())->buscarPorId(Auth::empresaId());
        if ($empresa === null) {
            $this->naoEncontrado();
        }

        $this->formulario($empresa, [
            'nome' => $empresa->nome,
            'cnpj' => formatar_cnpj($empresa->cnpj),
        ], []);
    }

    public function acaoAtualizar(): void
    {
        $this->exigirPost();

        $dao = new EmpresaDAO();
        $empresa = $dao->buscarPorId(Auth::empresaId());
        if ($empresa === null) {
            $this->naoEncontrado();
        }

        $v = new Validador($_POST);
        $v->obrigatorio('nome', 'Nome da empresa')->tamanho('nome', 'Nome da empresa', 2, 120);
        $v->cnpj('cnpj', 'CNPJ');

        $cnpj = $v->valor('cnpj') !== '' ? Validador::normalizarCnpj($v->valor('cnpj')) : null;
        if ($cnpj !== null && $dao->cnpjEmUso($cnpj, (int) $empresa->id)) {
            $v->erro('cnpj', 'Já existe outra empresa cadastrada com este CNPJ.');
        }

        if (!$v->valido()) {
            $this->formulario($empresa, ['nome' => $v->valor('nome'), 'cnpj' => $v->valor('cnpj')], $v->erros());
            return;
        }

        $empresa->nome = $v->valor('nome');
        $empresa->cnpj = $cnpj;
        $dao->atualizar($empresa);

        Sessao::flash('sucesso', 'Dados da empresa atualizados.');
        $this->redirecionar('empresa/index');
    }

    private function formulario(Empresa $empresa, array $dados, array $erros): void
    {
        $this->view('empresa/index', [
            'titulo'  => 'Minha empresa',
            'empresa' => $empresa,
            'dados'   => $dados,
            'erros'   => $erros,
        ]);
    }
}