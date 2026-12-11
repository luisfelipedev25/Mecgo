<?php
// MecGo - Serviço em andamento (PRESTADOR)  |  htdocs/mecgo/servico_andamento.php
// Abrir com: servico_andamento.php?id_chamado=NUMERO  (sem id: abre o último atendimento do prestador)
require_once 'auth.php';
require_once 'conexao.php';

exigirLogin('PRESTADOR');

$idPrestador = (int) $_SESSION['id_usuario'];
$idChamado   = (int) ($_GET['id_chamado'] ?? $_POST['id_chamado'] ?? 0);
$erro = '';
$sucesso = '';

// Sem id: mostra a LISTA com todos os serviços do prestador (aba "Serviços")
$modoLista = ($idChamado === 0);
$aba = $_GET['aba'] ?? 'ativos';
$lista = [];
$contagem = ['ativos' => 0, 'concluidos' => 0, 'cancelados' => 0];
if ($modoLista) {
    $st = $pdo->prepare("
        SELECT c.id_chamado, c.avaria, c.status, c.criado_em, c.taxa_cancelamento,
               v.marca, v.modelo, v.placa, u.nome AS cliente_nome, u.telefone AS cliente_telefone,
               o.valor, pg.status AS pag_status,
               (SELECT COUNT(*) FROM avaliacao a WHERE a.id_chamado = c.id_chamado AND a.id_avaliador = :p2) AS ja_avaliou
        FROM chamado c
        INNER JOIN orcamento o ON o.id_chamado = c.id_chamado AND o.status = 'aceito' AND o.id_prestador = :p1
        INNER JOIN veiculo v ON v.id_veiculo = c.id_veiculo
        INNER JOIN usuario u ON u.id_usuario = c.id_cliente
        LEFT JOIN pagamento pg ON pg.id_chamado = c.id_chamado
        WHERE c.id_prestador = :p3
        ORDER BY FIELD(c.status,'em_atendimento','deslocamento','concluido','cancelado'), c.id_chamado DESC");
    $st->execute([':p1' => $idPrestador, ':p2' => $idPrestador, ':p3' => $idPrestador]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $g = in_array($r['status'], ['deslocamento', 'em_atendimento'], true) ? 'ativos' : ($r['status'] === 'concluido' ? 'concluidos' : 'cancelados');
        $contagem[$g]++;
        if ($g === $aba) { $lista[] = $r; }
    }
}

$msgs = [
    'status'   => 'Status atualizado! O cliente já vê a mudança.',
    'avaliado' => 'Avaliação enviada. Obrigado!',
];
$sucesso = $msgs[$_GET['msg'] ?? ''] ?? '';

// Próximo passo permitido a partir de cada status
$fluxo = [
    'deslocamento'   => ['proximo' => 'em_atendimento', 'botao' => '📍 Cheguei ao local',  'texto' => 'O mecânico chegou ao local e iniciou o atendimento.'],
    'em_atendimento' => ['proximo' => 'concluido',      'botao' => '✅ Concluir serviço',  'texto' => 'Serviço marcado como concluído pelo mecânico.'],
];

// Consulta leve de status (o prestador é avisado se o cliente cancelar)
if (isset($_GET['json']) && $idChamado > 0) {
    $q = $pdo->prepare('SELECT status FROM chamado WHERE id_chamado = ? AND id_prestador = ?');
    $q->execute([$idChamado, $idPrestador]);
    header('Content-Type: application/json');
    echo json_encode(['status' => $q->fetchColumn()]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $idChamado > 0) {
    $acao = $_POST['acao'] ?? '';

    // GPS do prestador (enviado em segundo plano pelo JavaScript)
    if ($acao === 'posicao') {
        header('Content-Type: application/json');
        $lat = (float) ($_POST['lat'] ?? 0);
        $lng = (float) ($_POST['lng'] ?? 0);
        $ok = false;
        if (abs($lat) > 0 && abs($lat) <= 90 && abs($lng) > 0 && abs($lng) <= 180) {
            $up = $pdo->prepare("UPDATE chamado SET lat_prestador = ?, lng_prestador = ?, pos_atualizada_em = NOW()
                                 WHERE id_chamado = ? AND id_prestador = ? AND status IN ('deslocamento','em_atendimento')");
            $up->execute([$lat, $lng, $idChamado, $idPrestador]);
            $ok = true;
        }
        echo json_encode(['ok' => $ok]);
        exit;
    }
    try {
        if ($acao === 'avancar') {
            $st = $pdo->prepare('SELECT status FROM chamado WHERE id_chamado = ? AND id_prestador = ?');
            $st->execute([$idChamado, $idPrestador]);
            $atual = $st->fetchColumn();
            if ($atual !== false && isset($fluxo[$atual])) {
                $f = $fluxo[$atual];
                // "AND status = atual" evita avançar duas vezes com duplo clique
                $up = $pdo->prepare('UPDATE chamado SET status = ? WHERE id_chamado = ? AND id_prestador = ? AND status = ?');
                $up->execute([$f['proximo'], $idChamado, $idPrestador, $atual]);
                if ($up->rowCount() > 0) {
                    $pdo->prepare("INSERT INTO mensagem (id_chamado, id_remetente, conteudo, tipo) VALUES (?, NULL, ?, 'sistema')")
                        ->execute([$idChamado, $f['texto']]);
                }
            }
            header("Location: servico_andamento.php?id_chamado={$idChamado}&msg=status");
            exit;
        } elseif ($acao === 'avaliar') {
            $nota = (int) ($_POST['nota'] ?? 0);
            $comentario = trim($_POST['comentario'] ?? '');
            $st = $pdo->prepare("SELECT id_cliente FROM chamado WHERE id_chamado = ? AND id_prestador = ? AND status = 'concluido'");
            $st->execute([$idChamado, $idPrestador]);
            $idCliente = (int) $st->fetchColumn();
            if ($idCliente > 0 && $nota >= 1 && $nota <= 5) {
                $ja = $pdo->prepare('SELECT 1 FROM avaliacao WHERE id_chamado = ? AND id_avaliador = ? LIMIT 1');
                $ja->execute([$idChamado, $idPrestador]);
                if (!$ja->fetch()) {
                    $pdo->prepare('INSERT INTO avaliacao (id_chamado, id_avaliador, id_avaliado, nota, comentario) VALUES (?, ?, ?, ?, ?)')
                        ->execute([$idChamado, $idPrestador, $idCliente, $nota, $comentario !== '' ? mb_substr($comentario, 0, 500) : null]);
                }
                header("Location: servico_andamento.php?id_chamado={$idChamado}&msg=avaliado");
                exit;
            }
            $erro = 'Escolha uma nota de 1 a 5.';
        }
    } catch (PDOException $e) {
        $erro = 'Erro ao processar: ' . $e->getMessage();
    }
}

$chamado = $pagamento = $minhaAval = null;
if ($idChamado > 0) {
    $st = $pdo->prepare("
        SELECT c.*, v.marca, v.modelo, v.placa, v.cor,
               u.nome AS cliente_nome, u.telefone AS cliente_telefone,
               o.valor, o.tempo_estimado
        FROM chamado c
        INNER JOIN veiculo v ON v.id_veiculo = c.id_veiculo
        INNER JOIN usuario u ON u.id_usuario = c.id_cliente
        LEFT JOIN orcamento o ON o.id_chamado = c.id_chamado AND o.status = 'aceito'
        WHERE c.id_chamado = ? AND c.id_prestador = ? LIMIT 1");
    $st->execute([$idChamado, $idPrestador]);
    $chamado = $st->fetch(PDO::FETCH_ASSOC);
    if ($chamado) {
        $st = $pdo->prepare('SELECT * FROM pagamento WHERE id_chamado = ? LIMIT 1');
        $st->execute([$idChamado]);
        $pagamento = $st->fetch(PDO::FETCH_ASSOC);
        $st = $pdo->prepare('SELECT * FROM avaliacao WHERE id_chamado = ? AND id_avaliador = ? LIMIT 1');
        $st->execute([$idChamado, $idPrestador]);
        $minhaAval = $st->fetch(PDO::FETCH_ASSOC);
    }
}

$status = $chamado['status'] ?? '';
$etapas = ['deslocamento' => 'A caminho', 'em_atendimento' => 'No local / atendendo', 'concluido' => 'Concluído'];
$nomesAvaria = ['pneu' => '🛞 Pneu furado', 'bateria' => '🔋 Bateria', 'guincho' => '🚛 Guincho', 'pane' => '⚙️ Pane mecânica'];
$h = fn($v) => htmlspecialchars((string) $v);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#e66927">
    <title>Serviço em andamento | MecGo Prestador</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        #mapa-guia { height: 300px; border-radius: 12px; margin: 10px 0; z-index: 0; }
        .pin-emoji { font-size: 26px; line-height: 1; text-align: center; filter: drop-shadow(0 2px 2px rgba(0,0,0,.35)); }
        .guia-info { display:flex; justify-content:space-between; gap:8px; font-weight:700; margin:4px 0; }
    </style>
</head>
<body>
<div class="app">
    <header class="topbar">
        <div class="topbar-linha">
            <div class="brand">Mec<span>Go</span></div>
            <a href="logout.php" class="sair">Sair ➜</a>
        </div>
        <h1>🔧 <?= $modoLista ? 'Meus serviços' : 'Serviço em andamento' ?></h1>
        <p class="sub"><?= $modoLista ? 'Todos os clientes que você está atendendo, em um só lugar.' : 'Atualize cada etapa; o cliente acompanha em tempo real.' ?></p>
    </header>

    <main class="content">
        <?php if ($chamado && in_array($status, ['deslocamento', 'em_atendimento'], true)): ?>
            <div style="background:#fff3e8;border:1px solid #f3c9a8;color:#8a3d0c;border-radius:12px;padding:8px 12px;margin-bottom:12px;font-size:.85rem;">
                🎯 Você está em atendimento. Novos chamados ficam bloqueados até concluir este serviço.
            </div>
        <?php endif; ?>
        <?php if ($sucesso !== ''): ?><div class="alert alert-success" role="status" style="margin-bottom:12px;"><?= $h($sucesso) ?></div><?php endif; ?>
        <?php if ($erro !== ''): ?><div style="background:#fdecea;color:#b71c1c;padding:12px;border-radius:10px;margin-bottom:12px;font-size:14px;"><?= $h($erro) ?></div><?php endif; ?>

        <?php if ($modoLista): ?>
            <div style="display:flex;gap:6px;margin-bottom:12px;flex-wrap:wrap;">
                <?php foreach (['ativos' => 'Em andamento', 'concluidos' => 'Concluídos', 'cancelados' => 'Cancelados'] as $k => $rot): ?>
                    <a href="servico_andamento.php?aba=<?= $k ?>" class="btn btn-pequeno <?= $aba === $k ? '' : 'btn-contorno' ?>"><?= $rot ?> (<?= $contagem[$k] ?>)</a>
                <?php endforeach; ?>
            </div>

            <?php if (count($lista) === 0): ?>
                <article class="card" style="text-align:center;color:var(--muted);">
                    <?= $aba === 'ativos' ? 'Nenhum serviço em andamento. Quando um cliente aceitar seu orçamento, ele aparece aqui.' : 'Nada por aqui ainda.' ?>
                    <p><a class="btn btn-pequeno" href="painel_chamados.php">Ver chamados</a></p>
                </article>
            <?php endif; ?>

            <?php foreach ($lista as $r): ?>
                <?php $rotSt = ['deslocamento' => '🚗 A caminho', 'em_atendimento' => '🛠️ No local', 'concluido' => '✅ Concluído', 'cancelado' => '❌ Cancelado'][$r['status']] ?? $r['status']; ?>
                <article class="card">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                        <strong><?= $h(['pneu' => '🛞 Pneu furado', 'bateria' => '🔋 Bateria', 'guincho' => '🚛 Guincho', 'pane' => '⚙️ Pane mecânica'][$r['avaria']] ?? $r['avaria']) ?></strong>
                        <span class="badge <?= $r['status'] === 'concluido' ? 'badge-concl' : ($r['status'] === 'cancelado' ? 'badge-canc' : 'badge-andamento') ?>"><?= $rotSt ?></span>
                    </div>
                    <div style="font-size:.88rem;color:var(--muted);margin:4px 0;">
                        👤 <?= $h($r['cliente_nome']) ?> · <?= $h($r['marca'] . ' ' . $r['modelo']) ?> · <span class="placa mini"><?= $h($r['placa']) ?></span>
                    </div>
                    <div style="font-size:.88rem;margin-bottom:8px;">
                        💰 R$ <?= number_format((float) $r['valor'], 2, ',', '.') ?>
                        <?php if ($r['status'] === 'cancelado' && (float) $r['taxa_cancelamento'] > 0): ?> · taxa recebida R$ <?= number_format((float) $r['taxa_cancelamento'], 2, ',', '.') ?>
                        <?php elseif ($r['pag_status']): ?> · <?= $r['pag_status'] === 'liberado' ? 'repasse liberado' : ($r['pag_status'] === 'estornado' ? 'estornado' : '🔒 em custódia') ?>
                        <?php else: ?> · ⏳ aguardando pagamento<?php endif; ?>
                        · <?= $h(date('d/m H:i', strtotime($r['criado_em']))) ?>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <a class="btn btn-pequeno" href="servico_andamento.php?id_chamado=<?= (int) $r['id_chamado'] ?>"><?= $r['status'] === 'concluido' && !$r['ja_avaliou'] ? '⭐ Abrir e avaliar' : 'Abrir' ?></a>
                        <?php if (in_array($r['status'], ['deslocamento', 'em_atendimento'], true)): ?>
                            <a class="btn btn-contorno btn-pequeno" href="chat.php?id_chamado=<?= (int) $r['id_chamado'] ?>">💬 Chat</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php elseif (!$chamado): ?>
            <article class="card" style="text-align:center;color:var(--muted);">
                Atendimento não encontrado.
                <p><a class="btn btn-pequeno" href="servico_andamento.php">Ver todos os serviços</a></p>
            </article>
        <?php else: ?>
            <p style="margin:0 0 8px;"><a href="servico_andamento.php">‹ Todos os serviços</a></p>
            <article class="card">
                <p class="status-grande <?= $status === 'concluido' ? 'verde' : '' ?>">
                    <?= ['deslocamento' => '🚗 A caminho do cliente', 'em_atendimento' => '🛠️ Atendimento em andamento', 'concluido' => '✅ Serviço concluído', 'cancelado' => '❌ Cancelado'][$status] ?? $h($status) ?>
                </p>
                <div class="prog-leg">
                    <?php $passou = true; foreach ($etapas as $k => $nome): ?>
                        <span style="<?= $k === $status ? 'font-weight:700;color:#e66927' : '' ?>"><?= $h($nome) ?></span>
                    <?php endforeach; ?>
                </div>

                <?php if ($status === 'cancelado'): ?>
                    <div style="background:#fdecea;color:#b71c1c;padding:10px 12px;border-radius:10px;margin:10px 0;font-size:.9rem;">
                        O cliente cancelou este chamado<?= !empty($chamado['cancelado_em']) ? ' em ' . date('d/m/Y H:i', strtotime($chamado['cancelado_em'])) : '' ?>.
                        <?php if ((float) ($chamado['taxa_cancelamento'] ?? 0) > 0): ?>
                            Você recebe a taxa de cancelamento de <strong>R$ <?= number_format((float) $chamado['taxa_cancelamento'], 2, ',', '.') ?></strong> (descontada a comissão do MecGo).
                        <?php else: ?>Sem taxa de cancelamento.<?php endif; ?>
                        <?php if (!empty($chamado['motivo_cancelamento'])): ?><br>Motivo: <?= $h($chamado['motivo_cancelamento']) ?><?php endif; ?>
                    </div>
                <?php endif; ?>

                <div style="background:#f8f8f8;padding:10px 12px;border-radius:10px;margin:10px 0;font-size:.9rem;">
                    <strong><?= $h($nomesAvaria[$chamado['avaria']] ?? $chamado['avaria']) ?></strong> ·
                    <?= $h($chamado['marca'] . ' ' . $chamado['modelo']) ?> <span class="placa mini"><?= $h($chamado['placa']) ?></span>
                    <?php if (!empty($chamado['descricao'])): ?><div style="color:var(--muted);margin-top:4px;">“<?= $h($chamado['descricao']) ?>”</div><?php endif; ?>
                </div>

                <p style="margin:6px 0;">👤 <strong><?= $h($chamado['cliente_nome']) ?></strong> · <?= $h($chamado['cliente_telefone']) ?></p>
                <p style="margin:6px 0;">💰 R$ <?= number_format((float) $chamado['valor'], 2, ',', '.') ?>
                    <?php if ($pagamento): ?>
                        · <?= $pagamento['status'] === 'liberado' ? '✅ Repasse liberado' : '🔒 Pago e em custódia (R$ ' . number_format((float) $pagamento['valor_prestador'], 2, ',', '.') . ' para você)' ?>
                    <?php else: ?>
                        · ⏳ Cliente ainda não pagou
                    <?php endif; ?>
                </p>

                <?php if ($status === 'deslocamento' || $status === 'em_atendimento'): ?>
                    <div class="guia-info"><span id="guia-dist">📏 calculando…</span><span id="guia-tempo">⏱️ —</span></div>
                    <div id="mapa-guia"></div>
                    <button type="button" id="btn-sim" class="btn btn-contorno btn-pequeno">🧪 Simular deslocamento (teste no mesmo PC)</button>
                <?php endif; ?>

                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;">
                    <a class="btn btn-contorno btn-pequeno" href="chat.php?id_chamado=<?= (int) $idChamado ?>">💬 Chat</a>
                    <a class="btn btn-contorno btn-pequeno" target="_blank" rel="noopener"
                       href="https://www.google.com/maps/dir/?api=1&destination=<?= urlencode($chamado['latitude'] . ',' . $chamado['longitude']) ?>">🧭 Rota</a>
                </div>

                <?php if (isset($fluxo[$status])): ?>
                    <form method="post" style="margin-top:14px;">
                        <input type="hidden" name="acao" value="avancar">
                        <input type="hidden" name="id_chamado" value="<?= (int) $idChamado ?>">
                        <button type="submit" class="btn" style="width:100%"><?= $fluxo[$status]['botao'] ?></button>
                    </form>
                <?php endif; ?>
            </article>

            <?php if ($status === 'concluido'): ?>
                <article class="card">
                    <h2 style="font-size:1.05rem;margin:0 0 8px;">⭐ Avaliar o cliente</h2>
                    <?php if ($minhaAval): ?>
                        <p>Você avaliou: <strong><?= str_repeat('★', (int) $minhaAval['nota']) . str_repeat('☆', 5 - (int) $minhaAval['nota']) ?></strong></p>
                        <?php if (!empty($minhaAval['comentario'])): ?><p style="color:var(--muted)">“<?= $h($minhaAval['comentario']) ?>”</p><?php endif; ?>
                        <p><a class="btn btn-pequeno" href="painel_chamados.php">Voltar aos chamados</a></p>
                    <?php else: ?>
                        <form method="post">
                            <input type="hidden" name="acao" value="avaliar">
                            <input type="hidden" name="id_chamado" value="<?= (int) $idChamado ?>">
                            <p style="margin:0 0 8px;">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <label style="margin-right:10px;"><input type="radio" name="nota" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>> <?= $i ?>★</label>
                                <?php endfor; ?>
                            </p>
                            <textarea name="comentario" maxlength="500" rows="3" placeholder="Comentário (opcional)" style="width:100%;margin-bottom:8px;"></textarea>
                            <button type="submit" class="btn" style="width:100%">Enviar avaliação</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <nav class="nav-inferior cinco" aria-label="Navegação principal">
        <a href="painel_chamados.php"><span class="ico">🛠️</span>Chamados</a>
        <a href="servico_andamento.php" class="ativo"><span class="ico">🔧</span>Serviços</a>
        <a href="chat.php"><span class="ico">💬</span>Mensagens</a>
        <a href="ganhos.php"><span class="ico">💰</span>Ganhos</a>
        <a href="perfil_prestador.php"><span class="ico">👤</span>Perfil</a>
    </nav>
</div>
<?php if ($chamado && ($status === 'deslocamento' || $status === 'em_atendimento')): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    const destino = [<?= (float) $chamado['latitude'] ?>, <?= (float) $chamado['longitude'] ?>];
    const idChamado = <?= (int) $idChamado ?>;
    const mapa = L.map('mapa-guia').setView(destino, 15);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(mapa);
    const icone = (e) => L.divIcon({ className: '', html: '<div class="pin-emoji">' + e + '</div>', iconSize: [30, 30], iconAnchor: [15, 28] });
    L.marker(destino, { icon: icone('📍') }).addTo(mapa).bindTooltip('Cliente', { permanent: true, direction: 'top', offset: [0, -26] });
    let eu = null, marcaEu = null, linha = null, rota = [], simulando = false, ultimoEnvio = 0, ultimaRota = 0;

    function distM(a, b) { return mapa.distance(a, b); }
    function fmt(m) { return m >= 1000 ? (m / 1000).toFixed(1).replace('.', ',') + ' km' : Math.round(m) + ' m'; }

    function atualizaRota() {
        const url = 'https://router.project-osrm.org/route/v1/driving/' + eu[1] + ',' + eu[0] + ';' + destino[1] + ',' + destino[0] + '?overview=full&geometries=geojson';
        fetch(url).then(r => r.json()).then(d => {
            if (!d.routes || !d.routes[0]) return;
            rota = d.routes[0].geometry.coordinates.map(c => [c[1], c[0]]);
            if (linha) linha.setLatLngs(rota); else linha = L.polyline(rota, { color: '#1f66ff', weight: 6, opacity: .85 }).addTo(mapa);
            document.getElementById('guia-dist').textContent = '📏 ' + fmt(d.routes[0].distance);
            document.getElementById('guia-tempo').textContent = '⏱️ ' + Math.max(1, Math.round(d.routes[0].duration / 60)) + ' min';
        }).catch(() => {
            document.getElementById('guia-dist').textContent = '📏 ' + fmt(distM(eu, destino)) + ' (em linha reta)';
        });
    }

    function novaPosicao(p) {
        eu = p;
        if (!marcaEu) {
            marcaEu = L.marker(eu, { icon: icone('🔧') }).addTo(mapa).bindTooltip('Você', { permanent: true, direction: 'top', offset: [0, -26] });
            mapa.fitBounds([eu, destino], { padding: [40, 40] });
        } else { marcaEu.setLatLng(eu); }
        const agora = Date.now();
        if (agora - ultimaRota > 15000) { ultimaRota = agora; atualizaRota(); }
        if (agora - ultimoEnvio > 3000) {
            ultimoEnvio = agora;
            const fd = new FormData();
            fd.append('acao', 'posicao'); fd.append('id_chamado', idChamado);
            fd.append('lat', eu[0]); fd.append('lng', eu[1]);
            fetch('servico_andamento.php', { method: 'POST', body: fd }).catch(() => {});
        }
    }

    if (navigator.geolocation) {
        navigator.geolocation.watchPosition(function (pos) {
            if (!simulando) novaPosicao([pos.coords.latitude, pos.coords.longitude]);
        }, function () {
            document.getElementById('guia-dist').textContent = '⚠️ Ative a localização do navegador';
        }, { enableHighAccuracy: true, maximumAge: 2000, timeout: 15000 });
    }

    // Simulação: percorre a rota calculada até o cliente (para testar sem sair do lugar)
    document.getElementById('btn-sim').addEventListener('click', function () {
        if (simulando) return;
        if (rota.length < 2) { alert('Aguarde o cálculo da rota (ou ative o GPS) e tente de novo.'); return; }
        simulando = true; this.disabled = true;
        const caminho = rota.slice(); let i = 0;
        const passo = Math.max(1, Math.floor(caminho.length / 40));
        const t = setInterval(function () {
            i = Math.min(i + passo, caminho.length - 1);
            novaPosicao(caminho[i]);
            document.getElementById('guia-dist').textContent = '📏 ' + fmt(distM(caminho[i], destino));
            if (i >= caminho.length - 1) clearInterval(t);
        }, 1500);
    });
})();
</script>
<?php endif; ?>
<?php if ($chamado && in_array($status, ['deslocamento', 'em_atendimento'], true)): ?>
<script>
// Se o cliente cancelar (ou o status mudar), recarrega a tela
setInterval(function () {
    fetch('servico_andamento.php?id_chamado=<?= (int) $idChamado ?>&json=1', { cache: 'no-store' })
        .then(r => r.json()).then(d => { if (d.status && d.status !== <?= json_encode($status) ?>) location.reload(); })
        .catch(() => {});
}, 5000);
</script>
<?php endif; ?>
</body>
</html>
