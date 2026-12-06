<?php
require_once 'auth.php';
require_once 'conexao.php';

exigirLogin('ADMIN');

$idUsuario = (int) ($_GET['id_usuario'] ?? 0);

// Usuário consultado
$usuario = null;
if ($idUsuario > 0) {
    $st = $pdo->prepare('
        SELECT u.id_usuario, u.nome, u.email, u.telefone, u.tipo, u.status, u.criado_em, p.empresa, p.categorias
        FROM usuario u LEFT JOIN prestador p ON p.id_prestador = u.id_usuario
        WHERE u.id_usuario = ? LIMIT 1');
    $st->execute([$idUsuario]);
    $usuario = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

$nomesAvaria = ['pneu' => '🛞 Pneu furado', 'bateria' => '🔋 Bateria', 'guincho' => '🚛 Guincho', 'pane' => '⚙️ Pane mecânica'];
$nomesStatus = [
    'aguardando' => 'Aguardando', 'orcamento_enviado' => 'Orçamento enviado', 'deslocamento' => 'Em deslocamento',
    'em_atendimento' => 'Em atendimento', 'concluido' => 'Concluído', 'cancelado' => 'Cancelado',
];
$badgeStatus = [
    'concluido' => 'badge-concl', 'cancelado' => 'badge-canc', 'deslocamento' => 'badge-andamento',
    'em_atendimento' => 'badge-andamento', 'aguardando' => 'badge-aguardando', 'orcamento_enviado' => 'badge-aguardando',
];

// ---- Filtros (GET) ----
$fStatus = $_GET['status'] ?? '';
$fDe     = $_GET['de'] ?? '';
$fAte    = $_GET['ate'] ?? '';
$busca   = trim($_GET['q'] ?? '');
$fOrd    = $_GET['ordem'] ?? 'recentes';
$temFiltro = $fStatus !== '' || $fDe !== '' || $fAte !== '' || $busca !== '' || $fOrd !== 'recentes';

$chamados = [];
$resumo = ['total' => 0, 'concluidos' => 0, 'cancelados' => 0, 'valor' => 0.0];
$mediaNota = null;
$qtdNotas = 0;

if ($usuario && $usuario['tipo'] !== 'ADMIN') {
    $ehPrestador = $usuario['tipo'] === 'PRESTADOR';
    $colDono = $ehPrestador ? 'c.id_prestador' : 'c.id_cliente';

    $where = ["$colDono = :uid"];
    $params = [':uid' => $idUsuario];
    if (isset($nomesStatus[$fStatus])) { $where[] = 'c.status = :st'; $params[':st'] = $fStatus; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fDe))  { $where[] = 'DATE(c.criado_em) >= :de';  $params[':de'] = $fDe; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fAte)) { $where[] = 'DATE(c.criado_em) <= :ate'; $params[':ate'] = $fAte; }
    if ($busca !== '') {
        $where[] = '(v.placa LIKE :q OR v.modelo LIKE :q OR v.marca LIKE :q OR uo.nome LIKE :q OR c.descricao LIKE :q OR c.id_chamado = :qid)';
        $params[':q'] = '%' . $busca . '%';
        $params[':qid'] = ctype_digit(ltrim($busca, '#')) ? (int) ltrim($busca, '#') : 0;
    }
    $orderBy = ['recentes' => 'c.id_chamado DESC', 'antigos' => 'c.id_chamado ASC', 'valor' => 'pg.valor_total DESC'][$fOrd] ?? 'c.id_chamado DESC';
    $outraParte = $ehPrestador ? 'c.id_cliente' : 'c.id_prestador';

    $sql = "
        SELECT c.id_chamado, c.avaria, c.descricao, c.status, c.criado_em,
               v.marca, v.modelo, v.placa,
               uo.nome AS outra_parte,
               pg.valor_total, pg.status AS pag_status,
               av.nota AS nota_recebida
        FROM chamado c
        INNER JOIN veiculo v ON v.id_veiculo = c.id_veiculo
        LEFT JOIN usuario uo ON uo.id_usuario = $outraParte
        LEFT JOIN pagamento pg ON pg.id_chamado = c.id_chamado
        LEFT JOIN avaliacao av ON av.id_chamado = c.id_chamado AND av.id_avaliado = :uid2
        WHERE " . implode(' AND ', $where) . "
        ORDER BY $orderBy";
    $params[':uid2'] = $idUsuario;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $chamados = $st->fetchAll(PDO::FETCH_ASSOC);

    foreach ($chamados as $c) {
        $resumo['total']++;
        if ($c['status'] === 'concluido') { $resumo['concluidos']++; }
        if ($c['status'] === 'cancelado') { $resumo['cancelados']++; }
        if ($c['valor_total'] !== null && $c['status'] !== 'cancelado') { $resumo['valor'] += (float) $c['valor_total']; }
    }

    $st = $pdo->prepare('SELECT AVG(nota), COUNT(*) FROM avaliacao WHERE id_avaliado = ?');
    $st->execute([$idUsuario]);
    [$m, $qtdNotas] = $st->fetch(PDO::FETCH_NUM);
    $qtdNotas = (int) $qtdNotas;
    $mediaNota = $qtdNotas > 0 ? number_format((float) $m, 1, ',', '.') : null;
}

// Sem usuário escolhido: lista para escolher (com busca)
$lista = [];
if (!$usuario) {
    $params = [];
    $where = ["u.tipo IN ('CLIENTE','PRESTADOR')"];
    $bq = trim($_GET['busca_usuario'] ?? '');
    $bt = $_GET['tipo'] ?? '';
    if ($bq !== '') { $where[] = '(u.nome LIKE :q OR u.email LIKE :q OR u.cpf LIKE :q OR u.telefone LIKE :q)'; $params[':q'] = "%$bq%"; }
    if (in_array($bt, ['CLIENTE', 'PRESTADOR'], true)) { $where[] = 'u.tipo = :t'; $params[':t'] = $bt; }
    $st = $pdo->prepare('SELECT u.id_usuario, u.nome, u.email, u.tipo, u.status FROM usuario u WHERE ' . implode(' AND ', $where) . ' ORDER BY u.nome ASC LIMIT 100');
    $st->execute($params);
    $lista = $st->fetchAll(PDO::FETCH_ASSOC);
}
$h = fn($v) => htmlspecialchars((string) $v);
$labelsTipo = ['CLIENTE' => 'Motorista', 'PRESTADOR' => 'Prestador', 'ADMIN' => 'Administrador'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#e66927">
    <title>Histórico | Admin | MecGo</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .filtros { display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; background:#fff; border:1px solid #e5e5e5; border-radius:12px; padding:12px; margin:0 0 14px; }
        .filtros .f { display:flex; flex-direction:column; gap:3px; flex:1 1 140px; min-width:120px; }
        .filtros .f.busca { flex:2 1 220px; }
        .filtros label { font-size:.72rem; font-weight:700; color:var(--muted); margin:0; }
        .filtros input, .filtros select { padding:9px 10px; border:1px solid #ccc; border-radius:8px; font-size:.9rem; width:100%; }
        .filtros .acoes { display:flex; gap:6px; }
        .resumo { display:grid; grid-template-columns:repeat(auto-fit,minmax(120px,1fr)); gap:8px; margin-bottom:14px; }
        .resumo div { background:#fff; border:1px solid #e5e5e5; border-radius:12px; padding:10px; text-align:center; }
        .resumo strong { display:block; font-size:1.2rem; color:var(--accent); }
        .resumo span { font-size:.72rem; color:var(--muted); }
        .hist-item { margin-bottom:10px; }
        .hist-linha { display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap; align-items:center; }
        .sem-resultado { text-align:center; color:var(--muted); }
    </style>
</head>
<body>
<div class="app admin sem-nav">

    <header class="admin-topo">
        <div class="admin-topo-linha">
            <div class="brand">Mec<span>Go</span> <span class="selo-mini">Admin</span></div>
            <a href="logout.php" class="sair">Sair ➜</a>
        </div>
        <nav class="admin-menu" aria-label="Menu do administrador">
            <a href="admin_dashboard.php">📊 Dashboard</a>
            <a href="aprovar_prestadores.php">✅ Aprovações</a>
            <a href="admin_usuarios.php">👥 Usuários</a>
            <a href="admin_historico.php" class="ativo">📜 Histórico</a>
            <a href="admin_financeiro.php">💰 Financeiro</a>
            <a href="admin_disputas.php">⚖️ Disputas</a>
        </nav>
    </header>

    <main class="content admin-conteudo">
    <?php if (!$usuario): ?>
        <div class="cabecalho-lista">
            <h1 class="admin-titulo" style="margin:0">📜 Histórico de atendimentos</h1>
        </div>
        <p class="dica" style="margin:0 .25rem 1rem">Escolha um motorista ou prestador para ver todos os chamados dele.</p>

        <form method="get" class="filtros" role="search">
            <div class="f busca">
                <label for="bu">Buscar usuário</label>
                <input type="search" id="bu" name="busca_usuario" value="<?= $h($_GET['busca_usuario'] ?? '') ?>" placeholder="Nome, e-mail, CPF ou telefone">
            </div>
            <div class="f">
                <label for="tp">Tipo</label>
                <select id="tp" name="tipo">
                    <option value="">Todos</option>
                    <option value="CLIENTE" <?= ($_GET['tipo'] ?? '') === 'CLIENTE' ? 'selected' : '' ?>>Motoristas</option>
                    <option value="PRESTADOR" <?= ($_GET['tipo'] ?? '') === 'PRESTADOR' ? 'selected' : '' ?>>Prestadores</option>
                </select>
            </div>
            <div class="acoes"><button type="submit" class="btn btn-pequeno">🔎 Buscar</button></div>
        </form>

        <?php if (count($lista) === 0): ?>
            <article class="card sem-resultado">Nenhum usuário encontrado.</article>
        <?php endif; ?>
        <?php foreach ($lista as $u): ?>
            <article class="card hist-item">
                <div class="hist-linha">
                    <div>
                        <strong><?= $h($u['nome']) ?></strong>
                        <div class="usr-meta"><?= $h($labelsTipo[$u['tipo']] ?? $u['tipo']) ?> · <?= $h($u['email']) ?> · <?= $h(ucfirst($u['status'])) ?></div>
                    </div>
                    <a class="btn btn-pequeno" href="admin_historico.php?id_usuario=<?= (int) $u['id_usuario'] ?>">📜 Ver histórico</a>
                </div>
            </article>
        <?php endforeach; ?>

    <?php elseif ($usuario['tipo'] === 'ADMIN'): ?>
        <article class="card sem-resultado">Administradores não possuem chamados. <a href="admin_historico.php">Voltar</a></article>

    <?php else: ?>
        <div class="cabecalho-lista">
            <h1 class="admin-titulo" style="margin:0">📜 <?= $h($usuario['nome']) ?></h1>
            <span class="badge badge-categoria"><?= $h($labelsTipo[$usuario['tipo']]) ?></span>
        </div>
        <p class="dica" style="margin:0 .25rem 1rem">
            <?= $h($usuario['email']) ?> · <?= $h($usuario['telefone']) ?> · Conta <?= $h($usuario['status']) ?>
            <?= !empty($usuario['empresa']) ? ' · ' . $h($usuario['empresa']) : '' ?>
            · <a href="admin_historico.php">‹ outro usuário</a>
        </p>

        <div class="resumo">
            <div><strong><?= $resumo['total'] ?></strong><span>chamados<?= $temFiltro ? ' (filtro)' : '' ?></span></div>
            <div><strong><?= $resumo['concluidos'] ?></strong><span>concluídos</span></div>
            <div><strong><?= $resumo['cancelados'] ?></strong><span>cancelados</span></div>
            <div><strong>R$ <?= number_format($resumo['valor'], 2, ',', '.') ?></strong><span>valor pago</span></div>
            <div><strong><?= $mediaNota !== null ? $mediaNota . ' ★' : '—' ?></strong><span>nota (<?= $qtdNotas ?>)</span></div>
        </div>

        <form method="get" class="filtros" role="search">
            <input type="hidden" name="id_usuario" value="<?= (int) $idUsuario ?>">
            <div class="f busca">
                <label for="q">Buscar</label>
                <input type="search" id="q" name="q" value="<?= $h($busca) ?>" placeholder="Nº do chamado, placa, modelo ou <?= $usuario['tipo'] === 'PRESTADOR' ? 'cliente' : 'prestador' ?>">
            </div>
            <div class="f">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Todos</option>
                    <?php foreach ($nomesStatus as $k => $v): ?>
                        <option value="<?= $k ?>" <?= $fStatus === $k ? 'selected' : '' ?>><?= $h($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="f"><label for="de">De</label><input type="date" id="de" name="de" value="<?= $h($fDe) ?>"></div>
            <div class="f"><label for="ate">Até</label><input type="date" id="ate" name="ate" value="<?= $h($fAte) ?>"></div>
            <div class="f">
                <label for="ordem">Ordenar</label>
                <select id="ordem" name="ordem">
                    <option value="recentes" <?= $fOrd === 'recentes' ? 'selected' : '' ?>>Mais recentes</option>
                    <option value="antigos" <?= $fOrd === 'antigos' ? 'selected' : '' ?>>Mais antigos</option>
                    <option value="valor" <?= $fOrd === 'valor' ? 'selected' : '' ?>>Maior valor</option>
                </select>
            </div>
            <div class="acoes">
                <button type="submit" class="btn btn-pequeno">🔎 Filtrar</button>
                <?php if ($temFiltro): ?><a class="btn btn-contorno btn-pequeno" href="admin_historico.php?id_usuario=<?= (int) $idUsuario ?>">Limpar</a><?php endif; ?>
            </div>
        </form>

        <?php if (count($chamados) === 0): ?>
            <article class="card sem-resultado">Nenhum chamado encontrado<?= $temFiltro ? ' com esses filtros' : ' para este usuário' ?>.</article>
        <?php endif; ?>

        <?php foreach ($chamados as $c): ?>
            <article class="card hist-item">
                <div class="hist-linha">
                    <strong>#<?= (int) $c['id_chamado'] ?> · <?= $h($nomesAvaria[$c['avaria']] ?? $c['avaria']) ?></strong>
                    <span class="badge <?= $badgeStatus[$c['status']] ?? '' ?>"><?= $h($nomesStatus[$c['status']] ?? ($c['status'] !== '' ? $c['status'] : 'status inválido')) ?></span>
                </div>
                <div class="usr-meta">
                    <?= $h($c['marca'] . ' ' . $c['modelo']) ?> · <?= $h($c['placa']) ?> ·
                    <?= $h(date('d/m/Y H:i', strtotime($c['criado_em']))) ?>
                </div>
                <div class="usr-meta">
                    <?= $usuario['tipo'] === 'PRESTADOR' ? 'Cliente' : 'Prestador' ?>: <strong><?= $h($c['outra_parte'] ?? '— (sem prestador)') ?></strong>
                    <?php if ($c['valor_total'] !== null): ?>
                        · 💰 R$ <?= number_format((float) $c['valor_total'], 2, ',', '.') ?> (<?= $h(str_replace('_', ' ', $c['pag_status'])) ?>)
                    <?php else: ?>
                        · sem pagamento
                    <?php endif; ?>
                    <?php if ($c['nota_recebida'] !== null): ?>
                        · Nota recebida: <?= str_repeat('★', (int) $c['nota_recebida']) ?>
                    <?php endif; ?>
                </div>
                <?php if (!empty($c['descricao'])): ?><div class="usr-meta">“<?= $h($c['descricao']) ?>”</div><?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
    </main>
</div>
</body>
</html>
