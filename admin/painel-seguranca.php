<?php
session_start();

if (!isset($_SESSION['admin_autenticado']) || $_SESSION['admin_autenticado'] !== true) {
    header('Location: index.php');
    exit;
}

require_once "../connect.php";

$tab = $_GET['tab'] ?? 'dashboard';
$tab = in_array($tab, ['dashboard', 'hashes', 'historico']) ? $tab : 'dashboard';

$mensagem = '';
$erro = '';
$editarHash = null;

$pesquisa_hash = trim($_GET['pesquisa_hash'] ?? '');
$filtro_periodo = trim($_GET['filtro_periodo'] ?? '');

if (!in_array($filtro_periodo, ['', 'dia', 'semana', 'mes'], true)) {
    $filtro_periodo = '';
}

if (isset($_GET['editar_hash'])) {
    $idEditar = (int)($_GET['editar_hash'] ?? 0);

    if ($idEditar > 0) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM ameacas_hash WHERE id = :id");
            $stmt->execute([':id' => $idEditar]);
            $editarHash = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($editarHash) {
                $tab = 'hashes';
            }
        } catch (Exception $e) {
            $erro = 'Erro ao carregar hash para edição: ' . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'criar_hash') {
        $nome = trim($_POST['nome_ameaca'] ?? '');
        $tipo = trim($_POST['tipo'] ?? '');
        $nivel = trim($_POST['nivel_risco'] ?? 'medio');
        $sha256 = trim($_POST['sha256'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $fonte = trim($_POST['fonte'] ?? '');

        if ($nome === '' || $sha256 === '') {
            $erro = 'Nome da ameaça e hash SHA-256 são obrigatórios.';
        } elseif (!preg_match('/^[a-fA-F0-9]{64}$/', $sha256)) {
            $erro = 'O hash SHA-256 deve ter exatamente 64 caracteres hexadecimais.';
        } else {
            if ($tipo === '') {
                $tipo = 'desconhecido';
            }

            try {
                $sql = "INSERT INTO ameacas_hash (sha256, nome_ameaca, tipo, nivel_risco, descricao, fonte)
                        VALUES (:sha256, :nome_ameaca, :tipo, :nivel_risco, :descricao, :fonte)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':sha256' => $sha256,
                    ':nome_ameaca' => $nome,
                    ':tipo' => $tipo,
                    ':nivel_risco' => $nivel,
                    ':descricao' => $descricao,
                    ':fonte' => ($fonte !== '' ? $fonte : null)
                ]);
                $mensagem = 'Hash inserido com sucesso.';
                $tab = 'hashes';
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $erro = 'Esse hash SHA-256 já existe na base de dados.';
                } else {
                    $erro = 'Erro ao inserir hash: ' . $e->getMessage();
                }
            }
        }
    }

    if ($acao === 'atualizar_hash') {
        $id = (int)($_POST['id'] ?? 0);
        $nome = trim($_POST['nome_ameaca'] ?? '');
        $tipo = trim($_POST['tipo'] ?? '');
        $nivel = trim($_POST['nivel_risco'] ?? 'medio');
        $sha256 = trim($_POST['sha256'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $fonte = trim($_POST['fonte'] ?? '');

        if ($id <= 0 || $nome === '' || $sha256 === '') {
            $erro = 'ID, nome da ameaça e hash SHA-256 são obrigatórios.';
        } elseif (!preg_match('/^[a-fA-F0-9]{64}$/', $sha256)) {
            $erro = 'O hash SHA-256 deve ter exatamente 64 caracteres hexadecimais.';
        } else {
            if ($tipo === '') {
                $tipo = 'desconhecido';
            }

            try {
                $sql = "UPDATE ameacas_hash
                        SET sha256 = :sha256,
                            nome_ameaca = :nome_ameaca,
                            tipo = :tipo,
                            nivel_risco = :nivel_risco,
                            descricao = :descricao,
                            fonte = :fonte
                        WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':sha256' => $sha256,
                    ':nome_ameaca' => $nome,
                    ':tipo' => $tipo,
                    ':nivel_risco' => $nivel,
                    ':descricao' => $descricao,
                    ':fonte' => ($fonte !== '' ? $fonte : null),
                    ':id' => $id
                ]);
                $mensagem = 'Hash atualizado com sucesso.';
                $tab = 'hashes';
                $editarHash = null;
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $erro = 'Já existe outro registo com esse hash SHA-256.';
                } else {
                    $erro = 'Erro ao atualizar hash: ' . $e->getMessage();
                }
            }
        }
    }

    if ($acao === 'apagar_hash') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM ameacas_hash WHERE id = :id");
                $stmt->execute([':id' => $id]);
                $mensagem = 'Hash removido com sucesso.';
                $tab = 'hashes';
            } catch (Exception $e) {
                $erro = 'Erro ao remover hash: ' . $e->getMessage();
            }
        }
    }

    if ($acao === 'apagar_hashes_selecionados' && !empty($_POST['hash_ids'])) {
        $ids = array_map('intval', $_POST['hash_ids']);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        try {
            $stmt = $pdo->prepare("DELETE FROM ameacas_hash WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $mensagem = 'Hashes selecionados eliminados com sucesso.';
            $tab = 'hashes';
        } catch (Exception $e) {
            $erro = 'Erro ao eliminar hashes selecionados: ' . $e->getMessage();
        }
    }

    if ($acao === 'apagar_hist') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM historico_seguranca WHERE id = :id");
                $stmt->execute([':id' => $id]);
                $mensagem = 'Registo do histórico removido com sucesso.';
                $tab = 'historico';
            } catch (Exception $e) {
                $erro = 'Erro ao remover registo do histórico: ' . $e->getMessage();
            }
        }
    }

    if ($acao === 'apagar_historico_selecionado' && !empty($_POST['historico_ids'])) {
        $ids = array_map('intval', $_POST['historico_ids']);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        try {
            $stmt = $pdo->prepare("DELETE FROM historico_seguranca WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $mensagem = 'Registos selecionados do histórico eliminados com sucesso.';
            $tab = 'historico';
        } catch (Exception $e) {
            $erro = 'Erro ao eliminar histórico selecionado: ' . $e->getMessage();
        }
    }

    if ($acao === 'limpar_historico') {
        try {
            $pdo->exec("DELETE FROM historico_seguranca");
            $mensagem = 'Histórico limpo com sucesso.';
            $tab = 'historico';
        } catch (Exception $e) {
            $erro = 'Erro ao limpar histórico: ' . $e->getMessage();
        }
    }
}

$totalHashes = 0;
$totalAnalises = 0;
$totalAmeacas = 0;
$historicoRecentes = [];
$hashesRecentes = [];
$listaHashes = [];
$listaHistorico = [];

try {
    $totalHashes = $pdo->query("SELECT COUNT(*) FROM ameacas_hash")->fetchColumn();
    $totalAnalises = $pdo->query("SELECT COUNT(*) FROM historico_seguranca")->fetchColumn();
    $totalAmeacas = $pdo->query("SELECT COALESCE(SUM(ficheiros_suspeitos), 0) FROM historico_seguranca")->fetchColumn();

    $historicoRecentes = $pdo->query("SELECT * FROM historico_seguranca ORDER BY data_analise DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    $hashesRecentes = $pdo->query("SELECT * FROM ameacas_hash ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

    if ($tab === 'hashes') {
        $sqlHashes = "SELECT * FROM ameacas_hash";
        $conds = [];
        $params = [];

        if ($pesquisa_hash !== '') {
            $conds[] = "(nome_ameaca LIKE ? OR tipo LIKE ?)";
            $termo = '%' . $pesquisa_hash . '%';
            $params[] = $termo;
            $params[] = $termo;
        }

        if ($conds) {
            $sqlHashes .= " WHERE " . implode(" AND ", $conds);
        }

        $sqlHashes .= " ORDER BY id DESC";
        $stmt = $pdo->prepare($sqlHashes);
        $stmt->execute($params);
        $listaHashes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($tab === 'historico') {
        $sqlHistorico = "
            SELECT 
                hs.*,
                GROUP_CONCAT(DISTINCT ah.nome_ameaca ORDER BY ah.nome_ameaca SEPARATOR ' | ') AS ameacas_nomes
            FROM historico_seguranca hs
            LEFT JOIN historico_seguranca_ameaca hsa ON hsa.historico_id = hs.id
            LEFT JOIN ameacas_hash ah ON ah.id = hsa.ameaca_id
        ";

        $conds = [];
        $params = [];

        if ($filtro_periodo === 'dia') {
            $conds[] = "DATE(hs.data_analise) = CURDATE()";
        } elseif ($filtro_periodo === 'semana') {
            $conds[] = "hs.data_analise >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)";
            $conds[] = "hs.data_analise < DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 7 DAY)";
        } elseif ($filtro_periodo === 'mes') {
            $conds[] = "YEAR(hs.data_analise) = YEAR(CURDATE())";
            $conds[] = "MONTH(hs.data_analise) = MONTH(CURDATE())";
        }

        if ($conds) {
            $sqlHistorico .= " WHERE " . implode(" AND ", $conds);
        }

        $sqlHistorico .= " GROUP BY hs.id ORDER BY hs.data_analise DESC";
        $stmt = $pdo->prepare($sqlHistorico);
        $stmt->execute($params);
        $listaHistorico = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $erro = 'Erro ao carregar dados do painel: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de Administração Segurança</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/estilo.css">
    <meta name="theme-color" content="#4b5563">
    <style>
        body {
            background: #eef1f4;
            color: #1f2937;
            font-family: Arial, sans-serif;
        }

        .admin-header {
            background: linear-gradient(90deg, #2b3035, #495057);
            color: white;
            padding: 60px 0 35px;
        }

        .admin-card,
        .form-section {
            border: none;
            border-radius: 18px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            background: #fff;
        }

        .form-section {
            padding: 25px;
        }

        .summary-number {
            font-size: 2rem;
            font-weight: 700;
            color: #343a40;
        }

        .table thead th {
            background-color: #dee2e6;
        }

        .tab-content-box {
            background: #ffffff;
            padding: 25px;
            border-radius: 0 0 18px 18px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }

        .nav-tabs .nav-link {
            color: #343a40 !important;
            font-weight: 600;
        }

        .nav-tabs .nav-link.active {
            background-color: #ffffff;
            border-color: #dee2e6 #dee2e6 #ffffff;
        }

        .mini-note {
            font-size: 0.92rem;
            color: #6c757d;
        }

        .risk-badge {
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 999px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .risk-baixo {
            background: #d1fae5;
            color: #065f46;
        }

        .risk-medio {
            background: #fef3c7;
            color: #92400e;
        }

        .risk-alto {
            background: #fee2e2;
            color: #991b1b;
        }

        .risk-critico {
            background: #f3e8ff;
            color: #6b21a8;
        }

        .hash-curto {
            display: inline-block;
            max-width: 100%;
            font-family: Consolas, monospace;
            cursor: help;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .ameaca-nome-hint,
        .suspeitos-hint {
            cursor: help;
            text-decoration: underline dotted;
            text-underline-offset: 3px;
        }

        .action-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
            align-items: center;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="../index.html">Página Inicial</a>
            <div class="ms-auto d-flex gap-2">
                <a href="../faq-inteligente.php" class="btn btn-outline-light btn-sm">Ver FAQ</a>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Terminar sessão</a>
            </div>
        </div>
    </nav>

    <header class="admin-header">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center">
            <div>
                <h1 class="display-6 fw-bold">Painel de Administração Segurança</h1>
                <p class="mb-0">Dashboard, base de hashes e histórico de análises.</p>
            </div>
            <div class="mt-3 mt-md-0">
                <a href="painel-faq.php" class="btn btn-warning">Gerir FAQ</a>
            </div>
        </div>
    </header>

    <main class="container py-5">
        <?php if ($mensagem !== ''): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($mensagem); ?></div>
        <?php endif; ?>

        <?php if ($erro !== ''): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card admin-card h-100">
                    <div class="card-body">
                        <h2 class="h5">Hashes registados</h2>
                        <div class="summary-number"><?php echo (int)$totalHashes; ?></div>
                        <p class="mb-0 text-muted">Assinaturas SHA-256 guardadas na base de dados.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card admin-card h-100">
                    <div class="card-body">
                        <h2 class="h5">Análises guardadas</h2>
                        <div class="summary-number"><?php echo (int)$totalAnalises; ?></div>
                        <p class="mb-0 text-muted">Análises de segurança registadas no sistema.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card admin-card h-100">
                    <div class="card-body">
                        <h2 class="h5">Ameaças detetadas</h2>
                        <div class="summary-number text-danger"><?php echo (int)$totalAmeacas; ?></div>
                        <p class="mb-0 text-muted">Total acumulado de ficheiros suspeitos encontrados.</p>
                    </div>
                </div>
            </div>
        </div>

        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link <?php echo $tab === 'dashboard' ? 'active' : ''; ?>" href="painel-seguranca.php?tab=dashboard">Dashboard de análise</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $tab === 'hashes' ? 'active' : ''; ?>" href="painel-seguranca.php?tab=hashes">Base de dados (hashes)</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $tab === 'historico' ? 'active' : ''; ?>" href="painel-seguranca.php?tab=historico">Histórico de análises</a>
            </li>
        </ul>

        <div class="tab-content-box mb-4">
            <?php if ($tab === 'dashboard'): ?>
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="form-section h-100">
                            <h2 class="h4 mb-3">Últimas análises</h2>
                            <?php if (!empty($historicoRecentes)): ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($historicoRecentes as $linha): ?>
                                        <li class="list-group-item px-0">
                                            <strong><?php echo htmlspecialchars($linha['caminho_pasta']); ?></strong><br>
                                            <small>
                                                <?php echo (int)$linha['total_ficheiros']; ?> ficheiros,
                                                <?php echo (int)$linha['ficheiros_suspeitos']; ?> suspeitos,
                                                <?php echo htmlspecialchars($linha['data_analise']); ?>
                                            </small>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="mb-0">Ainda não existe histórico registado.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="form-section h-100">
                            <h2 class="h4 mb-3">Últimos hashes adicionados</h2>
                            <?php if (!empty($hashesRecentes)): ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($hashesRecentes as $linha): ?>
                                        <li class="list-group-item px-0">
                                            <strong><?php echo htmlspecialchars($linha['nome_ameaca']); ?></strong>
                                            <small class="d-block text-muted">
                                                Tipo: <?php echo htmlspecialchars($linha['tipo']); ?> ·
                                                Nível: <?php echo htmlspecialchars($linha['nivel_risco']); ?>
                                            </small>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="mb-0">Ainda não existem hashes registados.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="form-section mt-4">
                    <h2 class="h4 mb-3">Nova análise</h2>
                    <p class="mini-note">
                        Para executar uma nova verificação de segurança.
                    </p>
                    <a href="../index.html#teste-seguranca" class="btn btn-primary">Ir para teste de segurança</a>
                </div>

            <?php elseif ($tab === 'hashes'): ?>
                <div class="row g-4">
                    <div class="col-12">
                        <div class="form-section">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                                <div>
                                    <h2 class="h4 mb-1">Hashes registados</h2>
                                    <p class="mini-note mb-0">Pesquisa por ameaça ou tipo.</p>
                                </div>
                                <form method="get" action="painel-seguranca.php" class="d-flex gap-2 align-items-center">
                                    <input type="hidden" name="tab" value="hashes">
                                    <input type="text" name="pesquisa_hash" class="form-control" placeholder="Pesquisar ameaça ou tipo" value="<?php echo htmlspecialchars($pesquisa_hash); ?>">
                                    <button type="submit" class="btn btn-outline-secondary">Pesquisar</button>
                                    <?php if ($pesquisa_hash !== ''): ?>
                                        <a href="painel-seguranca.php?tab=hashes" class="btn btn-outline-dark">Limpar</a>
                                    <?php endif; ?>
                                </form>
                            </div>

                            <?php if (!empty($listaHashes)): ?>
                                <form method="post" action="painel-seguranca.php?tab=hashes">
                                    <input type="hidden" name="acao" value="apagar_hashes_selecionados">

                                    <div class="action-bar">
                                        <button type="submit" class="btn btn-danger" onclick="return confirm('Tem a certeza que deseja eliminar os hashes selecionados?');">
                                            Eliminar selecionados
                                        </button>
                                    </div>

                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover align-middle w-100">
                                            <thead>
                                                <tr>
                                                    <th><input type="checkbox" onclick="toggleCheckboxes(this, 'hash_ids[]')"></th>
                                                    <th>ID</th>
                                                    <th>Ameaça</th>
                                                    <th>Tipo</th>
                                                    <th>Risco</th>
                                                    <th>SHA-256</th>
                                                    <th>Fonte</th>
                                                    <th>Data</th>
                                                    <th>Ações</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($listaHashes as $linha): ?>
                                                    <tr>
                                                        <td><input type="checkbox" name="hash_ids[]" value="<?php echo (int)$linha['id']; ?>"></td>
                                                        <td><?php echo (int)$linha['id']; ?></td>
                                                        <td>
                                                            <span
                                                                class="ameaca-nome-hint"
                                                                title="<?php echo htmlspecialchars($linha['descricao'] ?: 'Sem descrição'); ?>"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-placement="top">
                                                                <?php echo htmlspecialchars($linha['nome_ameaca']); ?>
                                                            </span>
                                                        </td>
                                                        <td><?php echo htmlspecialchars($linha['tipo']); ?></td>
                                                        <td>
                                                            <span class="risk-badge risk-<?php echo htmlspecialchars($linha['nivel_risco']); ?>">
                                                                <?php echo htmlspecialchars($linha['nivel_risco']); ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <span
                                                                class="hash-curto"
                                                                title="<?php echo htmlspecialchars($linha['sha256']); ?>"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-placement="top">
                                                                <?php echo htmlspecialchars(substr($linha['sha256'], 0, 12) . '...'); ?>
                                                            </span>
                                                        </td>
                                                        <td><?php echo htmlspecialchars($linha['fonte'] ?? ''); ?></td>
                                                        <td><?php echo htmlspecialchars($linha['data_adicao'] ?? ''); ?></td>
                                                        <td>
                                                            <div class="d-flex flex-wrap gap-2">
                                                                <a href="painel-seguranca.php?tab=hashes&editar_hash=<?php echo (int)$linha['id']; ?>"
                                                                    class="btn btn-sm btn-outline-primary">
                                                                    Editar
                                                                </a>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </form>
                            <?php else: ?>
                                <p class="mb-0">Não existem hashes registados na base de dados.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="form-section">
                            <h2 class="h4 mb-3"><?php echo $editarHash ? 'Editar hash' : 'Inserir novo hash'; ?></h2>

                            <form method="post" action="painel-seguranca.php?tab=hashes">
                                <input type="hidden" name="acao" value="<?php echo $editarHash ? 'atualizar_hash' : 'criar_hash'; ?>">

                                <?php if ($editarHash): ?>
                                    <input type="hidden" name="id" value="<?php echo (int)$editarHash['id']; ?>">
                                <?php endif; ?>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Nome da ameaça *</label>
                                        <input type="text" name="nome_ameaca" class="form-control"
                                            value="<?php echo htmlspecialchars($editarHash['nome_ameaca'] ?? ''); ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Tipo</label>
                                        <input type="text" name="tipo" class="form-control"
                                            value="<?php echo htmlspecialchars($editarHash['tipo'] ?? ''); ?>"
                                            placeholder="Ex.: trojan, ransomware, worm">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label">Nível de risco</label>
                                        <select name="nivel_risco" class="form-select">
                                            <?php
                                            $nivelAtual = $editarHash['nivel_risco'] ?? 'medio';
                                            $niveis = [
                                                'baixo' => 'Baixo',
                                                'medio' => 'Médio',
                                                'alto' => 'Alto',
                                                'critico' => 'Crítico'
                                            ];
                                            foreach ($niveis as $valor => $label):
                                            ?>
                                                <option value="<?php echo $valor; ?>" <?php echo $nivelAtual === $valor ? 'selected' : ''; ?>>
                                                    <?php echo $label; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-8">
                                        <label class="form-label">Hash SHA-256 *</label>
                                        <textarea name="sha256" class="form-control" rows="2" required><?php echo htmlspecialchars($editarHash['sha256'] ?? ''); ?></textarea>
                                    </div>

                                    <div class="col-md-8">
                                        <label class="form-label">Descrição</label>
                                        <textarea name="descricao" class="form-control" rows="3"><?php echo htmlspecialchars($editarHash['descricao'] ?? ''); ?></textarea>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label">Fonte</label>
                                        <input type="text" name="fonte" class="form-control"
                                            value="<?php echo htmlspecialchars($editarHash['fonte'] ?? ''); ?>"
                                            placeholder="Ex.: VirusTotal, manual, base interna">
                                    </div>
                                </div>

                                <div class="d-flex gap-2 mt-3">
                                    <button type="submit" class="btn btn-primary">
                                        <?php echo $editarHash ? 'Atualizar hash' : 'Guardar hash'; ?>
                                    </button>

                                    <?php if ($editarHash): ?>
                                        <a href="painel-seguranca.php?tab=hashes" class="btn btn-outline-secondary">Cancelar</a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

            <?php elseif ($tab === 'historico'): ?>
                <div class="form-section">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                        <div>
                            <h2 class="h4 mb-1">Histórico de análises</h2>
                            <p class="mini-note mb-0">Filtro por período e tooltip no número de suspeitos com as ameaças encontradas.</p>
                        </div>

                        <form method="post" action="painel-seguranca.php?tab=historico" onsubmit="return confirm('Limpar todo o histórico?');">
                            <input type="hidden" name="acao" value="limpar_historico">
                            <button class="btn btn-outline-danger btn-sm">Limpar histórico</button>
                        </form>
                    </div>

                    <div class="d-flex justify-content-end mb-3">
                        <form method="get" action="painel-seguranca.php" class="d-flex gap-2 align-items-center">
                            <input type="hidden" name="tab" value="historico">
                            <select name="filtro_periodo" class="form-select">
                                <option value="">Todos</option>
                                <option value="dia" <?php echo $filtro_periodo === 'dia' ? 'selected' : ''; ?>>Hoje</option>
                                <option value="semana" <?php echo $filtro_periodo === 'semana' ? 'selected' : ''; ?>>Esta semana</option>
                                <option value="mes" <?php echo $filtro_periodo === 'mes' ? 'selected' : ''; ?>>Este mês</option>
                            </select>
                            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
                            <?php if ($filtro_periodo !== ''): ?>
                                <a href="painel-seguranca.php?tab=historico" class="btn btn-outline-dark">Limpar</a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <?php if (!empty($listaHistorico)): ?>
                        <form method="post" action="painel-seguranca.php?tab=historico">
                            <input type="hidden" name="acao" value="apagar_historico_selecionado">

                            <div class="action-bar">
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Tem a certeza que deseja eliminar os registos selecionados do histórico?');">
                                    Eliminar selecionados
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th><input type="checkbox" onclick="toggleCheckboxes(this, 'historico_ids[]')"></th>
                                            <th>ID</th>
                                            <th>Data</th>
                                            <th>Pasta</th>
                                            <th>Total</th>
                                            <th>Suspeitos</th>
                                            <th>Resumo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($listaHistorico as $linha): ?>
                                            <?php
                                            $tooltipAmeacas = $linha['ameacas_nomes'] ?: 'Sem ameaças associadas';
                                            ?>
                                            <tr>
                                                <td><input type="checkbox" name="historico_ids[]" value="<?php echo (int)$linha['id']; ?>"></td>
                                                <td><?php echo (int)$linha['id']; ?></td>
                                                <td><?php echo htmlspecialchars($linha['data_analise']); ?></td>
                                                <td><?php echo htmlspecialchars($linha['caminho_pasta']); ?></td>
                                                <td><?php echo (int)$linha['total_ficheiros']; ?></td>
                                                <td>
                                                    <span
                                                        class="suspeitos-hint"
                                                        title="<?php echo htmlspecialchars($tooltipAmeacas); ?>"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-placement="top">
                                                        <?php echo (int)$linha['ficheiros_suspeitos']; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($linha['resumo']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </form>
                    <?php else: ?>
                        <p class="mb-0">Ainda não existe histórico de análises gravado.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleCheckboxes(source, name) {
            const checkboxes = document.querySelectorAll('input[name="' + name + '"]');
            checkboxes.forEach(cb => cb.checked = source.checked);
        }

        document.addEventListener('DOMContentLoaded', function() {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.forEach(function(tooltipTriggerEl) {
                new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
</body>

</html>