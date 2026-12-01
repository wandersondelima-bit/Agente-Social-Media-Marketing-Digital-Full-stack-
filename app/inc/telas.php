<?php
/* Telas. Todo valor vindo do banco ou do usuário passa por e() antes de ir para o HTML. */
declare(strict_types=1);

const SPRITE = '<svg class="sprite" width="0" height="0" aria-hidden="true">
<symbol id="i-marca" viewBox="0 0 48 48"><g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="24" cy="24" r="22" stroke-width="1.15"/><circle cx="24" cy="24" r="18.4" stroke-width=".6" opacity=".55"/><path d="M15.5 31.5V16.8l8.5 10.4 8.5-10.4v14.7" stroke-width="1.75"/></g></symbol>
<symbol id="i-wa" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 20.5l1.3-4.2A8.5 8.5 0 1 1 8 19.4z"/><path d="M9 8.6c0 3.3 2.9 6.2 6.2 6.2l1.1-1.5-2-1.1-.9.8c-.9-.4-1.9-1.4-2.3-2.3l.8-.9-1.1-2z" stroke-width="1.4"/></g></symbol>
</svg>';
const MARCA = '<span class="mark" aria-hidden="true"><svg><use href="#i-marca"/></svg></span><span class="t"><strong>Marcelo Osawa</strong><span>Imóveis</span></span>';

function pagina(string $titulo, string $corpo, string $classe = ''): void
{
    cabecalhos();
    header('Content-Type: text/html; charset=utf-8');
    $b = e(base());
    $v = (string)@filemtime(dirname(__DIR__) . '/assets/app.css');
    $aviso = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8">',
        '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">',
        '<meta name="robots" content="noindex, nofollow"><meta name="csrf" content="', e(csrf()), '">',
        '<title>', e($titulo), ' · Leads · Marcelo Osawa Imóveis</title>',
        '<link rel="icon" href="', $b, '/assets/favicon.svg">',
        // Ícone e nome ao "Adicionar à Tela de Início" (sem isso o iPhone desenha a 1ª letra do título)
        '<link rel="apple-touch-icon" href="', $b, '/assets/apple-touch-icon.png">',
        '<link rel="manifest" href="', $b, '/assets/manifest.json">',
        '<meta name="apple-mobile-web-app-title" content="Leads"><meta name="application-name" content="Leads">',
        '<meta name="theme-color" content="#EFECE4" media="(prefers-color-scheme: light)">',
        '<meta name="theme-color" content="#141719" media="(prefers-color-scheme: dark)">',
        '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>',
        '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&amp;display=swap">',
        '<link rel="stylesheet" href="', $b, '/assets/app.css?v=', $v, '">',
        '</head><body class="', e($classe), '" data-base="', $b, '">', SPRITE, $corpo,
        '<div class="toast', ($aviso && $aviso[0] === 'erro' ? ' erro' : ''), '" id="toast" role="status"', ($aviso ? '' : ' hidden'), '>', e($aviso[1] ?? ''), '</div>',
        '<script src="', $b, '/assets/app.js?v=', $v, '" defer></script></body></html>';
}

function topo(array $u, string $atual): string
{
    $menu = '';
    if (ve_tudo($u)) {
        $itens = $u['papel'] === 'admin' ? ['leads' => 'Leads', 'painel' => 'Painel', 'usuarios' => 'Usuários', 'importar' => 'Importar', 'exportar' => 'Exportar', 'registros' => 'Registros'] : ['leads' => 'Leads', 'painel' => 'Painel', 'exportar' => 'Exportar'];
        $menu = '<nav class="menu" aria-label="Seções"><div class="wrap">';
        foreach ($itens as $r => $t) $menu .= '<a href="' . e(url($r)) . '"' . ($r === $atual ? ' aria-current="page"' : '') . '>' . $t . '</a>';
        $menu .= '</div></nav>';
    }
    return '<header class="top"><div class="wrap"><a class="brand" href="' . e(url('leads')) . '" title="Lista de leads">' . MARCA . '</a>'
        . '<form class="who" method="post" action="' . e(url('sair')) . '">' . campo_csrf() . '<span>' . e($u['nome']) . (so_leitura($u) ? ' · Gerente' : '') . '</span><button type="submit">Sair</button></form>'
        . '</div></header>' . $menu;
}

function tela_mensagem(string $titulo, string $msg): void
{
    $u = null;
    try { $u = usuario(); } catch (Throwable $t) {}
    pagina($titulo, ($u ? topo($u, '') : '') . '<main><div class="wrap"><div class="head"><div><h1>' . e($titulo) . '</h1><p class="muted">' . e($msg) . '</p></div></div>'
        . '<a class="btn btn-ghost" href="' . e(url('leads')) . '">Voltar para os leads</a></div></main>');
}

function tela_login(): void
{
    $corpo = '<div class="login"><div class="wrap"><div class="cx"><div class="brand">' . MARCA . '</div>'
        . '<form method="post" action="' . e(url('entrar')) . '">' . campo_csrf() . '<h1>Gestão de leads</h1>'
        . '<div><label for="l-user">Login</label><input id="l-user" name="login" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus></div>'
        . '<div><label for="l-pass">Senha</label><input id="l-pass" name="senha" type="password" autocomplete="current-password" required></div>'
        . '<button class="btn btn-gold" type="submit">Entrar</button>'
        . '<p class="ajuda">Esqueceu a senha? Peça uma nova ao administrador.</p></form></div></div></div>';
    pagina('Entrar', $corpo, 'p-login');
}

function tela_instalar(): void
{
    $corpo = '<div class="login"><div class="wrap"><div class="cx"><div class="brand">' . MARCA . '</div>'
        . '<form method="post" action="' . e(url('instalar')) . '">' . campo_csrf() . '<h1>Instalação</h1>'
        . '<div><label for="i-chave">Chave de instalação</label><input id="i-chave" name="chave" type="password" autocomplete="off" required></div>'
        . '<div><label for="i-nome">Nome do primeiro administrador</label><input id="i-nome" name="nome" required></div>'
        . '<div><label for="i-login">Login</label><input id="i-login" name="login" autocapitalize="none" spellcheck="false" required></div>'
        . '<div><label for="i-senha">Senha (' . SENHA_MIN . ' caracteres ou mais)</label><input id="i-senha" name="senha" type="password" autocomplete="new-password" required></div>'
        . '<button class="btn btn-gold" type="submit">Instalar</button>'
        . '<p class="ajuda">A chave está no arquivo de configuração do servidor.</p></form></div></div></div>';
    pagina('Instalação', $corpo, 'p-login');
}

function opcoes(array $lista, $sel, ?string $vazio = null): string
{
    $h = $vazio !== null ? '<option value="">' . e($vazio) . '</option>' : '';
    $simples = array_is_list($lista);   // lista simples: o texto é o próprio valor; com chaves: a chave é o valor
    foreach ($lista as $v => $t) {
        if ($simples) $v = $t;
        $h .= '<option value="' . e($v) . '"' . ((string)$v === (string)$sel ? ' selected' : '') . '>' . e($t) . '</option>';
    }
    return $h;
}

/* ---------- Histórico do lead (linha do tempo na ficha; ideia do CRM do Sistema de Iscas) ---------- */
const HIST_MAX = 15;   // eventos mostrados por lead; os mais antigos ficam resumidos numa linha

/* Eventos dos leads listados, do mais novo para o mais antigo, numa consulta só. */
function historicos(array $ids): array
{
    $r = [];
    foreach (array_chunk(array_values(array_unique($ids)), 400) as $parte) {
        $marcas = implode(',', array_fill(0, count($parte), '?'));
        foreach (q("SELECT e.lead_id, e.usuario_id, e.acao, e.detalhe, e.quando, u.nome AS quem FROM lead_eventos e LEFT JOIN usuarios u ON u.id = e.usuario_id
                    WHERE e.lead_id IN ($marcas) ORDER BY e.quando DESC, e.id DESC", $parte) as $ev) {
            $r[(int)$ev['lead_id']][] = $ev;
        }
    }
    return $r;
}

/* O evento em palavras. O detalhe vem do banco e passa por e() na hora de montar o HTML. */
function texto_evento(array $ev): string
{
    $d = trim((string)$ev['detalhe']);
    switch ($ev['acao']) {
        case 'criar':
            if ($ev['usuario_id'] === null) return 'Entrou pelo site' . ($d !== '' ? ' · ' . preg_replace('/^pelo site · /u', '', $d) : '');
            return 'Cadastrado no CRM';
        case 'importar': return 'Importado da planilha';
        case 'status': return 'Status: ' . $d;
        case 'motivo': return 'Motivo da perda: ' . $d;
        case 'observacoes': return $d !== '' ? 'Observações: ' . $d : 'Observações atualizadas';
        case 'visita_agendada': return 'Visita agendada para ' . $d;
        case 'visita_feita': return 'Visita feita' . ($d !== '' ? ' em ' . $d : '');
        case 'proposta': return 'Proposta' . ($d !== '' ? ' em ' . $d : '');
        case 'proximo_contato': return 'Próximo contato: ' . $d;
        case 'desfazer': return 'Desfeito: ' . $d;
        case 'atribuir': return $d === 'A distribuir' || $d === '' ? 'Voltou para A distribuir' : 'Atribuído a ' . $d;
        case 'editar': return 'Dados do lead editados';
        case 'excluir': return 'Lead excluído';
        case 'restaurar': return 'Lead restaurado';
        case 'site_repetido':
            $extra = trim((string)preg_replace('/^enviou o formulário de novo ?·? ?/u', '', $d));
            return 'Pediu de novo pelo site' . ($extra !== '' ? ' · ' . $extra : '');
    }
    return $ev['acao'] . ($d !== '' ? ' · ' . $d : '');
}

function bloco_historico(array $evs, bool $ocultar = false): string
{
    if (!$evs) return '';
    $n = count($evs);
    $li = '';
    foreach (array_slice($evs, 0, HIST_MAX) as $ev) {
        $t = strtotime((string)$ev['quando']);
        $quem = $ev['usuario_id'] !== null ? ((string)($ev['quem'] ?? '') ?: 'usuário removido') : '';
        $li .= '<li><span class="h-q num">' . e($t ? date('d/m/Y H:i', $t) : '') . '</span><span class="h-o">' . e($ocultar ? ocultar_telefones(texto_evento($ev)) : texto_evento($ev))
            . ($quem !== '' ? ' <span class="muted">· ' . e($quem) . '</span>' : '') . '</span></li>';
    }
    if ($n > HIST_MAX) $li .= '<li class="h-mais muted">E mais ' . ($n - HIST_MAX) . ' ' . ($n - HIST_MAX === 1 ? 'registro anterior' : 'registros anteriores') . '.</li>';
    return '<details class="hist"><summary>Histórico <span class="muted num">(' . $n . ')</span></summary><ol>' . $li . '</ol></details>';
}

/* ---------- Andamento do atendimento (fase 2): visita agendada, visita feita, proposta, próximo contato ---------- */
function data_curta(?string $iso, bool $semana = true): string
{
    $t = $iso ? strtotime($iso) : false;
    return $t ? ($semana ? dia_semana($iso) . ' ' : '') . date('d/m', $t) : '';
}
function retorno_txt(string $d): array   // [texto, classe]
{
    $hoje = date('Y-m-d');
    if ($d < $hoje) return ['Retorno atrasado · ' . data_curta($d, false), 'atraso'];
    if ($d === $hoje) return ['Retornar hoje', 'hoje'];
    if ($d === date('Y-m-d', strtotime('+1 day'))) return ['Retornar amanhã', ''];
    return ['Retornar ' . data_curta($d), ''];
}
/* A etapa mais avançada do lead, para a etiqueta da lista: proposta > visitou > visita agendada. */
function etapa_lead(array $l): ?array   // [texto, classe]
{
    $hoje = date('Y-m-d');
    $vd = (string)($l['visita_data'] ?? ''); $vf = (string)($l['visita_feita_em'] ?? ''); $pr = (string)($l['proposta_em'] ?? '');
    if ($pr !== '') return ['Proposta ' . data_curta($pr, false), 'prop'];
    if ($vd !== '' && ($vf === '' || $vd > $vf)) {
        $hora = (string)($l['visita_hora'] ?? '');
        return $vd >= $hoje ? ['Visita ' . data_curta($vd) . ($hora !== '' ? ' ' . $hora : ''), 'vis'] : ['Visita de ' . data_curta($vd, false) . ': foi feita?', 'atraso'];
    }
    if ($vf !== '') return ['Visitou ' . data_curta($vf, false), 'ok'];
    return null;
}
function tags_andamento(array $l): string
{
    $t = '';
    if ($x = etapa_lead($l)) $t .= '<span class="tag ' . $x[1] . '">' . e($x[0]) . '</span>';
    if (!empty($l['proximo_contato']) && in_array($l['status'], ['novo', 'andamento'], true)) {
        [$txt, $cl] = retorno_txt((string)$l['proximo_contato']);
        $t .= '<span class="tag ret' . ($cl ? ' ' . $cl : '') . '">' . e($txt) . '</span>';
    }
    return '<span class="tags" data-tags>' . $t . '</span>';
}
/* O bloco Andamento da ficha. Com $leitura (gerente, lixeira) só mostra; senão, cada item é um botão. */
function bloco_andamento(array $l, bool $leitura): string
{
    $hoje = date('Y-m-d');
    $vd = (string)($l['visita_data'] ?? ''); $hora = (string)($l['visita_hora'] ?? '');
    $val = [
        'visita_agendada' => $vd !== '' ? data_curta($vd) . '/' . date('Y', strtotime($vd)) . ($hora !== '' ? ' · ' . $hora : '') : '',
        'visita_feita' => !empty($l['visita_feita_em']) ? data_br($l['visita_feita_em']) : '',
        'proposta' => !empty($l['proposta_em']) ? data_br($l['proposta_em']) : '',
        'proximo_contato' => !empty($l['proximo_contato']) ? data_curta($l['proximo_contato']) . '/' . date('Y', strtotime($l['proximo_contato'])) : '',
    ];
    $atraso = ['proximo_contato' => !empty($l['proximo_contato']) && $l['proximo_contato'] < $hoje && in_array($l['status'], ['novo', 'andamento'], true)];
    $vazio = ['visita_agendada' => 'Escolher data', 'visita_feita' => 'Marcar hoje', 'proposta' => 'Marcar hoje', 'proximo_contato' => 'Escolher data'];
    $abre = ['visita_agendada' => true, 'proximo_contato' => true];
    $itens = '';
    foreach (ANDAMENTO as $k => $rot) {
        $on = $val[$k] !== '';
        if ($leitura) {
            $itens .= '<div class="and-it' . ($on ? ' on' : '') . '"><span class="and-r">' . e($rot) . '</span><span class="and-v num">' . ($on ? e($val[$k]) : '<span class="muted">Não marcado</span>') . '</span></div>';
            continue;
        }
        if (!$on) {
            $itens .= '<button type="button" class="and-it" ' . (isset($abre[$k]) ? 'data-abre="' . $k . '"' : 'data-marca="' . $k . '"') . '>'
                . '<span class="and-r">' . e($rot) . '</span><span class="and-v">' . $vazio[$k] . '</span></button>';
            continue;
        }
        $itens .= '<div class="and-it on' . (!empty($atraso[$k]) ? ' atraso' : '') . '"><span class="and-r">' . e($rot) . '</span><span class="and-v num">' . e($val[$k]) . (!empty($atraso[$k]) ? ' · atrasado' : '') . '</span>'
            . '<span class="and-x">' . (isset($abre[$k]) ? '<button type="button" data-abre="' . $k . '">Trocar</button>' : '')
            . '<button type="button" data-desfaz="' . $k . '">' . ($k === 'proximo_contato' ? 'Limpar' : 'Desfazer') . '</button></span></div>';
    }
    $h = '<div class="and" data-and><span class="rotulo">Andamento do atendimento</span><div class="and-g' . ($leitura ? ' leitura' : '') . '">' . $itens . '</div>';
    if ($leitura) return $h . '</div>';
    $id = (int)$l['id'];
    $min = date('Y-m-d', strtotime('-60 days')); $max = date('Y-m-d', strtotime('+365 days'));
    $h .= '<div class="and-form" data-form="visita_agendada" hidden><div class="and-campos">'
        . '<div><label for="vd-' . $id . '">Data da visita</label><input class="campo" type="date" id="vd-' . $id . '" data-data min="' . $min . '" max="' . $max . '" value="' . e($vd) . '"></div>'
        . '<div><label for="vh-' . $id . '">Hora <span class="muted">(opcional)</span></label><input class="campo" type="time" id="vh-' . $id . '" data-hora step="900" value="' . e($hora) . '"></div></div>'
        . '<div class="acoes"><button type="button" class="btn btn-primary btn-small" data-marca="visita_agendada">Salvar visita</button><button type="button" class="btn btn-ghost btn-small" data-fecha>Cancelar</button></div></div>';
    $h .= '<div class="and-form" data-form="proximo_contato" hidden><div class="and-atalhos">'
        . '<button type="button" class="chip" data-marca="proximo_contato" data-dias="1">Amanhã</button>'
        . '<button type="button" class="chip" data-marca="proximo_contato" data-dias="3">Em 3 dias</button>'
        . '<button type="button" class="chip" data-marca="proximo_contato" data-dias="7">Em 1 semana</button>'
        . '<button type="button" class="chip" data-marca="proximo_contato" data-dias="15">Em 15 dias</button></div>'
        . '<div class="and-campos"><div><label for="pc-' . $id . '">Ou escolha a data</label><input class="campo" type="date" id="pc-' . $id . '" data-data min="' . $hoje . '" max="' . $max . '"></div></div>'
        . '<div class="acoes"><button type="button" class="btn btn-primary btn-small" data-marca="proximo_contato">Salvar data</button><button type="button" class="btn btn-ghost btn-small" data-fecha>Cancelar</button></div></div>';
    return $h . '</div>';
}

function linha_lead(array $l, string $modo, array $cors, bool $lixeira, array $hist = []): string
{
    $id = (int)$l['id'];
    $adm = $modo === 'admin';
    $leitura = $modo === 'gerente' || $lixeira;      // gerente nunca altera; na lixeira ninguém altera o lead
    $geral = $modo !== 'corretor';
    $cor_nome = (string)($l['corretor'] ?? '') !== '' ? (string)$l['corretor'] : 'A distribuir';
    $sub = $geral ? '<span class="sub" data-cor>' . e($cor_nome) . '</span>' : '';
    $h = '<li class="lead" data-id="' . $id . '"><div class="linha">'
        . '<button type="button" class="abrir" aria-expanded="false" aria-controls="det-' . $id . '">'
        . '<span class="dt num">' . e(substr(data_br($l['entrada']), 0, 5)) . '</span><span class="nm"><span class="n1">' . e($l['nome']) . '</span>' . $sub . '</span></button>';
    if ($leitura) {
        $h .= '<span class="st fixo" data-s="' . e($l['status']) . '"><span>' . e(STATUS[$l['status']] ?? '') . '</span></span>';
    } else {
        $h .= '<span class="st" data-s="' . e($l['status']) . '"><select aria-label="Status de ' . e($l['nome']) . '" data-acao="lead_status">' . opcoes(STATUS, $l['status']) . '</select></span>';
    }
    $h .= tags_andamento($l) . '</div><div class="det" id="det-' . $id . '" hidden><dl class="dados">'
        // O gerente vê o telefone parcial, na ficha, nas observações e no histórico; o número completo fica com corretor e admin.
        . '<div><dt>WhatsApp</dt><dd class="num">' . e($modo === 'gerente' ? telefone_parcial($l['telefone']) : telefone_fmt($l['telefone'])) . '</dd></div>'
        . '<div><dt>Imóvel de referência</dt><dd>';
    $rot = trim((string)$l['imovel_titulo']) . ($l['imovel_codigo'] ? ' (cód. ' . $l['imovel_codigo'] . ')' : '');
    if ($l['imovel_url']) $h .= '<a href="' . e($l['imovel_url']) . '" target="_blank" rel="noopener">' . e($rot) . '</a>';
    else $h .= $rot !== '' ? e($rot) : '<span class="muted">Não informado</span>';
    $h .= '</dd></div><div><dt>Origem</dt><dd>' . e($l['origem']) . ($l['interesse'] ? ' · ' . e($l['interesse']) : '') . '</dd></div>'
        . '<div><dt>Entrada</dt><dd class="num">' . e(data_br($l['entrada'])) . '</dd></div>';
    if ($geral && $leitura) {
        $h .= '<div><dt>Corretor</dt><dd>' . e($cor_nome) . '</dd></div>'
            . '<div><dt>Última atualização</dt><dd class="num">' . e(data_br($l['atualizado_em'])) . '</dd></div>';
        if ($l['status'] === 'perdido') $h .= '<div><dt>Motivo da perda</dt><dd>' . ($l['motivo_perda'] ? e($l['motivo_perda']) : '<span class="muted">Não informado</span>') . '</dd></div>';
    }
    $h .= '</dl>';
    if ($modo !== 'gerente') {
        $h .= '<div class="acoes"><a class="btn btn-gold" href="https://wa.me/55' . e($l['telefone']) . '" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="#i-wa"/></svg>Abrir WhatsApp</a></div>';
    }
    $h .= bloco_andamento($l, $leitura);
    if ($leitura) {
        $h .= '<div class="obs"><span class="rotulo">Observações</span>'
            . ($l['observacoes'] !== '' ? '<p class="obs-lida">' . nl2br(e($modo === 'gerente' ? ocultar_telefones($l['observacoes']) : $l['observacoes'])) . '</p>' : '<p class="obs-lida muted">Sem observações.</p>') . '</div>';
        if ($lixeira && $adm) {
            $h .= '<form method="post" action="' . e(url('lead_restaurar')) . '" class="acoes">' . campo_csrf() . '<input type="hidden" name="id" value="' . $id . '"><button class="btn btn-primary btn-small" type="submit">Restaurar lead</button></form>'
                . '<form method="post" action="' . e(url('lead_apagar')) . '" class="acoes confirma">' . campo_csrf() . '<input type="hidden" name="id" value="' . $id . '">'
                . '<button class="btn btn-ghost btn-small btn-danger" type="submit" data-confirma="Confirmar: apagar para sempre">Excluir definitivamente</button></form>'
                . '<p class="dica">Excluir definitivamente apaga o lead e o histórico dele do banco. Não dá para desfazer.</p>';
        }
        return $h . bloco_historico($hist, $modo === 'gerente') . '</div></li>';
    }
    $h .= '<div class="motivo" data-motivo' . ($l['status'] === 'perdido' ? '' : ' hidden') . '><label for="mot-' . $id . '">Motivo da perda</label>'
        . '<select class="campo" id="mot-' . $id . '" data-acao="lead_motivo">' . opcoes(MOTIVOS, $l['motivo_perda'], 'Escolha o motivo') . '</select></div>';
    if ($adm) {
        $lista = $cors;
        if ($l['corretor_id'] && !isset($lista[(int)$l['corretor_id']])) $lista[(int)$l['corretor_id']] = ($l['corretor'] ?? 'Corretor') . ' (desativado)';
        $h .= '<div class="motivo"><label for="cor-' . $id . '">Corretor responsável</label><select class="campo" id="cor-' . $id . '" data-acao="lead_atribuir">'
            . opcoes($lista, $l['corretor_id'], 'A distribuir') . '</select></div>';
    }
    $h .= '<div class="obs"><label for="obs-' . $id . '">Observações</label>'
        . '<textarea class="campo" id="obs-' . $id . '" maxlength="' . OBS_MAX . '" data-obs>' . e($l['observacoes']) . '</textarea>'
        . '<div class="pe"><span class="conta num" data-conta>' . mb_strlen($l['observacoes']) . ' de ' . OBS_MAX . ' caracteres</span>'
        . '<button type="button" class="btn btn-primary btn-small" data-salvar-obs>Salvar observações</button></div></div>';
    if ($adm) {
        $h .= '<div class="acoes"><a class="btn btn-ghost btn-small" href="' . e(url('lead_form', ['id' => $id])) . '">Editar dados</a>'
            . '<form method="post" action="' . e(url('lead_excluir')) . '" class="confirma">' . campo_csrf() . '<input type="hidden" name="id" value="' . $id . '">'
            . '<button class="btn btn-ghost btn-small btn-danger" type="submit" data-confirma="Confirmar exclusão">Excluir lead</button></form></div>';
    }
    return $h . bloco_historico($hist) . '</div></li>';
}

function tela_leads(array $u): void
{
    $adm = $u['papel'] === 'admin';
    $geral = ve_tudo($u);                      // admin e gerente enxergam todos os leads
    $modo = $adm ? 'admin' : ($geral ? 'gerente' : 'corretor');
    $f = (string)($_GET['f'] ?? 'abertos');   // a tela abre só com o que ainda está em atendimento
    $fc = $geral ? (int)($_GET['c'] ?? 0) : 0;
    $validos = array_merge(['abertos', 'retornos', 'todos'], array_keys(STATUS), $geral ? ['distribuir', 'parados', 'excluidos'] : []);
    if (!in_array($f, $validos, true)) $f = 'abertos';
    $lixeira = $f === 'excluidos';
    $_SESSION['lista_qs'] = http_build_query(array_filter(['r' => 'leads', 'f' => $f === 'abertos' ? '' : $f, 'c' => $fc ?: '']));

    // Escopo: o corretor só enxerga os leads atribuídos a ele.
    $onde = ['l.excluido_em IS ' . ($lixeira ? 'NOT NULL' : 'NULL')];
    $p = [];
    if (!$geral) { $onde[] = 'l.corretor_id = ?'; $p[] = (int)$u['id']; }
    $escopo = implode(' AND ', $onde);
    $pe = $p;
    $cont = ['abertos' => 0, 'todos' => 0, 'distribuir' => 0] + array_fill_keys(array_keys(STATUS), 0);
    foreach (q("SELECT l.status, COUNT(*) AS n, SUM(CASE WHEN l.corretor_id IS NULL THEN 1 ELSE 0 END) AS sem FROM leads l WHERE " . ($geral ? 'l.excluido_em IS NULL' : $escopo) . " GROUP BY l.status", $geral ? [] : $pe) as $r) {
        $cont[$r['status']] = (int)$r['n']; $cont['todos'] += (int)$r['n']; $cont['distribuir'] += (int)$r['sem'];
    }
    $cont['abertos'] = $cont['novo'] + $cont['andamento'];
    // Retornos: lead em aberto com o próximo contato marcado para hoje ou já vencido.
    $cont['retornos'] = (int)valor("SELECT COUNT(*) FROM leads l WHERE " . ($geral ? 'l.excluido_em IS NULL' : $escopo) . " AND l.status IN ('novo', 'andamento') AND l.proximo_contato <= ?", [...($geral ? [] : $pe), date('Y-m-d')]);
    if (isset(STATUS[$f])) { $onde[] = 'l.status = ?'; $p[] = $f; }
    if ($f === 'abertos') $onde[] = "l.status IN ('novo', 'andamento')";
    if ($f === 'retornos') { $onde[] = "l.status IN ('novo', 'andamento') AND l.proximo_contato <= ?"; $p[] = date('Y-m-d'); }
    if ($f === 'distribuir') $onde[] = 'l.corretor_id IS NULL';
    if ($f === 'parados') { $onde[] = "l.status IN ('novo', 'andamento') AND l.atualizado_em < ?"; $p[] = date('Y-m-d H:i:s', time() - DIAS_PARADO * 86400); }
    if ($fc) { $onde[] = 'l.corretor_id = ?'; $p[] = $fc; }
    $leads = q('SELECT l.*, u.nome AS corretor FROM leads l LEFT JOIN usuarios u ON u.id = l.corretor_id WHERE ' . implode(' AND ', $onde) . ' ORDER BY ' . ($f === 'retornos' ? 'l.proximo_contato, ' : '') . 'l.entrada DESC, l.id DESC LIMIT 500', $p)->fetchAll();

    $hist = historicos(array_map(fn($l) => (int)$l['id'], $leads));

    $cors = [];
    $cors_filtro = [];   // no filtro entram também os desativados, que ainda têm leads
    if ($geral) {
        foreach (corretores(false) as $c) {
            if ((int)$c['ativo']) $cors[(int)$c['id']] = $c['nome'];
            $cors_filtro[(int)$c['id']] = $c['nome'] . ((int)$c['ativo'] ? '' : ' (desativado)');
        }
    }
    $chip = function (string $k, string $t, ?int $n, string $ponto = '') use ($f, $fc): string {
        $href = url('leads', array_filter(['f' => $k === 'abertos' ? '' : $k, 'c' => $fc ?: '']));
        return '<a class="chip" href="' . e($href) . '"' . ($f === $k ? ' aria-current="true"' : '') . '>' . ($ponto ? '<span class="ponto ' . $ponto . '"></span>' : '')
            . $t . ($n !== null ? ' <b class="num" data-n="' . $k . '">' . $n . '</b>' : '') . '</a>';
    };
    $h = topo($u, 'leads') . '<main><div class="wrap"><div class="head"><div><h1>' . ($geral ? 'Leads' : 'Meus leads') . '</h1><p class="muted">'
        . ($adm ? 'A tela abre com os leads em aberto. Concluídos e perdidos ficam nos filtros.'
            : ($geral ? 'Acompanhe os leads de toda a equipe. Concluídos e perdidos ficam nos filtros.'
                : 'Seus leads em aberto. Toque em um nome para ver o contato e as observações.')) . '</p></div>'
        . ($adm ? '<a class="btn btn-primary" href="' . e(url('lead_form')) . '">Novo lead</a>' : '') . '</div>'
        . '<div class="filtros">' . $chip('abertos', 'Em aberto', $cont['abertos']) . $chip('retornos', 'Retornar hoje', $cont['retornos'], $cont['retornos'] ? 'retorno' : '') . $chip('todos', 'Todos', $cont['todos']) . ($geral ? $chip('distribuir', 'A distribuir', $cont['distribuir']) : '')
        . $chip('novo', 'Novo', $cont['novo'], 'novo') . $chip('andamento', 'Em andamento', $cont['andamento'], 'andamento')
        . $chip('concluido', 'Concluído', $cont['concluido'], 'concluido') . $chip('perdido', 'Perdido', $cont['perdido'], 'perdido')
        . ($geral ? $chip('excluidos', 'Excluídos', null) : '') . '</div>'
        . '<form class="busca' . ($geral ? ' dupla' : '') . '" method="get" action="' . e(base()) . '/"><input type="hidden" name="r" value="leads">'
        . ($geral ? '<select class="campo" name="c" aria-label="Filtrar por corretor" data-envia>' . opcoes($cors_filtro, $fc ?: '', 'Todos os corretores') . '</select>' : '')
        . '<select class="campo" name="f" aria-label="Filtrar por status" title="Em aberto = Novo e Em andamento" data-envia>' . opcoes(['todos' => 'Todos os status', 'retornos' => 'Retornar hoje (e atrasados)'] + STATUS + ($geral ? ['distribuir' => 'A distribuir', 'parados' => 'Parados há ' . DIAS_PARADO . ' dias ou mais', 'excluidos' => 'Excluídos'] : []), $f === 'abertos' ? '' : $f, 'Em aberto') . '</select>'
        . '<noscript><button class="btn btn-ghost" type="submit">Filtrar</button></noscript></form>'
        . '<ul class="lista"><li class="cab" aria-hidden="true"><span>Entrada</span><span>Nome</span><span>Status</span></li>';
    if (!$leads) {
        if ($f === 'retornos') $vazio = 'Nenhum retorno para hoje. Marque o próximo contato na ficha de cada lead para ele aparecer aqui no dia.';
        elseif ($f === 'abertos' && !$fc) $vazio = $cont['todos'] ? 'Nenhum lead em aberto. Os concluídos e perdidos estão nos filtros acima.' : ($adm ? 'Ainda não há leads. Use Novo lead ou Importar para começar.' : 'Você ainda não tem leads atribuídos.');
        else $vazio = 'Nenhum lead neste filtro.';
        $h .= '<li class="vazio">' . $vazio . '</li>';
    }
    foreach ($leads as $l) $h .= linha_lead($l, $modo, $cors, $lixeira, $hist[(int)$l['id']] ?? []);
    $h .= '</ul>' . (count($leads) === 500 ? '<p class="muted nota-lista">Mostrando os 500 mais recentes. Use os filtros para ver os demais.</p>' : '')
        . '</div></main>';
    pagina($geral ? 'Leads' : 'Meus leads', $h);
}

function tela_lead_form(array $u): void
{
    $id = (int)($_GET['id'] ?? 0);
    $l = $id ? lead_permitido($id) : ['entrada' => date('Y-m-d'), 'nome' => '', 'telefone' => '', 'imovel_codigo' => '', 'imovel_titulo' => '', 'origem' => '', 'corretor_id' => ''];
    $l['imovel_ref'] = $l['imovel_codigo'] ? (string)$l['imovel_codigo'] : (string)($l['imovel_titulo'] ?? '');
    $dup = $_SESSION['form_dup'] ?? null;
    $erros = $_SESSION['form_erros'] ?? [];
    if (isset($_SESSION['form_lead'])) {
        foreach (['entrada', 'nome', 'telefone', 'imovel_ref', 'origem', 'corretor_id'] as $c) $l[$c] = (string)($_SESSION['form_lead'][$c] ?? '');
    }
    unset($_SESSION['form_dup'], $_SESSION['form_erros'], $_SESSION['form_lead']);
    // Lista compacta para o JavaScript confirmar na hora qual imóvel foi reconhecido (código => bairro · título).
    $mapa = [];
    foreach (imoveis_site() as $c => $x) $mapa[(string)$c] = $x['bairro'] . ' · ' . $x['titulo'];
    if (!empty($l['imovel_codigo']) && !isset($mapa[(string)$l['imovel_codigo']])) $mapa[(string)$l['imovel_codigo']] = ($l['imovel_titulo'] ?? 'Imóvel') . ' (fora do site)';
    $cors = [];
    foreach (corretores() as $c) $cors[(int)$c['id']] = $c['nome'];
    $h = topo($u, 'leads') . '<main><div class="wrap"><div class="head"><div><h1>' . ($id ? 'Editar lead' : 'Novo lead') . '</h1></div></div>'
        . '<form class="form" method="post" action="' . e(url('lead_salvar')) . '">' . campo_csrf() . ($id ? '<input type="hidden" name="id" value="' . $id . '">' : '');
    foreach ($erros as $er) $h .= '<p class="alerta">' . e($er) . '</p>';
    if ($dup) $h .= '<p class="alerta">Já existe um lead com esse WhatsApp: <b>' . e($dup) . '</b>. Para salvar mesmo assim, toque em Salvar de novo.</p><input type="hidden" name="confirmar" value="1">';
    $h .= '<div class="grade">'
        . '<div><label for="n-nome">Nome</label><input class="campo" id="n-nome" name="nome" maxlength="160" value="' . e($l['nome']) . '" required></div>'
        . '<div><label for="n-tel">WhatsApp</label><input class="campo" id="n-tel" name="telefone" inputmode="tel" placeholder="DDD + número" value="' . e($l['telefone']) . '" required></div>'
        . '<div class="larga"><label for="n-im">Imóvel de referência</label>'
        . '<input class="campo" id="n-im" name="imovel_ref" maxlength="255" autocomplete="off" spellcheck="false" placeholder="Cole o link da página do imóvel ou digite o código" value="' . e($l['imovel_ref']) . '" data-imoveis="' . e(json_encode($mapa, JSON_UNESCAPED_UNICODE)) . '">'
        . '<p class="dica" id="n-im-dica" aria-live="polite">Aceita o link do site, o código (ex.: 2741071) ou um texto livre, como o nome de um bairro.</p></div>'
        . '<div><label for="n-or">Origem</label><select class="campo" id="n-or" name="origem" required aria-describedby="n-or-dica">' . opcoes(ORIGENS, $l['origem'], 'Escolha a origem') . '</select>'
        . '<p class="dica" id="n-or-dica">Anúncio Meta: a conversa começou num anúncio pago (no WhatsApp aparece o anúncio em cima da primeira mensagem). WhatsApp Business: a pessoa chamou sem anúncio.</p></div>'
        . '<div><label for="n-cor">Corretor</label><select class="campo" id="n-cor" name="corretor_id">' . opcoes($cors, $l['corretor_id'], 'A distribuir') . '</select></div>'
        . '<div><label for="n-dt">Data de entrada</label><input class="campo" id="n-dt" name="entrada" type="date" value="' . e($l['entrada']) . '"></div>'
        . '</div>'
        . '<div class="acoes"><button class="btn btn-primary" type="submit">Salvar lead</button><a class="btn btn-ghost" href="' . e(voltar_lista()) . '">Cancelar</a></div></form></div></main>';
    pagina($id ? 'Editar lead' : 'Novo lead', $h);
}

function tela_usuarios(array $eu): void
{
    $us = q("SELECT u.*, (SELECT COUNT(*) FROM leads l WHERE l.corretor_id = u.id AND l.excluido_em IS NULL) AS n FROM usuarios u ORDER BY u.papel, u.nome")->fetchAll();
    $h = topo($eu, 'usuarios') . '<main><div class="wrap"><div class="head"><div><h1>Usuários</h1><p class="muted">Quem pode entrar no sistema e o que cada um vê.</p></div></div>'
        . '<details class="form"><summary>Novo usuário</summary><form method="post" action="' . e(url('usuario_criar')) . '" autocomplete="off">' . campo_csrf() . '<div class="grade">'
        . '<div><label for="u-nome">Nome</label><input class="campo" id="u-nome" name="nome" maxlength="120" required></div>'
        . '<div><label for="u-login">Login</label><input class="campo" id="u-login" name="login" autocapitalize="none" spellcheck="false" required></div>'
        . '<div><label for="u-senha">Senha inicial (' . SENHA_MIN . ' caracteres ou mais)</label><input class="campo" id="u-senha" name="senha" type="text" minlength="' . SENHA_MIN . '" autocomplete="off" required></div>'
        . '<div><label for="u-papel">Perfil</label><select class="campo" id="u-papel" name="papel"><option value="corretor">Corretor: só os leads dele</option><option value="gerente">Gerente: vê todos, não altera</option><option value="admin">Admin: vê e altera tudo</option></select></div>'
        . '</div><p class="nota">Só o admin define e redefine senhas. Passe o login e a senha à pessoa.</p>'
        . '<div class="acoes"><button class="btn btn-primary" type="submit">Criar usuário</button></div></form></details><ul class="usuarios">';
    foreach ($us as $x) {
        $id = (int)$x['id'];
        $eu_mesmo = $id === (int)$eu['id'];
        $oculto = campo_csrf() . '<input type="hidden" name="id" value="' . $id . '">';
        $h .= '<li class="' . ((int)$x['ativo'] ? '' : 'inativo') . '"><div><span class="nm">' . e($x['nome']) . '</span><span class="tag' . ($x['papel'] === 'corretor' ? '' : ' adm') . '">'
            . e(PAPEIS[$x['papel']] ?? $x['papel']) . '</span>' . ((int)$x['ativo'] ? '' : '<span class="tag">' . ($x['senha_hash'] === '' ? 'Sem senha' : 'Desativado') . '</span>')
            . '<div class="inf">Login: ' . e($x['login']) . ' · Último acesso: ' . ($x['ultimo_acesso'] ? e(date('d/m/Y H:i', strtotime($x['ultimo_acesso']))) : 'nunca')
            . ($x['papel'] === 'corretor' ? ' · ' . (int)$x['n'] . ' leads' : '') . '</div></div><div class="acoes">'
            . '<details class="senha"><summary class="btn btn-ghost btn-small">Redefinir senha</summary><form method="post" action="' . e(url('usuario_senha')) . '" autocomplete="off">' . $oculto
            . '<label for="s-' . $id . '">Nova senha de ' . e($x['nome']) . '</label><input class="campo" id="s-' . $id . '" name="senha" type="text" minlength="' . SENHA_MIN . '" autocomplete="off" required>'
            . '<button class="btn btn-primary btn-small" type="submit">Salvar senha</button></form></details>';
        if (!$eu_mesmo) {
            $h .= '<form method="post" action="' . e(url('usuario_ativo')) . '">' . $oculto . '<button class="btn btn-ghost btn-small" type="submit">' . ((int)$x['ativo'] ? 'Desativar' : 'Reativar') . '</button></form>'
                . '<form method="post" action="' . e(url('usuario_excluir')) . '" class="confirma">' . $oculto . '<button class="btn btn-ghost btn-small btn-danger" type="submit" data-confirma="Confirmar exclusão">Excluir</button></form>';
        }
        $h .= '</div></li>';
    }
    $h .= '</ul><p class="muted nota-lista">Desativar impede o acesso e mantém os leads com a pessoa. Excluir devolve os leads dela para A distribuir. O gerente vê todos os leads e não altera nada.</p></div></main>';
    pagina('Usuários', $h);
}

function tela_importar(array $u): void
{
    $rel = $_SESSION['relatorio'] ?? null;
    unset($_SESSION['relatorio']);
    $h = topo($u, 'importar') . '<main><div class="wrap"><div class="head"><div><h1>Importar planilha</h1><p class="muted">Traz os leads da planilha do Google para o sistema, com o corretor e o status que estão nela.</p></div></div>';
    if ($rel) {
        $h .= '<div class="form"><h2>Resultado da importação</h2><p class="nota-rel"><b>' . (int)$rel['importados'] . '</b> leads importados' . ($rel['repetidos'] ? ' · ' . (int)$rel['repetidos'] . ' já existiam e foram pulados' : '') . '.</p>';
        foreach (['corretores' => 'Corretores criados sem senha (defina a senha e reative em Usuários):', 'cortados' => 'Observações cortadas em ' . OBS_MAX . ' caracteres:', 'ignorados' => 'Linhas não importadas:'] as $k => $t) {
            if ($rel[$k]) { $h .= '<p class="nota-rel">' . $t . '</p><ul class="rel">'; foreach ($rel[$k] as $x) $h .= '<li>' . e($x) . '</li>'; $h .= '</ul>'; }
        }
        $h .= '<div class="acoes"><a class="btn btn-primary" href="' . e(url('leads')) . '">Ver os leads</a></div></div>';
    }
    $h .= '<form class="form" method="post" action="' . e(url('importar')) . '" enctype="multipart/form-data">' . campo_csrf()
        . '<ol class="passos"><li>Na planilha, abra a aba <b>Leads</b>.</li><li>Use <b>Arquivo → Fazer download → Valores separados por vírgula (.csv)</b>.</li><li>Escolha o arquivo baixado aqui e toque em Importar.</li></ol>'
        . '<div><label for="arq">Arquivo CSV</label><input class="campo" id="arq" name="arquivo" type="file" accept=".csv,text/csv" required></div>'
        . '<p class="nota">Importar duas vezes o mesmo arquivo não duplica: o lead com o mesmo nome, telefone e data é pulado.</p>'
        . '<div class="acoes"><button class="btn btn-primary" type="submit">Importar</button></div></form></div></main>';
    pagina('Importar', $h);
}
