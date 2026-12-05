<?php
// Um cookie de sessão por perfil: permite testar CLIENTE e PRESTADOR em abas
// do mesmo navegador sem um derrubar o login do outro.
function nomeSessaoPorPagina(): string
{
    $arq = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $prestador = ['painel_chamados.php', 'chat.php', 'ganhos.php', 'perfil_prestador.php', 'servico_andamento.php'];
    if (in_array($arq, $prestador, true)) {
        return 'mecgo_prestador';
    }
    if (strpos($arq, 'admin_') === 0 || $arq === 'aprovar_prestadores.php') {
        return 'mecgo_admin';
    }
    return 'mecgo_cliente';
}

if (session_status() === PHP_SESSION_NONE) {
    session_name(nomeSessaoPorPagina());
    session_start();
}

function exigirLogin(?string $perfilPermitido = null): void
{
    if (!isset($_SESSION['id_usuario'])) {
        header('Location: index.php');
        exit;
    }
    if ($perfilPermitido !== null && ($_SESSION['perfil'] ?? '') !== $perfilPermitido) {
        header('Location: index.php');
        exit;
    }
}
