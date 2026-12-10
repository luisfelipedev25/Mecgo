<?php
// ==========================================================
// MecGo - Regras de negócio: cancelamento e negociação
// Ajuste os valores abaixo para mudar as regras do sistema.
// ==========================================================
const CANCEL_JANELA_GRATIS_MIN = 5;      // minutos após pagar em que o cancelamento é grátis
const CANCEL_TAXA_DESLOCAMENTO = 0.15;   // 15% do valor, se o mecânico já está a caminho
const CANCEL_TAXA_MINIMA       = 5.00;   // taxa mínima (R$)
const COMISSAO_MECGO           = 0.10;   // 10% da plataforma (igual ao pagamento)
const NEGOC_MAX_PROPOSTAS      = 4;      // máximo de propostas/contrapropostas por orçamento
const NEGOC_DESCONTO_MAX       = 0.40;   // contraproposta não pode ser menor que 60% do valor original

function brl(float $v): string
{
    return 'R$ ' . number_format($v, 2, ',', '.');
}

/**
 * Calcula se o cliente pode cancelar e quanto paga de taxa.
 * @param array $chamado   linha de `chamado`
 * @param array|null $pag  linha de `pagamento` + campo seg_pago (segundos desde o pagamento)
 */
function calcularCancelamento(array $chamado, ?array $pag): array
{
    $status = $chamado['status'] ?? '';
    $r = ['permitido' => false, 'taxa' => 0.0, 'estorno' => 0.0, 'pago' => false, 'regra' => ''];

    if (in_array($status, ['concluido', 'cancelado'], true)) {
        $r['regra'] = 'Este chamado já foi encerrado.';
        return $r;
    }
    if ($status === 'em_atendimento') {
        $r['regra'] = 'O mecânico já está no local e o serviço começou. O cancelamento não é mais possível pelo app; se houver problema, fale com o suporte/abra uma disputa.';
        return $r;
    }

    $r['permitido'] = true;

    if (!$pag || ($pag['status'] ?? '') !== 'retido_custodia') {
        $r['regra'] = 'Nenhum pagamento foi feito ainda: cancelamento gratuito.';
        return $r;
    }

    $r['pago'] = true;
    $valor = (float) $pag['valor_total'];
    $seg = (int) ($pag['seg_pago'] ?? 0);

    if ($seg <= CANCEL_JANELA_GRATIS_MIN * 60) {
        $r['estorno'] = $valor;
        $resta = max(0, CANCEL_JANELA_GRATIS_MIN * 60 - $seg);
        $r['regra'] = 'Dentro dos ' . CANCEL_JANELA_GRATIS_MIN . ' minutos após o pagamento (restam ' . ceil($resta / 60) . ' min): cancelamento gratuito com estorno integral.';
        return $r;
    }

    $taxa = max(CANCEL_TAXA_MINIMA, round($valor * CANCEL_TAXA_DESLOCAMENTO, 2));
    $taxa = min($taxa, $valor);
    $r['taxa'] = $taxa;
    $r['estorno'] = round($valor - $taxa, 2);
    $r['regra'] = 'Passaram mais de ' . CANCEL_JANELA_GRATIS_MIN . ' minutos desde o pagamento e o mecânico já está a caminho: taxa de cancelamento de '
        . (int) (CANCEL_TAXA_DESLOCAMENTO * 100) . '% (mínimo ' . brl(CANCEL_TAXA_MINIMA) . ') que remunera o deslocamento dele.';
    return $r;
}

/** Busca o pagamento do chamado com os segundos desde que foi pago. */
function pagamentoComTempo(PDO $pdo, int $idChamado): ?array
{
    $st = $pdo->prepare('SELECT *, TIMESTAMPDIFF(SECOND, pago_em, NOW()) AS seg_pago FROM pagamento WHERE id_chamado = ? LIMIT 1');
    $st->execute([$idChamado]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Executa o cancelamento (cliente) aplicando taxa/estorno. Retorna [ok, mensagem]. */
function executarCancelamentoCliente(PDO $pdo, int $idChamado, int $idCliente, string $motivo): array
{
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM chamado WHERE id_chamado = ? AND id_cliente = ? LIMIT 1 FOR UPDATE');
        $st->execute([$idChamado, $idCliente]);
        $ch = $st->fetch(PDO::FETCH_ASSOC);
        if (!$ch) { $pdo->rollBack(); return [false, 'Chamado não encontrado.']; }

        $pag = pagamentoComTempo($pdo, $idChamado);
        $calc = calcularCancelamento($ch, $pag);
        if (!$calc['permitido']) { $pdo->rollBack(); return [false, $calc['regra']]; }

        $pdo->prepare("UPDATE chamado SET status = 'cancelado', cancelado_em = NOW(), cancelado_por = 'CLIENTE',
                       motivo_cancelamento = ?, taxa_cancelamento = ? WHERE id_chamado = ?")
            ->execute([mb_substr($motivo, 0, 255), $calc['taxa'], $idChamado]);

        if ($calc['pago']) {
            if ($calc['taxa'] > 0) {
                // A taxa vira o pagamento do prestador (já descontada a comissão); o resto volta ao cliente
                $comissao = round($calc['taxa'] * COMISSAO_MECGO, 2);
                $pdo->prepare("UPDATE pagamento SET valor_total = ?, taxa_mecgo = ?, valor_prestador = ?,
                               valor_estornado = ?, status = 'liberado' WHERE id_chamado = ?")
                    ->execute([$calc['taxa'], $comissao, round($calc['taxa'] - $comissao, 2), $calc['estorno'], $idChamado]);
            } else {
                $pdo->prepare("UPDATE pagamento SET valor_estornado = valor_total, status = 'estornado' WHERE id_chamado = ?")
                    ->execute([$idChamado]);
            }
        }

        if (!empty($ch['id_prestador'])) {
            $txt = $calc['taxa'] > 0
                ? 'Chamado cancelado pelo motorista. Taxa de cancelamento de ' . brl($calc['taxa']) . ' repassada ao prestador; ' . brl($calc['estorno']) . ' estornado ao motorista.'
                : 'Chamado cancelado pelo motorista sem cobrança de taxa.';
        } else {
            $txt = 'Chamado cancelado pelo motorista.';
        }
        $pdo->prepare("INSERT INTO mensagem (id_chamado, id_remetente, conteudo, tipo) VALUES (?, NULL, ?, 'sistema')")
            ->execute([$idChamado, $txt]);

        $pdo->commit();
        return [true, $calc['taxa'] > 0
            ? 'Chamado cancelado. Taxa de ' . brl($calc['taxa']) . '; ' . brl($calc['estorno']) . ' será estornado.'
            : 'Chamado cancelado sem taxa.' . ($calc['pago'] ? ' O valor pago será estornado integralmente.' : '')];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        return [false, 'Erro ao cancelar: ' . $e->getMessage()];
    }
}

// ---------------------------------------------------------
// Negociação de valor
// ---------------------------------------------------------

/** Negociações agrupadas por orçamento: [id_orcamento => [linhas...]] */
function negociacoesDoChamado(PDO $pdo, int $idChamado): array
{
    $st = $pdo->prepare('SELECT * FROM negociacao WHERE id_chamado = ? ORDER BY id_negociacao ASC');
    $st->execute([$idChamado]);
    $por = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $n) {
        $por[(int) $n['id_orcamento']][] = $n;
    }
    return $por;
}

/** Faz uma proposta de valor. $autor = 'CLIENTE' | 'PRESTADOR'. Retorna [ok, mensagem]. */
function negociacaoPropor(PDO $pdo, int $idOrcamento, string $autor, int $idAutor, float $valor, string $msg): array
{
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("SELECT o.*, c.status AS chamado_status, c.id_cliente FROM orcamento o
                             INNER JOIN chamado c ON c.id_chamado = o.id_chamado
                             WHERE o.id_orcamento = ? FOR UPDATE");
        $st->execute([$idOrcamento]);
        $o = $st->fetch(PDO::FETCH_ASSOC);
        if (!$o || $o['status'] !== 'pendente' || !in_array($o['chamado_status'], ['aguardando', 'orcamento_enviado'], true)) {
            $pdo->rollBack(); return [false, 'Este orçamento não está mais aberto para negociação.'];
        }
        if (($autor === 'CLIENTE' && (int) $o['id_cliente'] !== $idAutor) || ($autor === 'PRESTADOR' && (int) $o['id_prestador'] !== $idAutor)) {
            $pdo->rollBack(); return [false, 'Sem permissão.'];
        }

        $st = $pdo->prepare('SELECT * FROM negociacao WHERE id_orcamento = ? ORDER BY id_negociacao ASC');
        $st->execute([$idOrcamento]);
        $hist = $st->fetchAll(PDO::FETCH_ASSOC);
        if (count($hist) >= NEGOC_MAX_PROPOSTAS) { $pdo->rollBack(); return [false, 'Limite de ' . NEGOC_MAX_PROPOSTAS . ' propostas atingido. Aceite ou recuse o valor atual.']; }

        $pendente = null;
        foreach ($hist as $h) { if ($h['status'] === 'pendente') { $pendente = $h; } }
        if ($pendente && $pendente['autor'] === $autor) { $pdo->rollBack(); return [false, 'Aguarde a resposta da outra parte à sua última proposta.']; }

        $original = (float) ($o['valor_original'] ?? $o['valor']);
        $atual = (float) $o['valor'];
        $minimo = round($original * (1 - NEGOC_DESCONTO_MAX), 2);
        if ($valor <= 0 || $valor < $minimo) { $pdo->rollBack(); return [false, 'O valor mínimo aceito é ' . brl($minimo) . ' (até ' . (int) (NEGOC_DESCONTO_MAX * 100) . '% de desconto).']; }
        if ($autor === 'CLIENTE' && $valor >= $atual) { $pdo->rollBack(); return [false, 'Sua proposta deve ser menor que ' . brl($atual) . '.']; }
        if ($autor === 'PRESTADOR') {
            if ($valor > $original) { $pdo->rollBack(); return [false, 'A contraproposta não pode passar do orçamento original (' . brl($original) . ').']; }
            if ($pendente && $valor <= (float) $pendente['valor']) { $pdo->rollBack(); return [false, 'A contraproposta deve ser maior que a oferta do cliente (' . brl((float) $pendente['valor']) . ').']; }
        }
        if ($autor === 'CLIENTE' && $pendente && $valor >= (float) $pendente['valor']) {
            $pdo->rollBack(); return [false, 'Sua nova proposta deve ser menor que a contraproposta do prestador (' . brl((float) $pendente['valor']) . '). Ou aceite a dele.'];
        }

        if ($pendente) {
            $pdo->prepare("UPDATE negociacao SET status = 'contraposta' WHERE id_negociacao = ?")->execute([$pendente['id_negociacao']]);
        }
        $pdo->prepare('INSERT INTO negociacao (id_orcamento, id_chamado, autor, id_autor, valor, mensagem) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$idOrcamento, $o['id_chamado'], $autor, $idAutor, $valor, $msg !== '' ? mb_substr($msg, 0, 255) : null]);
        $quem = $autor === 'CLIENTE' ? 'O motorista propôs' : 'O prestador contrapropôs';
        $pdo->prepare("INSERT INTO mensagem (id_chamado, id_remetente, conteudo, tipo) VALUES (?, NULL, ?, 'sistema')")
            ->execute([$o['id_chamado'], "{$quem} o valor de " . brl($valor) . '.']);
        $pdo->commit();
        return [true, 'Proposta de ' . brl($valor) . ' enviada.'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        return [false, 'Erro: ' . $e->getMessage()];
    }
}

/** Responde (aceita/recusa) uma proposta pendente feita pela OUTRA parte. */
function negociacaoResponder(PDO $pdo, int $idNegociacao, string $quemResponde, int $idQuem, string $decisao): array
{
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("SELECT n.*, o.status AS orc_status, o.valor AS orc_valor, o.valor_original, o.id_prestador, c.id_cliente, c.status AS chamado_status
                             FROM negociacao n
                             INNER JOIN orcamento o ON o.id_orcamento = n.id_orcamento
                             INNER JOIN chamado c ON c.id_chamado = n.id_chamado
                             WHERE n.id_negociacao = ? FOR UPDATE");
        $st->execute([$idNegociacao]);
        $n = $st->fetch(PDO::FETCH_ASSOC);
        if (!$n || $n['status'] !== 'pendente' || $n['orc_status'] !== 'pendente' || !in_array($n['chamado_status'], ['aguardando', 'orcamento_enviado'], true)) {
            $pdo->rollBack(); return [false, 'Esta proposta não está mais disponível.'];
        }
        $dono = $quemResponde === 'CLIENTE' ? (int) $n['id_cliente'] : (int) $n['id_prestador'];
        if ($dono !== $idQuem || $n['autor'] === $quemResponde) { $pdo->rollBack(); return [false, 'Sem permissão.']; }

        if ($decisao === 'aceitar') {
            $pdo->prepare("UPDATE negociacao SET status = 'aceita' WHERE id_negociacao = ?")->execute([$idNegociacao]);
            $pdo->prepare('UPDATE orcamento SET valor_original = COALESCE(valor_original, valor), valor = ? WHERE id_orcamento = ?')
                ->execute([$n['valor'], $n['id_orcamento']]);
            $txt = ($quemResponde === 'CLIENTE' ? 'O motorista' : 'O prestador') . ' aceitou o valor de ' . brl((float) $n['valor']) . '. O orçamento foi atualizado.';
            $ret = 'Valor de ' . brl((float) $n['valor']) . ' acordado!';
        } else {
            $pdo->prepare("UPDATE negociacao SET status = 'recusada' WHERE id_negociacao = ?")->execute([$idNegociacao]);
            $txt = ($quemResponde === 'CLIENTE' ? 'O motorista' : 'O prestador') . ' recusou a proposta de ' . brl((float) $n['valor']) . '.';
            $ret = 'Proposta recusada.';
        }
        $pdo->prepare("INSERT INTO mensagem (id_chamado, id_remetente, conteudo, tipo) VALUES (?, NULL, ?, 'sistema')")
            ->execute([$n['id_chamado'], $txt]);
        $pdo->commit();
        return [true, $ret];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        return [false, 'Erro: ' . $e->getMessage()];
    }
}
