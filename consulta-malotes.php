<?php
// malotes/consulta-malotes.php
// Lista os malotes registrados no Access, filtrando por período e, opcionalmente, por ótica.
// Padrão ao abrir: últimos 7 dias.

date_default_timezone_set('America/Sao_Paulo');
ini_set('display_errors', '0');

require_once __DIR__ . '/includes/conexao.php';

const LIMITE_REGISTROS = 100;

function e(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

function parametro(string $nome): string
{
    return (isset($_GET[$nome]) && is_string($_GET[$nome])) ? trim($_GET[$nome]) : '';
}

// Aceita somente datas reais no formato AAAA-MM-DD (o formato do campo type="date").
function lerData(string $valor): ?DateTimeImmutable
{
    if ($valor === '') {
        return null;
    }
    $data = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
    return ($data !== false && $data->format('Y-m-d') === $valor) ? $data : null;
}

function formatarDataHora($valor): string
{
    try {
        return (new DateTime((string) $valor))->format('d/m/Y H:i');
    } catch (Exception $e) {
        return (string) $valor;
    }
}

// Só monta o link se o nome estiver no padrão gerado pelo sistema (ID_AAAAMMDD[_n].ext).
function linkFoto(string $nome): ?string
{
    if (preg_match('/^[0-9]+_[0-9]{8}(_[0-9]+)?\.(jpg|png|webp)$/', $nome)) {
        return 'fotos/' . rawurlencode($nome);
    }
    return null;
}

// ---------------------------------------------------------------------
// Filtros
// ---------------------------------------------------------------------

$hoje = new DateTimeImmutable('today');

$textoInicial = parametro('de');
$textoFinal   = parametro('ate');
$busca        = parametro('otica');

$dataInicial = lerData($textoInicial);
$dataFinal   = lerData($textoFinal);
$erro        = '';

if ($textoInicial === '' && $textoFinal === '') {
    // Primeiro acesso ou campos vazios: últimos 7 dias.
    $dataInicial = $hoje->modify('-6 days');
    $dataFinal   = $hoje;
} elseif ($dataInicial === null || $dataFinal === null) {
    $erro = 'Informe a data inicial e a data final em um formato válido.';
} elseif ($dataInicial > $dataFinal) {
    $erro = 'A data inicial não pode ser maior que a data final.';
}

if ($erro === '' && strlen($busca) > 100) {
    $erro = 'O texto da busca da ótica está muito longo.';
}

// ---------------------------------------------------------------------
// Consulta no Access
// ---------------------------------------------------------------------

$registros      = [];
$limiteAtingido = false;

if ($erro === '') {
    try {
        $pdo = conectarAccess();

        // As datas passaram pela validação acima, por isso entram como literal #m/d/aaaa# do Access.
        $inicio = $dataInicial->format('m/d/Y') . ' 00:00:00';
        $fim    = $dataFinal->modify('+1 day')->format('m/d/Y') . ' 00:00:00';

        $sql = 'SELECT TOP ' . (LIMITE_REGISTROS + 1) . ' ID, IdOtica, NomeOtica, DataHoraRecebimento, FotoMalote
                FROM Malotes
                WHERE DataHoraRecebimento >= #' . $inicio . '#
                  AND DataHoraRecebimento < #' . $fim . '#';

        $stmt = null;
        $valorBusca = null;
        $tipoBusca = PDO::PARAM_STR;

        if ($busca !== '') {
            if (ctype_digit($busca) && strlen($busca) <= 9) {
                $sql .= ' AND IdOtica = ?';
                $valorBusca = (int) $busca;
                $tipoBusca = PDO::PARAM_INT;
            } else {
                $sql .= ' AND NomeOtica LIKE ?';
                $valorBusca = '%' . paraAnsi($busca) . '%';
            }
        }

        $sql .= ' ORDER BY DataHoraRecebimento DESC, ID DESC';

        $stmt = $pdo->prepare($sql);
        if ($valorBusca !== null) {
            $stmt->bindValue(1, $valorBusca, $tipoBusca);
        }
        $stmt->execute();

        $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($registros) > LIMITE_REGISTROS) {
            $limiteAtingido = true;
            $registros = array_slice($registros, 0, LIMITE_REGISTROS);
        }
    } catch (ErroConexao $ex) {
        $erro = $ex->getMessage();
    } catch (Throwable $ex) {
        error_log('[malotes] Falha na consulta de malotes: ' . $ex->getMessage());
        $erro = 'Não foi possível consultar os malotes.';
    }
}

// Valores mostrados nos campos do formulário.
$valorInicial = $dataInicial !== null ? $dataInicial->format('Y-m-d') : $textoInicial;
$valorFinal   = $dataFinal !== null ? $dataFinal->format('Y-m-d') : $textoFinal;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Malotes TESTE - Consultar Malotes</title>
    <link rel="stylesheet" href="css/style.css">

    <!-- Atalho / app na tela inicial -->
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/png" href="/imagens/LogoCeditopLuxotticaAzul.png">
    <link rel="apple-touch-icon" href="/imagens/LogoCeditopLuxotticaAzul.png">
    <meta name="theme-color" content="#0b3d91">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Malotes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
</head>
<body>

    <header class="cabecalho">
        <div class="cabecalho-conteudo">
            <a class="marca" href="index.html">Malotes TESTE</a>

            <nav class="menu" aria-label="Menu principal">
                <a href="index.html">Início</a>
                <a href="cadastro-malote.html">Registrar Malote</a>
                <a class="link-ativo" href="consulta-malotes.php">Consultar Malotes</a>
            </nav>
        </div>
    </header>

    <main class="principal">

        <section class="destaque">
            <h1>Consultar Malotes</h1>
            <p>Escolha o período e pesquise. Ao abrir a página, aparecem os últimos 7 dias.</p>
        </section>

        <section class="cartao cartao-filtros">

            <form class="filtros" method="get" action="consulta-malotes.php">

                <div class="campo">
                    <label for="de">Data inicial</label>
                    <input type="date" id="de" name="de" value="<?= e($valorInicial) ?>" max="<?= e($hoje->format('Y-m-d')) ?>" required>
                </div>

                <div class="campo">
                    <label for="ate">Data final</label>
                    <input type="date" id="ate" name="ate" value="<?= e($valorFinal) ?>" max="<?= e($hoje->format('Y-m-d')) ?>" required>
                </div>

                <div class="campo campo-busca">
                    <label for="otica">ID ou nome da ótica (opcional)</label>
                    <input type="text" id="otica" name="otica" value="<?= e($busca) ?>" maxlength="100" autocomplete="off" placeholder="Ex.: 123 ou parte do nome">
                </div>

                <div class="filtros-botoes">
                    <button type="submit" class="botao">Pesquisar</button>
                    <a class="botao botao-secundario" href="consulta-malotes.php">Últimos 7 dias</a>
                </div>

            </form>

        </section>

        <?php if ($erro !== ''): ?>

            <div class="mensagem mensagem-erro" role="alert"><?= e($erro) ?></div>

        <?php else: ?>

            <p class="resumo">
                <strong><?= count($registros) ?></strong>
                <?= count($registros) === 1 ? 'malote encontrado' : 'malotes encontrados' ?>
                de <strong><?= e($dataInicial->format('d/m/Y')) ?></strong>
                a <strong><?= e($dataFinal->format('d/m/Y')) ?></strong>.
            </p>

            <?php if ($limiteAtingido): ?>
                <div class="aviso">
                    Mostrando os <?= LIMITE_REGISTROS ?> registros mais recentes. Reduza o período ou filtre por ótica para ver os demais.
                </div>
            <?php endif; ?>

            <?php if (count($registros) === 0): ?>

                <div class="vazio">Nenhum malote encontrado para esse filtro.</div>

            <?php else: ?>

                <div class="tabela-rolagem">
                    <table class="tabela">
                        <thead>
                            <tr>
                                <th>Recebimento</th>
                                <th>ID</th>
                                <th>Ótica</th>
                                <th>Foto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($registros as $linha): ?>
                                <?php $foto = linkFoto((string) $linha['FotoMalote']); ?>
                                <tr>
                                    <td><?= e(formatarDataHora($linha['DataHoraRecebimento'])) ?></td>
                                    <td><?= e((string) $linha['IdOtica']) ?></td>
                                    <td><?= e(paraUtf8((string) $linha['NomeOtica'])) ?></td>
                                    <td>
                                        <?php if ($foto !== null): ?>
                                            <a class="link-foto" href="<?= e($foto) ?>" target="_blank" rel="noopener">Ver foto</a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>

        <?php endif; ?>

    </main>

     <footer class="rodape">
    <section class="rodape__info">
        <p><strong>Ceditop Laboratório Óptico</strong></p>
        <p>Desde: <time datetime="2026">2026</time> | Todos os direitos reservados.</p>
    </section>
        <p>Desenvolvido por Marcel Martiny — Setor de Informática Ceditop</p>
        <p>E-mail: <a href="mailto:informatica@labsturmer.com.br">informatica@labsturmer.com.br</a></p>
    </footer>


</body>
</html>