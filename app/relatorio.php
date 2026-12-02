<?php
/*
 * Números do CRM para o relatório mensal de tráfego pago (tarefa automática do dia 1º).
 *
 * Só leitura. Pede a chave no cabeçalho X-Chave (nunca na URL, para não ficar em registro de acesso);
 * o servidor guarda só o SHA-256 dela em inc/config.php ('relatorio_hash'). Sem esse campo, o endereço
 * não existe (404). Chave errada 10 vezes na mesma hora, pelo mesmo IP, bloqueia o IP por uma hora.
 *
 *   GET relatorio.php?de=AAAA-MM-DD&ate=AAAA-MM-DD          contagens do período (data de entrada do lead)
 *   GET relatorio.php?de=…&ate=…&lista=1                    + um item por lead, para ler as observações
 *
 * Desde a fase 2 (01/12/2026) sai também o andamento marcado na ficha: visita agendada, visita feita, proposta e
 * próximo contato, por lead (lista), somado na safra (leads.andamento, por corretor) e como atividade do período
 * (atividade_no_periodo: visitas e propostas com data dentro do período, de leads de qualquer mês).
 *
 * Desde 02/12/2026 sai também "site": visitas e cliques no WhatsApp das páginas do site no período, por página
 * (código do imóvel, guia:<slug> ou home) e por origem do acesso. Só contagens.
 *
 * O campo nome do lead não sai daqui. O telefone sai só como "tel": um código (HMAC) que permite cruzar
 * o mesmo número com outras fontes sem revelar o número. As observações saem como foram escritas, com os
 * telefones ocultados; nomes que alguém tenha escrito nelas continuam lá, então a lista é dado pessoal
 * e não vai para o vault nem para relatório (só as contagens tiradas dela).
 */
declare(strict_types=1);

require __DIR__ . '/inc/bootstrap.php';

const REL_TENTATIVAS = 10;
const REL_JANELA = 3600;

function rel_responder(int $codigo, array $dados = []): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    header_remove('X-Powered-By');
    exit(json_encode($dados ?: ['ok' => $codigo < 300], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

/* Mediana de uma lista de números (null se vazia). */
function mediana(array $v): ?float
{
    if (!$v) return null;
    sort($v);
    $n = count($v);
    $m = intdiv($n, 2);
    return round($n % 2 ? $v[$m] : ($v[$m - 1] + $v[$m]) / 2, 1);
}

try {
    $hash = (string)config('relatorio_hash', '');
    if (!preg_match('/^[0-9a-f]{64}$/', $hash) || !instalado()) rel_responder(404);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') rel_responder(405);

    $desde = date('Y-m-d H:i:s', time() - REL_JANELA);
    if ((int)valor('SELECT COUNT(*) FROM tentativas_login WHERE login = ? AND ip = ? AND quando >= ?', ['relatorio', ip(), $desde]) >= REL_TENTATIVAS) rel_responder(429);
    $chave = (string)($_SERVER['HTTP_X_CHAVE'] ?? '');
    if ($chave === '' || !hash_equals($hash, hash('sha256', $chave))) {
        q('INSERT INTO tentativas_login (login, ip, quando) VALUES (?,?,?)', ['relatorio', ip(), agora()]);
        rel_responder(403);
    }

    // Período: padrão = mês passado inteiro.
    $t = strtotime('first day of last month');
    $de = data_iso((string)($_GET['de'] ?? '')) ?? date('Y-m-01', $t);
    $ate = data_iso((string)($_GET['ate'] ?? '')) ?? date('Y-m-t', $t);
    if ($de > $ate) rel_responder(400, ['ok' => false, 'erro' => 'de depois de ate']);

    $leads = q('SELECT l.id, l.entrada, l.telefone, l.imovel_codigo, l.origem, l.utm, l.status, l.motivo_perda, l.corretor_id,
                       l.observacoes, l.criado_em, l.atualizado_em, l.visita_data, l.visita_hora, l.visita_feita_em, l.proposta_em, l.proximo_contato,
                       u.nome AS corretor, u.ativo AS corretor_ativo
                FROM leads l LEFT JOIN usuarios u ON u.id = l.corretor_id
                WHERE l.excluido_em IS NULL AND l.entrada >= ? AND l.entrada <= ?
                ORDER BY l.entrada, l.id', [$de, $ate])->fetchAll();

    // Eventos desses leads: primeira atribuição e primeira ação do próprio corretor.
    $ev = [];
    if ($leads) {
        $ids = array_column($leads, 'id');
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        foreach (q("SELECT lead_id, usuario_id, acao, quando FROM lead_eventos WHERE lead_id IN ($marcas) ORDER BY quando, id", $ids) as $e) {
            $ev[(int)$e['lead_id']][] = $e;
        }
    }

    $limite_parado = date('Y-m-d H:i:s', time() - DIAS_PARADO * 86400);
    $hoje = date('Y-m-d');
    $por_origem = $por_status = $motivos = $cor = $lista = [];
    $vazio_and = ['visita_agendada' => 0, 'visita_feita' => 0, 'proposta' => 0, 'com_proximo_contato' => 0, 'retorno_atrasado' => 0];
    $and = $vazio_and;   // marcações dos leads da safra (entraram no período), como estão hoje
    // Ações do próprio corretor no lead: tudo o que ele grava na ficha.
    $acoes_corretor = ['status', 'observacoes', 'motivo', 'visita_agendada', 'visita_feita', 'proposta', 'proximo_contato', 'desfazer'];
    foreach ($leads as $l) {
        $id = (int)$l['id'];
        $por_origem[$l['origem']] = ($por_origem[$l['origem']] ?? 0) + 1;
        $por_status[$l['status']] = ($por_status[$l['status']] ?? 0) + 1;
        if ($l['status'] === 'perdido') { $m = $l['motivo_perda'] ?: 'Sem motivo'; $motivos[$m] = ($motivos[$m] ?? 0) + 1; }
        $aberto = in_array($l['status'], ['novo', 'andamento'], true);
        $parado = $aberto && $l['atualizado_em'] < $limite_parado;

        // Horas entre a primeira atribuição a este corretor e a primeira ação dele no lead.
        $horas = null;
        if ($l['corretor_id']) {
            $atrib = null;
            foreach ($ev[$id] ?? [] as $e) {
                if ($atrib === null && in_array($e['acao'], ['atribuir', 'importar', 'criar'], true)) $atrib = strtotime($e['quando']);
                if ($atrib !== null && (int)$e['usuario_id'] === (int)$l['corretor_id'] && in_array($e['acao'], $acoes_corretor, true)) {
                    $horas = max(0, round((strtotime($e['quando']) - $atrib) / 3600, 1));
                    break;
                }
            }
        }

        $marcas = ['visita_agendada' => (bool)$l['visita_data'], 'visita_feita' => (bool)$l['visita_feita_em'], 'proposta' => (bool)$l['proposta_em'],
                   'com_proximo_contato' => $aberto && $l['proximo_contato'], 'retorno_atrasado' => $aberto && $l['proximo_contato'] && $l['proximo_contato'] < $hoje];
        foreach ($marcas as $k => $v) if ($v) $and[$k]++;

        $nome = $l['corretor'] ?? 'A distribuir';
        $c = &$cor[$nome];
        $c ??= ['corretor' => $nome, 'ativo' => $l['corretor_id'] ? (bool)$l['corretor_ativo'] : null, 'leads' => 0,
                'por_status' => array_fill_keys(array_keys(STATUS), 0), 'motivos_perda' => [], 'parados' => 0,
                'sem_observacao' => 0, 'com_acao_do_corretor' => 0, 'andamento' => $vazio_and, '_horas' => []];
        $c['leads']++;
        foreach ($marcas as $k => $v) if ($v) $c['andamento'][$k]++;
        $c['por_status'][$l['status']] = ($c['por_status'][$l['status']] ?? 0) + 1;
        if ($l['status'] === 'perdido') { $m = $l['motivo_perda'] ?: 'Sem motivo'; $c['motivos_perda'][$m] = ($c['motivos_perda'][$m] ?? 0) + 1; }
        if ($parado) $c['parados']++;
        if (trim((string)$l['observacoes']) === '') $c['sem_observacao']++;
        if ($horas !== null) { $c['com_acao_do_corretor']++; $c['_horas'][] = $horas; }
        unset($c);

        if (($_GET['lista'] ?? '') === '1') {
            $lista[] = [
                'id' => $id, 'entrada' => $l['entrada'], 'origem' => $l['origem'], 'imovel' => $l['imovel_codigo'],
                'utm' => $l['utm'] ? json_decode((string)$l['utm'], true) : null,
                'status' => $l['status'], 'motivo_perda' => $l['motivo_perda'], 'corretor' => $nome,
                'atualizado_em' => $l['atualizado_em'], 'parado' => $parado, 'horas_ate_primeira_acao' => $horas,
                'visita_agendada' => $l['visita_data'] ? trim($l['visita_data'] . ' ' . (string)$l['visita_hora']) : null,
                'visita_feita_em' => $l['visita_feita_em'], 'proposta_em' => $l['proposta_em'], 'proximo_contato' => $l['proximo_contato'],
                'observacoes' => ocultar_telefones((string)$l['observacoes']),
                'tel' => substr(hash_hmac('sha256', (string)$l['telefone'], $hash), 0, 16),
            ];
        }
    }
    foreach ($cor as &$c) { $c['horas_ate_primeira_acao_mediana'] = mediana($c['_horas']); unset($c['_horas']); }
    unset($c);
    ksort($cor);

    // Atividade no período, de qualquer safra: visitas e propostas cuja data cai entre de e ate (pela marcação atual do lead).
    $no_periodo = [];
    foreach (q("SELECT COALESCE(u.nome, 'A distribuir') AS corretor,
                       SUM(CASE WHEN l.visita_data >= ? AND l.visita_data <= ? THEN 1 ELSE 0 END) AS visitas_agendadas_para_o_periodo,
                       SUM(CASE WHEN l.visita_feita_em >= ? AND l.visita_feita_em <= ? THEN 1 ELSE 0 END) AS visitas_feitas,
                       SUM(CASE WHEN l.proposta_em >= ? AND l.proposta_em <= ? THEN 1 ELSE 0 END) AS propostas
                FROM leads l LEFT JOIN usuarios u ON u.id = l.corretor_id
                WHERE l.excluido_em IS NULL GROUP BY COALESCE(u.nome, 'A distribuir')", [$de, $ate, $de, $ate, $de, $ate]) as $r) {
        $x = array_map('intval', array_diff_key($r, ['corretor' => 1]));
        if (array_sum($x)) $no_periodo[$r['corretor']] = $x;
    }
    ksort($no_periodo);
    $tot_periodo = ['visitas_agendadas_para_o_periodo' => 0, 'visitas_feitas' => 0, 'propostas' => 0];
    foreach ($no_periodo as $x) foreach ($x as $k => $v) $tot_periodo[$k] += $v;

    // Páginas do site no período: visitas e cliques no botão do WhatsApp, por página e por origem (só contagens).
    $site = ['criterio' => 'visita = uma por pessoa, por página, por sessão do navegador; clique = toque num botão de WhatsApp da página',
             'visitas' => 0, 'cliques_whatsapp' => 0, 'por_pagina' => []];
    foreach (q('SELECT pagina, origem, tipo, SUM(n) AS n FROM site_contagem WHERE dia >= ? AND dia <= ? GROUP BY pagina, origem, tipo ORDER BY pagina, origem', [$de, $ate]) as $r) {
        $k = $r['tipo'] === 'visita' ? 'visitas' : 'cliques_whatsapp';
        $o = $r['origem'] === '' ? 'acesso direto' : $r['origem'];
        $p = &$site['por_pagina'][$r['pagina']];
        $p ??= ['visitas' => 0, 'cliques_whatsapp' => 0, 'por_origem' => []];
        $p['por_origem'][$o] ??= ['visitas' => 0, 'cliques_whatsapp' => 0];
        $p['por_origem'][$o][$k] += (int)$r['n'];
        $p[$k] += (int)$r['n'];
        $site[$k] += (int)$r['n'];
        unset($p);
    }

    $saida = [
        'ok' => true,
        'gerado_em' => date('c'),
        'periodo' => ['de' => $de, 'ate' => $ate, 'criterio' => 'data de entrada do lead'],
        'dias_para_parado' => DIAS_PARADO,
        'leads' => ['total' => count($leads), 'por_origem' => $por_origem, 'por_status' => $por_status, 'motivos_perda' => $motivos, 'andamento' => $and],
        'atividade_no_periodo' => ['criterio' => 'data da marcação (visita, visita feita, proposta), leads de qualquer mês de entrada',
                                   'total' => $tot_periodo,
                                   'por_corretor' => $no_periodo],
        'a_distribuir_agora' => (int)valor("SELECT COUNT(*) FROM leads WHERE excluido_em IS NULL AND corretor_id IS NULL AND status IN ('novo','andamento')"),
        'corretores' => array_values($cor),
        'site' => $site,
    ];
    if (($_GET['lista'] ?? '') === '1') $saida['lista'] = $lista;
    rel_responder(200, $saida);
} catch (Throwable $t) {
    error_log('[crm relatorio] ' . get_class($t) . ': ' . $t->getMessage());
    rel_responder(500);
}
