<?php
// Encerra só a sessão do perfil de onde o usuário clicou em "Sair" (usa a página anterior).
$ref = basename(parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH) ?? '');
$prestador = ['painel_chamados.php', 'chat.php', 'ganhos.php', 'perfil_prestador.php', 'servico_andamento.php'];
if (in_array($ref, $prestador, true)) {
    $nome = 'mecgo_prestador';
} elseif (strpos($ref, 'admin_') === 0 || $ref === 'aprovar_prestadores.php') {
    $nome = 'mecgo_admin';
} else {
    $nome = 'mecgo_cliente';
}
session_name($nome);
session_start();
$_SESSION = [];
$p = session_get_cookie_params();
setcookie($nome, '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
session_destroy();
header('Location: index.php');
exit;
