<?php
require_once 'auth.php';
require_once 'conexao.php';

exigirLogin('CLIENTE');

$nomeCompleto = trim($_SESSION['nome'] ?? 'Motorista');
$primeiroNome = explode(' ', $nomeCompleto)[0];

// Conta quantos prestadores ativos existem no banco
$totalMecanicos = 0;
try {
    $stmt = $pdo->query("
        SELECT COUNT(*) 
        FROM prestador p
        INNER JOIN usuario u ON u.id_usuario = p.id_prestador
        WHERE u.status = 'ativo'
    ");
    $totalMecanicos = (int) $stmt->fetchColumn();
} catch (PDOException $e) {
    $totalMecanicos = 0;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#e66927">
    <title>Início | MecGo</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        .nav-inferior { z-index:800 !important; }
        .mapa-app::before, .mapa-app::after { display:none !important; }
        #mapa-real { position:absolute; inset:0; z-index:0; isolation:isolate; }
        .mapa-app .busca-flutuante { z-index:650; }
        .mapa-app .folha { z-index:600; }
        .pin-emoji { font-size:28px; line-height:1; text-align:center; filter:drop-shadow(0 2px 2px rgba(0,0,0,.35)); }
    </style>
</head>
<body>
<div class="app mapa-tela">

    <div class="mapa-app" role="region" aria-label="Mapa com a sua localização">
        <div id="mapa-real"></div>
        <div class="busca-flutuante" id="endereco">📍 Localizando você…</div>

        <section class="folha" style="padding-bottom:5.4rem">
            <h2>Olá, <?= htmlspecialchars($primeiroNome) ?>! Está com problema no carro?</h2>
            <p class="centro-txt" style="margin:0 0 .8rem;font-size:.9rem;color:var(--muted)">
                <?php if ($totalMecanicos === 1): ?>
                    1 mecânico disponível perto de você.
                <?php elseif ($totalMecanicos > 1): ?>
                    <?= $totalMecanicos ?> mecânicos disponíveis perto de você.
                <?php else: ?>
                    Pronto para solicitar assistência na sua região.
                <?php endif; ?>
            </p>
            <a href="servicos.php" class="btn">Pedir socorro</a>
        </section>
    </div>

    <nav class="nav-inferior" aria-label="Navegação principal">
        <a href="perfil.php"><span class="ico">👤</span>Perfil</a>
        <a href="servicos.php"><span class="ico">🔧</span>Serviços</a>
        <a href="inicio.php" class="ativo"><span class="ico">🏠</span>Início</a>
        <a href="notificacoes.php"><span class="ico">🔔</span>Notificações<span class="ponto-notif"></span></a>
    </nav>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    const padrao = [-5.0892, -42.8019];            // Teresina (usado se o GPS for negado)
    const mapa = L.map('mapa-real', { zoomControl: false }).setView(padrao, 15);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(mapa);
    const voce = L.marker(padrao, { icon: L.divIcon({ className: '', html: '<div class="pin-emoji">📍</div>', iconSize: [30, 30], iconAnchor: [15, 28] }) })
        .addTo(mapa).bindTooltip('Você', { permanent: true, direction: 'top', offset: [0, -26] });
    const circulo = L.circle(padrao, { radius: 30, color: '#e66927', fillOpacity: .15 }).addTo(mapa);
    const elEnd = document.getElementById('endereco');
    let ultimoEnd = 0;

    function endereco(p) {
        if (Date.now() - ultimoEnd < 20000) return; ultimoEnd = Date.now();
        fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&lat=' + p[0] + '&lon=' + p[1], { headers: { 'Accept-Language': 'pt-BR' } })
            .then(r => r.json()).then(d => {
                const a = d.address || {};
                const rua = a.road || a.pedestrian || d.name || 'Sua localização';
                const cid = a.city || a.town || a.suburb || '';
                elEnd.textContent = '📍 ' + rua + (cid ? ', ' + cid : '');
            }).catch(() => { elEnd.textContent = '📍 Sua localização'; });
    }
    function mover(p, acc) {
        voce.setLatLng(p); circulo.setLatLng(p); circulo.setRadius(Math.max(15, acc || 30));
        mapa.setView(p, mapa.getZoom() < 15 ? 16 : mapa.getZoom());
        endereco(p);
    }
    if (navigator.geolocation) {
        navigator.geolocation.watchPosition(
            pos => mover([pos.coords.latitude, pos.coords.longitude], pos.coords.accuracy),
            () => { elEnd.textContent = '📍 Ative a localização do navegador'; },
            { enableHighAccuracy: true, maximumAge: 5000, timeout: 15000 });
    } else { elEnd.textContent = '📍 Localização indisponível neste navegador'; }
})();
</script>
</body>
</html>
