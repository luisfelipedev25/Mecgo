<?php
require_once 'auth.php';
require_once 'conexao.php';

exigirLogin('ADMIN');

$idAdminLogado = (int) $_SESSION['id_usuario'];
$erro = '';
$sucesso = isset($_GET['msg']) && $_GET['msg'] === 'atualizado'
    ? 'Status do usuário atualizado com sucesso!'
    : '';

// Processa alteração de status (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idAlvo = (int) ($_POST['id_usuario'] ?? 0);
    $novoStatus = $_POST['novo_status'] ?? '';

    if ($idAlvo === $idAdminLogado) {
        $erro = 'Você não pode alterar o status da sua própria conta administrativa.';
    } elseif ($idAlvo > 0 && in_array($novoStatus, ['ativo', 'suspenso', 'pendente'], true)) {
        try {
            $stmt = $pdo->prepare('UPDATE usuario SET status = ? WHERE id_usuario = ?');
            $stmt->execute([$novoStatus, $idAlvo]);

            header('Location: admin_usuarios.php?' . http_build_query(array_merge($_GET, ['msg' => 'atualizado'])));
            exit;
        } catch (PDOException $e) {
            $erro = 'Erro ao atualizar status do usuário: ' . $e->getMessage();
        }
    }
}

// ---- Filtros (GET) ----
$busca  = trim($_GET['q'] ?? '');
$fTipo  = $_GET['tipo'] ?? '';
$fStat  = $_GET['status'] ?? '';
$fCat   = trim($_GET['categoria'] ?? '');
$fOrd   = $_GET['ordem'] ?? 'recentes';

$where = [];
$params = [];
if ($busca !== '') {
    $where[] = '(u.nome LIKE :q OR u.email LIKE :q OR u.telefone LIKE :q OR u.cpf LIKE :q OR p.empresa LIKE :q)';
    $params[':q'] = '%' . $busca . '%';
}
if (in_array($fTipo, ['CLIENTE', 'PRESTADOR', 'ADMIN'], true)) {
    $where[] = 'u.tipo = :tipo';
    $params[':tipo'] = $fTipo;
}
if (in_array($fStat, ['ativo', 'pendente', 'suspenso'], true)) {
    $where[] = 'u.status = :st';
    $params[':st'] = $fStat;
}
if ($fCat !== '') {
    $where[] = 'p.categorias LIKE :cat';
    $params[':cat'] = '%' . $fCat . '%';
}
$ordens = [
    'recentes' => 'u.id_usuario DESC',
    'antigos'  => 'u.id_usuario ASC',
    'nome'     => 'u.nome ASC',
];
$orderBy = $ordens[$fOrd] ?? $ordens['recentes'];

$stmtLista = $pdo->prepare("
    SELECT u.id_usuario, u.nome, u.email, u.telefone, u.tipo, u.status, u.criado_em,
           p.empresa, p.categorias
    FROM usuario u
    LEFT JOIN prestador p ON p.id_prestador = u.id_usuario
    " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
    ORDER BY $orderBy
");
$stmtLista->execute($params);
$usuarios = $stmtLista->fetchAll(PDO::FETCH_ASSOC);
$temFiltro = $busca !== '' || $fTipo !== '' || $fStat !== '' || $fCat !== '' || $fOrd !== 'recentes';

$labelsTipo = [
    'CLIENTE'   => 'Motorista',
    'PRESTADOR' => 'Prestador',
    'ADMIN'     => 'Administrador',
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#e66927">
    <title>Usuários | Admin | MecGo</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .filtros { display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; background:#fff; border:1px solid #e5e5e5; border-radius:12px; padding:12px; margin:0 0 14px; }
        .filtros .f { display:flex; flex-direction:column; gap:3px; flex:1 1 150px; min-width:130px; }
        .filtros .f.busca { flex:2 1 240px; }
        .filtros label { font-size:.72rem; font-weight:700; color:var(--muted); margin:0; }
        .filtros input, .filtros select { padding:9px 10px; border:1px solid #ccc; border-radius:8px; font-size:.9rem; width:100%; }
        .filtros .acoes { display:flex; gap:6px; }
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
            <a href="admin_usuarios.php" class="ativo">👥 Usuários</a>
            <a href="admin_historico.php">📜 Histórico</a>
            <a href="admin_financeiro.php">💰 Financeiro</a>
            <a href="admin_disputas.php">⚖️ Disputas</a>
        </nav>
    </header>

    <main class="content admin-conteudo">
        <div class="cabecalho-lista">
            <h1 class="admin-titulo" style="margin:0">👥 Gestão de usuários</h1>
            <span class="badge badge-categoria"><?= count($usuarios) ?> <?= $temFiltro ? 'resultado(s)' : 'contas' ?></span>
        </div>
        <p class="dica" style="margin:0 .25rem 1rem">Gerencie o acesso de motoristas e prestadores na plataforma.</p>

        <?php if ($sucesso !== ''): ?>
            <div class="alert alert-success" role="status" style="margin-bottom:14px;">
                <?= htmlspecialchars($sucesso) ?>
            </div>
        <?php endif; ?>

        <?php if ($erro !== ''): ?>
            <div style="background:#fdecea;color:#b71c1c;padding:12px;border-radius:10px;margin-bottom:14px;font-size:14px;">
                <?= htmlspecialchars($erro) ?>
            </div>
        <?php endif; ?>

        <form method="get" class="filtros" role="search">
            <div class="f busca">
                <label for="q">Buscar</label>
                <input type="search" id="q" name="q" value="<?= htmlspecialchars($busca) ?>" placeholder="Nome, e-mail, telefone, CPF ou empresa">
            </div>
            <div class="f">
                <label for="tipo">Tipo</label>
                <select id="tipo" name="tipo">
                    <option value="">Todos</option>
                    <option value="CLIENTE" <?= $fTipo === 'CLIENTE' ? 'selected' : '' ?>>Motoristas</option>
                    <option value="PRESTADOR" <?= $fTipo === 'PRESTADOR' ? 'selected' : '' ?>>Prestadores</option>
                    <option value="ADMIN" <?= $fTipo === 'ADMIN' ? 'selected' : '' ?>>Administradores</option>
                </select>
            </div>
            <div class="f">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Todos</option>
                    <option value="ativo" <?= $fStat === 'ativo' ? 'selected' : '' ?>>Ativo</option>
                    <option value="pendente" <?= $fStat === 'pendente' ? 'selected' : '' ?>>Pendente</option>
                    <option value="suspenso" <?= $fStat === 'suspenso' ? 'selected' : '' ?>>Suspenso</option>
                </select>
            </div>
            <div class="f">
                <label for="categoria">Categoria (prestador)</label>
                <input type="text" id="categoria" name="categoria" value="<?= htmlspecialchars($fCat) ?>" placeholder="Ex.: pneu, bateria">
            </div>
            <div class="f">
                <label for="ordem">Ordenar por</label>
                <select id="ordem" name="ordem">
                    <option value="recentes" <?= $fOrd === 'recentes' ? 'selected' : '' ?>>Mais recentes</option>
                    <option value="antigos" <?= $fOrd === 'antigos' ? 'selected' : '' ?>>Mais antigos</option>
                    <option value="nome" <?= $fOrd === 'nome' ? 'selected' : '' ?>>Nome (A–Z)</option>
                </select>
            </div>
            <div class="acoes">
                <button type="submit" class="btn btn-pequeno">🔎 Filtrar</button>
                <?php if ($temFiltro): ?><a href="admin_usuarios.php" class="btn btn-contorno btn-pequeno">Limpar</a><?php endif; ?>
            </div>
        </form>

        <?php if (count($usuarios) === 0): ?>
            <article class="card sem-resultado">Nenhum usuário encontrado com esses filtros.</article>
        <?php endif; ?>
        <div class="usr-lista">
            <?php foreach ($usuarios as $u): ?>
                <?php
                $idU = (int) $u['id_usuario'];
                $statusAtual = $u['status'];
                $nomeExib = !empty($u['empresa']) ? $u['empresa'] . ' (' . $u['nome'] . ')' : $u['nome'];

                if ($statusAtual === 'ativo') {
                    $badgeClass = 'badge-ativo';
                    $badgeTxt = 'Ativo';
                } elseif ($statusAtual === 'pendente') {
                    $badgeClass = 'badge-aguardando';
                    $badgeTxt = 'Pendente';
                } else {
                    $badgeClass = 'badge-susp';
                    $badgeTxt = 'Suspenso';
                }
                ?>
                <article class="card usr">
                    <div class="usr-topo">
                        <div>
                            <h2><?= htmlspecialchars($nomeExib) ?></h2>
                            <div class="usr-meta">
                                <?= htmlspecialchars($labelsTipo[$u['tipo']] ?? $u['tipo']) ?>
                                <?= !empty($u['categorias']) ? ' · ' . htmlspecialchars($u['categorias']) : '' ?>
                                · <?= htmlspecialchars($u['email']) ?>
                            </div>
                        </div>
                    </div>

                    <div class="usr-estado">
                        <span class="badge <?= $badgeClass ?>"><?= $badgeTxt ?></span>
                    </div>

                    <?php if ($idU !== $idAdminLogado): ?>
                        <div class="usr-acoes">
                            <?php if ($u['tipo'] !== 'ADMIN'): ?><a class="btn btn-contorno" href="admin_historico.php?id_usuario=<?= $idU ?>">📜 Histórico</a><?php endif; ?>
                            <?php if ($statusAtual !== 'ativo'): ?>
                                <form action="" method="post" style="display:inline;">
                                    <input type="hidden" name="id_usuario" value="<?= $idU ?>">
                                    <input type="hidden" name="novo_status" value="ativo">
                                    <button type="submit" class="btn btn-contorno">Reativar / Ativar</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($statusAtual !== 'suspenso'): ?>
                                <form action="" method="post" style="display:inline;"
                                      onsubmit="return confirm('Suspender o acesso de <?= htmlspecialchars(addslashes($u['nome'])) ?>?');">
                                    <input type="hidden" name="id_usuario" value="<?= $idU ?>">
                                    <input type="hidden" name="novo_status" value="suspenso">
                                    <button type="submit" class="btn btn-perigo">Suspender</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="usr-acoes">
                            <span class="usr-meta">Conta atual</span>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </main>
</div>
</body>
</html>
