<?php
// C:\inetpub\wwwroot\malotes\buscar-otica.php
// Endpoint GET: recebe ?id=123 e devolve JSON com o nome da ótica.

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responderJson(array $dados, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderJson(['ok' => false, 'mensagem' => 'Método não permitido.'], 405);
}

$id = trim((string) ($_GET['id'] ?? ''));

if (!preg_match('/^[0-9]{1,9}$/', $id)) {
    responderJson(['ok' => false, 'mensagem' => 'Informe um ID numérico válido.']);
}

try {
    require_once __DIR__ . '/includes/conexao.php';
    $nome = buscarNomeOtica((int) $id);
} catch (Throwable $erro) {
    error_log('buscar-otica: ' . $erro->getMessage());
    responderJson(['ok' => false, 'mensagem' => 'Não foi possível consultar o banco agora.'], 503);
}

if ($nome === null || $nome === '') {
    responderJson(['ok' => false, 'mensagem' => 'Ótica não encontrada.']);
}

responderJson(['ok' => true, 'id' => (int) $id, 'nome' => $nome]);