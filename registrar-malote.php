<?php
// malotes/registrar-malote.php
// Recebe o ID da ótica e a foto (POST), confere a ótica no Firebird,
// salva a foto em fotos/ como ID_AAAAMMDD.ext e grava o registro no Access.
// Cada tentativa (sucesso ou falha) é registrada em logs/malotes_AAAA-MM-DD.log.
// Responde sempre em JSON.

date_default_timezone_set('America/Sao_Paulo');
ini_set('display_errors', '0');

require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/log.php';

const PASTA_FOTOS = __DIR__ . '/fotos';
const TAMANHO_MAXIMO_BYTES = 25 * 1024 * 1024;

// Tipos reais aceitos (detectados pelo conteúdo do arquivo) e a extensão de cada um.
const TIPOS_ACEITOS = [
    IMAGETYPE_JPEG => 'jpg',
    IMAGETYPE_PNG  => 'png',
    IMAGETYPE_WEBP => 'webp',
];

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder(int $status, array $dados): void
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

// Registra a falha no log e responde ao navegador (mesmo JSON de antes).
// $dados: informações extras para o log (ex.: IdOtica). $detalhe: erro técnico, só vai ao log.
function responderFalha(int $status, string $mensagem, array $dados = [], string $detalhe = ''): void
{
    if ($detalhe !== '') {
        $dados['Detalhe'] = $detalhe;
    }

    registrarLog('FALHA', $mensagem, $dados);
    responder($status, ['ok' => false, 'mensagem' => $mensagem]);
}

function mensagemErroUpload(int $codigo): string
{
    switch ($codigo) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'A foto é maior do que o servidor permite.';
        case UPLOAD_ERR_PARTIAL:
            return 'O envio da foto foi interrompido. Tente novamente.';
        case UPLOAD_ERR_NO_FILE:
            return 'Selecione a foto do malote.';
        default:
            return 'Não foi possível receber a foto. Tente novamente.';
    }
}

// Reserva um nome livre de forma atômica (modo "x" não sobrescreve nada).
// Primeira foto do dia: ID_AAAAMMDD.ext. Demais: ID_AAAAMMDD_2.ext, _3.ext...
function reservarArquivo(string $pasta, int $id, string $data, string $extensao): array
{
    $base = $id . '_' . $data;
    $todasExtensoes = array_values(TIPOS_ACEITOS);

    for ($n = 1; $n <= 500; $n++) {
        $sufixo = $n === 1 ? '' : '_' . $n;

        // Considera o nome ocupado se existir com qualquer extensão aceita.
        $ocupado = false;
        foreach ($todasExtensoes as $ext) {
            if (file_exists($pasta . DIRECTORY_SEPARATOR . $base . $sufixo . '.' . $ext)) {
                $ocupado = true;
                break;
            }
        }
        if ($ocupado) {
            continue;
        }

        $nome = $base . $sufixo . '.' . $extensao;
        $caminho = $pasta . DIRECTORY_SEPARATOR . $nome;

        $arquivo = @fopen($caminho, 'xb');
        if ($arquivo !== false) {
            fclose($arquivo);
            return [$nome, $caminho];
        }

        // Se falhou e o arquivo não existe, o problema é permissão na pasta.
        if (!file_exists($caminho)) {
            throw new RuntimeException('Sem permissão para criar arquivos em ' . $pasta);
        }
    }

    throw new RuntimeException('Limite de fotos do dia atingido para a ótica ' . $id);
}

// 1) Método e tamanho total da requisição

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderFalha(405, 'Método não permitido.', ['Metodo' => $_SERVER['REQUEST_METHOD']]);
}

// Quando o corpo passa de post_max_size, o PHP descarta $_POST e $_FILES.
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    responderFalha(
        413,
        'A foto é maior do que o servidor permite.',
        ['TamanhoRequisicaoKB' => (int) round(((int) $_SERVER['CONTENT_LENGTH']) / 1024)]
    );
}

// 2) ID da ótica

$id = isset($_POST['id_otica']) ? trim((string) $_POST['id_otica']) : '';

if (!preg_match('/^[0-9]{1,9}$/', $id) || (int) $id < 1) {
    responderFalha(
        400,
        'Informe um ID de ótica válido (somente números).',
        ['IdInformado' => $id]
    );
}
$idOtica = (int) $id;

// 3) Foto enviada

if (!isset($_FILES['foto']) || !is_array($_FILES['foto']) || is_array($_FILES['foto']['error'])) {
    responderFalha(400, 'Selecione a foto do malote.', ['IdOtica' => $idOtica]);
}

$foto = $_FILES['foto'];

if ($foto['error'] !== UPLOAD_ERR_OK) {
    responderFalha(
        400,
        mensagemErroUpload((int) $foto['error']),
        ['IdOtica' => $idOtica, 'CodigoUpload' => (int) $foto['error']]
    );
}

if (!is_uploaded_file($foto['tmp_name'])) {
    responderFalha(400, 'Arquivo de foto inválido.', ['IdOtica' => $idOtica]);
}

$tamanho = (int) filesize($foto['tmp_name']);

if ($tamanho < 1) {
    responderFalha(400, 'A foto enviada está vazia.', ['IdOtica' => $idOtica]);
}

if ($tamanho > TAMANHO_MAXIMO_BYTES) {
    responderFalha(
        413,
        'A foto passa de 25 MB. Tire outra foto ou escolha uma menor.',
        ['IdOtica' => $idOtica, 'TamanhoKB' => (int) round($tamanho / 1024)]
    );
}

// Tipo real, detectado pelo conteúdo do arquivo (ignora nome e tipo informados pelo navegador).
$infoImagem = @getimagesize($foto['tmp_name']);

if ($infoImagem === false || !isset(TIPOS_ACEITOS[$infoImagem[2]])) {
    responderFalha(
        415,
        'Formato não aceito. Use uma foto JPG, PNG ou WebP.',
        ['IdOtica' => $idOtica, 'TamanhoKB' => (int) round($tamanho / 1024)]
    );
}

$extensao = TIPOS_ACEITOS[$infoImagem[2]];

// 4) Pasta de fotos

if (!is_dir(PASTA_FOTOS) || !is_writable(PASTA_FOTOS)) {
    error_log('[malotes] Pasta de fotos inexistente ou sem permissão de escrita: ' . PASTA_FOTOS);
    responderFalha(
        500,
        'O servidor não conseguiu salvar a foto.',
        ['IdOtica' => $idOtica],
        'Pasta de fotos inexistente ou sem permissão de escrita'
    );
}

// 5) Confere a ótica no Firebird (segunda checagem, não confia no nome da tela)

try {
    $nomeOtica = buscarNomeOtica($idOtica);
} catch (ErroConexao $e) {
    responderFalha(503, $e->getMessage(), ['IdOtica' => $idOtica]);
} catch (Throwable $e) {
    error_log('[malotes] Erro inesperado ao buscar a ótica: ' . $e->getMessage());
    responderFalha(
        500,
        'Erro inesperado ao conferir a ótica.',
        ['IdOtica' => $idOtica],
        $e->getMessage()
    );
}

if ($nomeOtica === null) {
    responderFalha(
        404,
        'Ótica não encontrada. O malote não foi registrado.',
        ['IdOtica' => $idOtica]
    );
}

// 6) Salva a foto e grava no Access

$agora = new DateTime('now');
$caminhoFoto = null;

try {
    list($nomeArquivo, $caminhoFoto) = reservarArquivo(
        PASTA_FOTOS,
        $idOtica,
        $agora->format('Ymd'),
        $extensao
    );

    if (!move_uploaded_file($foto['tmp_name'], $caminhoFoto)) {
        throw new RuntimeException('Falha ao mover a foto para ' . $caminhoFoto);
    }

    $pdo = conectarAccess();

    // A data é gerada pelo servidor (não vem do usuário), então vai como literal do Access (#mm/dd/aaaa hh:nn:ss#).
    $dataAccess = $agora->format('m/d/Y H:i:s');

    // Access: texto limitado a 255 caracteres; o nome vai em Windows-1252.
    $nomeParaAccess = substr(paraAnsi($nomeOtica), 0, 255);

    $sql = "INSERT INTO Malotes (IdOtica, NomeOtica, DataHoraRecebimento, FotoMalote)
            VALUES (?, ?, #" . $dataAccess . "#, ?)";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, $idOtica, PDO::PARAM_INT);
    $stmt->bindValue(2, $nomeParaAccess, PDO::PARAM_STR);
    $stmt->bindValue(3, $nomeArquivo, PDO::PARAM_STR);
    $stmt->execute();
} catch (ErroConexao $e) {
    if ($caminhoFoto !== null && is_file($caminhoFoto)) {
        @unlink($caminhoFoto);
    }
    responderFalha(
        503,
        $e->getMessage() . ' O malote não foi registrado.',
        ['IdOtica' => $idOtica, 'Otica' => $nomeOtica]
    );
} catch (Throwable $e) {
    if ($caminhoFoto !== null && is_file($caminhoFoto)) {
        @unlink($caminhoFoto);
    }
    error_log('[malotes] Falha ao registrar o malote da ótica ' . $idOtica . ': ' . $e->getMessage());
    responderFalha(
        500,
        'Não foi possível registrar o malote. Tente novamente.',
        ['IdOtica' => $idOtica, 'Otica' => $nomeOtica],
        $e->getMessage()
    );
}

registrarLog('SUCESSO', 'Malote registrado com sucesso.', [
    'IdOtica'   => $idOtica,
    'Otica'     => $nomeOtica,
    'Foto'      => $nomeArquivo,
    'TamanhoKB' => (int) round($tamanho / 1024),
]);

responder(201, [
    'ok'       => true,
    'mensagem' => 'Malote registrado: ' . $nomeOtica . ' (' . $agora->format('d/m/Y H:i') . ').',
    'foto'     => $nomeArquivo,
]);