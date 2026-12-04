<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\View;
use App\Core\Auth;
use App\Core\Url;
use App\Repositories\RelatorioRepository;
use App\Repositories\UsuarioRepository;
use Shuchkin\SimpleXLSXGen;

class RelatorioController
{
    
    private const PERFIS_EQUIPE = ['tecnico', 'admin'];

    
    private function versaoPublica(array $r): array
    {
        return [
            'chamado_id'       => $r['chamado_id'],
            'chamado_titulo'   => $r['chamado_titulo'],
            'criado_em'        => $r['criado_em'],
            'tipo'             => $r['tipo'],
            'tempo_min'        => $r['tempo_min'],
            'localizacao_nome' => $r['localizacao_nome'],
            'sla_cumprido'     => $r['sla_cumprido'],
        ];
    }

    public function index(Request $request): string
    {
        $perfil = Auth::user()->perfil;
        $publico = $perfil === 'painel';
        if (!$publico && !in_array($perfil, self::PERFIS_EQUIPE, true)) {
            Url::redirect('/chamados'); exit;
        }

        $filtros = [
            'data_inicio' => $request->query('data_inicio', ''),
            'data_fim' => $request->query('data_fim', ''),
            'tipo' => $request->query('tipo', ''),
            'tecnico_id' => $publico ? 0 : (int) $request->query('tecnico_id', 0)
        ];

        $repo = new RelatorioRepository();
        $relatorios = $repo->buscarComFiltros(
            $filtros['data_inicio'], 
            $filtros['data_fim'], 
            $filtros['tipo'], 
            $filtros['tecnico_id']
        );

        if ($publico) {
            $relatorios = array_map(fn($r) => $this->versaoPublica($r), $relatorios);
            $tecnicos = [];
        } else {
            $userRepo = new UsuarioRepository();
            $tecnicos = array_filter($userRepo->all(), fn($u) => in_array($u->perfil, self::PERFIS_EQUIPE, true));
        }

        $listas = require dirname(__DIR__, 2) . '/config/listas.php';

        return View::render('relatorios.index', [
            'relatorios' => $relatorios,
            'filtros' => $filtros,
            'tecnicos' => $tecnicos,
            'tipos' => $listas['tipos_chamado'],
            'publico' => $publico
        ], 'layouts.main');
    }

    public function exportar(Request $request): void
    {
        if (!in_array(Auth::user()->perfil, ['tecnico', 'admin'])) {
            Url::redirect('/chamados'); exit;
        }

        $dataInicio = $request->query('data_inicio', '');
        $dataFim = $request->query('data_fim', '');
        $tipo = $request->query('tipo', '');
        $tecnicoId = (int) $request->query('tecnico_id', 0);

        $repo = new RelatorioRepository();
        $relatorios = $repo->buscarComFiltros($dataInicio, $dataFim, $tipo, $tecnicoId);

        $dados = [];
        
        $dados[] = ['<style bgcolor="#1D4A8F" color="#FFFFFF" font-size="16" font-style="bold" border="1">SISATI - SISTEMA DE SERVIÇOS E ATENDIMENTO DE TI - CGTI/SEAD</style>', '', '', '', '', '', '', '', '', '', '', '', '', ''];
        
        $dados[] = ['<style color="#555555" font-style="italic" border="1">Relatório gerado em: ' . date('d/m/Y \à\s H:i') . '</style>', '', '', '', '', '', '', '', '', '', '', '', '', ''];
        
        $dados[] = ['', '', '', '', '', '', '', '', '', '', '', '', '', ''];

        
        $estiloHeader = '<style bgcolor="#0F172A" color="#FFFFFF" font-style="bold" border="1">';
        $dados[] = [
            $estiloHeader . 'Nº Chamado</style>',
            $estiloHeader . 'Data/Hora Abertura</style>',
            $estiloHeader . 'Solicitante</style>',
            $estiloHeader . 'Departamento</style>',
            $estiloHeader . 'Categoria</style>',
            $estiloHeader . 'Prioridade</style>',
            $estiloHeader . 'Descrição do Problema</style>',
            $estiloHeader . 'Prazo SLA (Limite)</style>',
            $estiloHeader . 'Data Fechamento</style>',
            $estiloHeader . 'Tempo Total</style>',
            $estiloHeader . 'SLA Cumprido</style>',
            $estiloHeader . 'Equipamento</style>',
            $estiloHeader . 'Mensagem Pública</style>',
            $estiloHeader . 'Notas Internas de TI</style>'
        ];

        
        foreach ($relatorios as $r) {
            $dataAbertura = strtotime($r['chamado_criado_em']);
            $prazoSegundos = $r['prazo_horas'] * 3600;
            $dataLimite = date('d/m/Y H:i', $dataAbertura + $prazoSegundos);

            $tempoMin = (int) $r['tempo_min'];
            $horas = floor($tempoMin / 60);
            $minutos = $tempoMin % 60;
            $tempoFormatado = ($horas > 0 ? "{$horas}h " : "") . "{$minutos}min";
            if ($horas === 0 && $minutos === 0) $tempoFormatado = '0min';

            
            $estiloSla = $r['sla_cumprido'] === 'Sim' 
                ? '<style color="#059669" font-style="bold" border="1">' . $r['sla_cumprido'] . '</style>' 
                : '<style color="#DC2626" font-style="bold" border="1">' . $r['sla_cumprido'] . '</style>';

            
            $neutralizar = function($texto) {
                $texto = (string) $texto;
                return ($texto !== '' && strpos("=+-@\t\r", $texto[0]) !== false) ? "'" . $texto : $texto;
            };

            $estiloNormal = '<style border="1" vertical-align="top" wrap-text="1">';
            
            $dados[] = [
                '<style border="1">#' . $r['chamado_id'] . '</style>',
                '<style border="1">' . date('d/m/Y H:i', $dataAbertura) . '</style>',
                $estiloNormal . htmlspecialchars($neutralizar($r['solicitante_nome'])) . '</style>',
                $estiloNormal . htmlspecialchars($neutralizar($r['localizacao_nome'] ?? 'Não informado')) . '</style>',
                $estiloNormal . htmlspecialchars($neutralizar($r['tipo'])) . '</style>',
                '<style border="1">' . ucfirst($neutralizar($r['chamado_prioridade'])) . '</style>',
                $estiloNormal . htmlspecialchars($neutralizar($r['chamado_descricao'])) . '</style>',
                '<style border="1">' . $dataLimite . '</style>',
                '<style border="1">' . date('d/m/Y H:i', strtotime($r['chamado_fechado_em'] ?? $r['criado_em'])) . '</style>',
                '<style border="1">' . $tempoFormatado . '</style>',
                $estiloSla,
                $estiloNormal . htmlspecialchars($neutralizar($r['equipamento'] ?? 'Nenhum')) . '</style>',
                $estiloNormal . htmlspecialchars($neutralizar(str_replace(["\r", "\n"], ' ', (string) ($r['solucao_publica'] ?? '')))) . '</style>',
                $estiloNormal . htmlspecialchars($neutralizar(str_replace(["\r", "\n"], ' ', $r['solucao']))) . '</style>'
            ];
        }

        $xlsx = SimpleXLSXGen::fromArray($dados);
        
        $xlsx->mergeCells('A1:N1');
        $xlsx->mergeCells('A2:N2');

        
        $xlsx->setColWidth(1, 12); 
        $xlsx->setColWidth(2, 18); 
        $xlsx->setColWidth(3, 20); 
        $xlsx->setColWidth(4, 20); 
        $xlsx->setColWidth(5, 15); 
        $xlsx->setColWidth(6, 12); 
        $xlsx->setColWidth(7, 40); 
        $xlsx->setColWidth(8, 18); 
        $xlsx->setColWidth(9, 18); 
        $xlsx->setColWidth(10, 12); 
        $xlsx->setColWidth(11, 14); 
        $xlsx->setColWidth(12, 15); 
        $xlsx->setColWidth(13, 40); 
        $xlsx->setColWidth(14, 40); 

        $xlsx->downloadAs('relatorio_chamados_' . date('Y-m-d') . '.xlsx');
        exit;
    }
}
