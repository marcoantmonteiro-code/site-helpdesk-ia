<?php
session_start();

if (!isset($_SESSION['admin_autenticado']) || $_SESSION['admin_autenticado'] !== true) {
    header('Location: index.php');
    exit;
}

require '../connect.php';

$mensagem = '';
$tipo_mensagem = 'success';
$faq_editar = null;
$palavra_editar = null;
$filtro_faq_id = isset($_GET['filtro_faq_id']) ? (int)$_GET['filtro_faq_id'] : 0;
$pesquisa_faq = trim($_GET['pesquisa_faq'] ?? '');
$pesquisa_historico = trim($_GET['pesquisa_historico'] ?? '');
$tab_ativa = $_POST['tab_ativa'] ?? ($_GET['tab'] ?? 'faq-pane');
$tabs_validas = ['faq-pane', 'palavras-pane', 'historico-pane'];
if (!in_array($tab_ativa, $tabs_validas, true)) {
    $tab_ativa = 'faq-pane';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['adicionar_faq'])) {
        $pergunta = trim($_POST['pergunta'] ?? '');
        $resposta = trim($_POST['resposta'] ?? '');
        $categoria = trim($_POST['categoria'] ?? '');
        $ativo = isset($_POST['ativo']) ? 1 : 0;
        $tab_ativa = 'faq-pane';

        if ($pergunta !== '' && $resposta !== '') {
            $stmt = $pdo->prepare("INSERT INTO faq (pergunta, resposta, categoria, ativo) VALUES (?, ?, ?, ?)");
            $stmt->execute([$pergunta, $resposta, $categoria, $ativo]);
            $mensagem = 'FAQ adicionada com sucesso.';
        } else {
            $mensagem = 'Preencha a pergunta e a resposta da FAQ.';
            $tipo_mensagem = 'danger';
        }
    }

    if (isset($_POST['guardar_edicao_faq'])) {
        $id = (int)($_POST['id_faq'] ?? 0);
        $pergunta = trim($_POST['pergunta'] ?? '');
        $resposta = trim($_POST['resposta'] ?? '');
        $categoria = trim($_POST['categoria'] ?? '');
        $ativo = isset($_POST['ativo']) ? 1 : 0;
        $tab_ativa = 'faq-pane';

        if ($id > 0 && $pergunta !== '' && $resposta !== '') {
            $stmt = $pdo->prepare("UPDATE faq SET pergunta = ?, resposta = ?, categoria = ?, ativo = ? WHERE id = ?");
            $stmt->execute([$pergunta, $resposta, $categoria, $ativo, $id]);
            $mensagem = 'FAQ alterada com sucesso.';
        } else {
            $mensagem = 'Preencha corretamente os dados da FAQ para editar.';
            $tipo_mensagem = 'danger';
        }
    }

    if (isset($_POST['adicionar_palavra'])) {
        $faq_id = (int) ($_POST['faq_id'] ?? 0);
        $palavra = trim($_POST['palavra'] ?? '');
        $tab_ativa = 'palavras-pane';

        if ($faq_id > 0 && $palavra !== '') {
            $stmt = $pdo->prepare("INSERT INTO palavra_chave (faq_id, palavra) VALUES (?, ?)");
            $stmt->execute([$faq_id, $palavra]);
            $mensagem = 'Palavra-chave adicionada com sucesso.';
        } else {
            $mensagem = 'Escolha uma FAQ e escreva uma palavra-chave.';
            $tipo_mensagem = 'danger';
        }
    }

    if (isset($_POST['guardar_edicao_palavra'])) {
        $id = (int)($_POST['id_palavra'] ?? 0);
        $faq_id = (int)($_POST['faq_id'] ?? 0);
        $palavra = trim($_POST['palavra'] ?? '');
        $tab_ativa = 'palavras-pane';

        if ($id > 0 && $faq_id > 0 && $palavra !== '') {
            $stmt = $pdo->prepare("UPDATE palavra_chave SET faq_id = ?, palavra = ? WHERE id = ?");
            $stmt->execute([$faq_id, $palavra, $id]);
            $mensagem = 'Palavra-chave alterada com sucesso.';
        } else {
            $mensagem = 'Preencha corretamente os dados da palavra-chave.';
            $tipo_mensagem = 'danger';
        }
    }

    if (isset($_POST['alterar_estado'])) {
        $id = (int) ($_POST['id_faq'] ?? 0);
        $novo_estado = (int) ($_POST['novo_estado'] ?? 0);
        $tab_ativa = 'faq-pane';

        $stmt = $pdo->prepare("UPDATE faq SET ativo = ? WHERE id = ?");
        $stmt->execute([$novo_estado, $id]);
        $mensagem = 'Estado da FAQ atualizado com sucesso.';
    }

    if (isset($_POST['eliminar_faqs']) && !empty($_POST['faq_ids'])) {
        $ids = array_map('intval', $_POST['faq_ids']);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM faq WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $tab_ativa = 'faq-pane';
        $mensagem = 'FAQ(s) eliminada(s) com sucesso.';
    }

    if (isset($_POST['eliminar_palavras']) && !empty($_POST['palavra_ids'])) {
        $ids = array_map('intval', $_POST['palavra_ids']);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM palavra_chave WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $tab_ativa = 'palavras-pane';
        $mensagem = 'Palavra(s)-chave eliminada(s) com sucesso.';
    }

    if (isset($_POST['eliminar_historico_selecionado']) && !empty($_POST['historico_ids'])) {
        $ids = array_map('intval', $_POST['historico_ids']);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM historico_perguntas WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $tab_ativa = 'historico-pane';
        $mensagem = 'Registo(s) do histórico eliminado(s) com sucesso.';
    }

    if (isset($_POST['limpar_historico'])) {
        $pdo->exec("DELETE FROM historico_perguntas");
        $tab_ativa = 'historico-pane';
        $mensagem = 'Histórico limpo com sucesso.';
    }
}

if (isset($_GET['editar_faq'])) {
    $id_editar = (int)$_GET['editar_faq'];
    $stmt = $pdo->prepare("SELECT * FROM faq WHERE id = ?");
    $stmt->execute([$id_editar]);
    $faq_editar = $stmt->fetch();
    $tab_ativa = 'faq-pane';
}

if (isset($_GET['editar_palavra'])) {
    $id_palavra_editar = (int)$_GET['editar_palavra'];
    $stmt = $pdo->prepare("SELECT * FROM palavra_chave WHERE id = ?");
    $stmt->execute([$id_palavra_editar]);
    $palavra_editar = $stmt->fetch();
    $tab_ativa = 'palavras-pane';
}

$totalFaqs = $pdo->query("SELECT COUNT(*) FROM faq")->fetchColumn();
$totalPalavras = $pdo->query("SELECT COUNT(*) FROM palavra_chave")->fetchColumn();
$totalHistorico = $pdo->query("SELECT COUNT(*) FROM historico_perguntas")->fetchColumn();

$sqlFaqs = "SELECT * FROM faq";
$paramsFaqs = [];
if ($pesquisa_faq !== '') {
    $sqlFaqs .= " WHERE pergunta LIKE ? OR resposta LIKE ? OR categoria LIKE ?";
    $termoFaq = "%{$pesquisa_faq}%";
    $paramsFaqs = [$termoFaq, $termoFaq, $termoFaq];
}
$sqlFaqs .= " ORDER BY id DESC";
$stmtFaqs = $pdo->prepare($sqlFaqs);
$stmtFaqs->execute($paramsFaqs);
$faqs = $stmtFaqs->fetchAll();

if ($filtro_faq_id > 0) {
    $stmtPalavras = $pdo->prepare("SELECT palavra_chave.id, palavra_chave.palavra, faq.pergunta, faq.id AS faq_id FROM palavra_chave INNER JOIN faq ON palavra_chave.faq_id = faq.id WHERE faq.id = ? ORDER BY palavra_chave.id DESC");
    $stmtPalavras->execute([$filtro_faq_id]);
    $palavras = $stmtPalavras->fetchAll();
} else {
    $palavras = $pdo->query("SELECT palavra_chave.id, palavra_chave.palavra, faq.pergunta, faq.id AS faq_id FROM palavra_chave INNER JOIN faq ON palavra_chave.faq_id = faq.id ORDER BY palavra_chave.id DESC")->fetchAll();
}

$sqlHistorico = "SELECT historico_perguntas.*, faq.pergunta AS pergunta_faq FROM historico_perguntas LEFT JOIN faq ON historico_perguntas.faq_encontrada_id = faq.id";
$paramsHistorico = [];
if ($pesquisa_historico !== '') {
    $sqlHistorico .= " WHERE historico_perguntas.pergunta_utilizador LIKE ? OR faq.pergunta LIKE ? OR historico_perguntas.data_hora LIKE ?";
    $termoHistorico = "%{$pesquisa_historico}%";
    $paramsHistorico = [$termoHistorico, $termoHistorico, $termoHistorico];
}
$sqlHistorico .= " ORDER BY historico_perguntas.id DESC";
$stmtHistorico = $pdo->prepare($sqlHistorico);
$stmtHistorico->execute($paramsHistorico);
$historico = $stmtHistorico->fetchAll();

$faq_options = $pdo->query("SELECT id, pergunta FROM faq ORDER BY pergunta ASC")->fetchAll();
$categorias = $pdo->query("SELECT DISTINCT categoria FROM faq WHERE categoria IS NOT NULL AND categoria <> '' ORDER BY categoria ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de Administração</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/estilo.css">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#4b5563">
    <style>
        .admin-header {
            background: linear-gradient(90deg, #2b3035, #495057);
            color: white;
            padding: 60px 0 35px;
        }

        .admin-card {
            border: none;
            border-radius: 18px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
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

        .form-section {
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            padding: 25px;
        }

        .badge-status {
            font-size: 0.85rem;
            padding: 8px 12px;
            border-radius: 12px;
        }

        .action-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
            align-items: center;
        }

        .mini-note {
            font-size: 0.92rem;
            color: #6c757d;
        }

        .resposta-hint {
            cursor: help;
            text-decoration: underline dotted;
            text-underline-offset: 3px;
        }

        .tooltip-faq .tooltip-inner {
            max-width: 400px;
            text-align: left;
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
                <h1 class="display-6 fw-bold">Painel de Administração FAQ</h1>
                <p class="mb-0">Gestão de FAQs, palavras-chave e histórico do sistema Helpdesk IA.</p>
            </div>
            <div class="mt-3 mt-md-0">
                <a href="painel-seguranca.php" class="btn btn-warning">T. Segurança</a>
            </div>
        </div>
    </header>

    <main class="container py-5">
        <?php if ($mensagem !== ''): ?>
            <div class="alert alert-<?php echo $tipo_mensagem; ?>"><?php echo $mensagem; ?></div>
        <?php endif; ?>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card admin-card h-100">
                    <div class="card-body">
                        <h2 class="h5">Total de FAQs</h2>
                        <div class="summary-number"><?php echo $totalFaqs; ?></div>
                        <p class="mb-0 text-muted">Perguntas principais registadas no sistema.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card admin-card h-100">
                    <div class="card-body">
                        <h2 class="h5">Total de palavras-chave</h2>
                        <div class="summary-number"><?php echo $totalPalavras; ?></div>
                        <p class="mb-0 text-muted">Keywords usadas para melhorar o score da pesquisa.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card admin-card h-100">
                    <div class="card-body">
                        <h2 class="h5">Total no histórico</h2>
                        <div class="summary-number"><?php echo $totalHistorico; ?></div>
                        <p class="mb-0 text-muted">Perguntas já feitas pelos utilizadores.</p>
                    </div>
                </div>
            </div>
        </div>

        <ul class="nav nav-tabs" id="adminTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo $tab_ativa === 'faq-pane' ? 'active' : ''; ?>" id="faq-tab" data-bs-toggle="tab" data-bs-target="#faq-pane" type="button" role="tab">FAQ</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo $tab_ativa === 'palavras-pane' ? 'active' : ''; ?>" id="palavras-tab" data-bs-toggle="tab" data-bs-target="#palavras-pane" type="button" role="tab">Palavras-chave</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo $tab_ativa === 'historico-pane' ? 'active' : ''; ?>" id="historico-tab" data-bs-toggle="tab" data-bs-target="#historico-pane" type="button" role="tab">Histórico</button>
            </li>
        </ul>

        <div class="tab-content tab-content-box mb-4" id="adminTabsContent">
            <div class="tab-pane fade <?php echo $tab_ativa === 'faq-pane' ? 'show active' : ''; ?>" id="faq-pane" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                    <div>
                        <h2 class="h4 mb-1">Gestão de FAQs</h2>
                        <p class="mini-note mb-0">Pode pesquisar, editar, alterar o estado ou eliminar várias FAQs selecionadas.</p>
                    </div>
                    <form method="get" action="painel-faq.php#faq-pane" class="d-flex gap-2 align-items-center">
                        <input type="hidden" name="tab" value="faq-pane">
                        <input type="text" name="pesquisa_faq" class="form-control" placeholder="Pesquisar FAQ" value="<?php echo htmlspecialchars($pesquisa_faq); ?>">
                        <button type="submit" class="btn btn-outline-secondary">Pesquisar</button>
                        <?php if ($pesquisa_faq !== ''): ?>
                            <a href="painel-faq.php?tab=faq-pane#faq-pane" class="btn btn-outline-dark">Limpar</a>
                        <?php endif; ?>
                    </form>
                </div>
                <form method="post" action="painel-faq.php#faq-pane">
                    <input type="hidden" name="tab_ativa" value="faq-pane">
                    <div class="action-bar">
                        <button type="submit" name="eliminar_faqs" class="btn btn-danger" onclick="return confirm('Tem a certeza que deseja eliminar as FAQs selecionadas?');">Eliminar selecionadas</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle">
                            <thead>
                                <tr>
                                    <th><input type="checkbox" onclick="toggleCheckboxes(this, 'faq_ids[]')"></th>
                                    <th>ID</th>
                                    <th>Pergunta</th>
                                    <th>Categoria</th>
                                    <th>Estado</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($faqs as $faq): ?>
                                    <tr>
                                        <td><input type="checkbox" name="faq_ids[]" value="<?php echo $faq['id']; ?>"></td>
                                        <td><?php echo $faq['id']; ?></td>
                                        <td>
                                            <span
                                                class="resposta-hint"
                                                title="<?php echo htmlspecialchars($faq['resposta'] ?: 'Sem resposta'); ?>"
                                                data-bs-toggle="tooltip"
                                                data-bs-placement="top"
                                                data-bs-custom-class="tooltip-faq">
                                                <?php echo htmlspecialchars($faq['pergunta']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($faq['categoria']); ?></td>
                                        <td>
                                            <form method="post" action="painel-faq.php#faq-pane" class="d-inline">
                                                <input type="hidden" name="tab_ativa" value="faq-pane">
                                                <input type="hidden" name="id_faq" value="<?php echo $faq['id']; ?>">
                                                <input type="hidden" name="novo_estado" value="<?php echo $faq['ativo'] == 1 ? 0 : 1; ?>">

                                                <button type="submit"
                                                    name="alterar_estado"
                                                    class="badge border-0 badge-status <?php echo $faq['ativo'] == 1 ? 'bg-success' : 'bg-secondary'; ?>">
                                                    <?php echo $faq['ativo'] == 1 ? 'Ativa' : 'Inativa'; ?>
                                                </button>
                                            </form>
                                        </td>
                                        <td class="d-flex gap-2 flex-wrap">
                                            <a href="painel-faq.php?editar_faq=<?php echo $faq['id']; ?>&tab=faq-pane#faq-pane" class="btn btn-sm btn-primary">Editar</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>

            <div class="tab-pane fade <?php echo $tab_ativa === 'palavras-pane' ? 'show active' : ''; ?>" id="palavras-pane" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                    <div>
                        <h2 class="h4 mb-1">Gestão de palavras-chave</h2>
                        <p class="mini-note mb-0">Pode filtrar por FAQ para não ficar demasiado extenso.</p>
                    </div>
                    <form method="get" action="painel-faq.php#palavras-pane" class="d-flex gap-2 align-items-center">
                        <input type="hidden" name="tab" value="palavras-pane">
                        <label for="filtro_faq_id" class="form-label mb-0">Filtrar por FAQ</label>
                        <select name="filtro_faq_id" id="filtro_faq_id" class="form-select">
                            <option value="0">Todas</option>
                            <?php foreach ($faq_options as $faq_option): ?>
                                <option value="<?php echo $faq_option['id']; ?>" <?php echo $filtro_faq_id == $faq_option['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($faq_option['pergunta']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
                    </form>
                </div>
                <form method="post" action="painel-faq.php#palavras-pane">
                    <input type="hidden" name="tab_ativa" value="palavras-pane">
                    <div class="action-bar">
                        <button type="submit" name="eliminar_palavras" class="btn btn-danger" onclick="return confirm('Tem a certeza que deseja eliminar as palavras-chave selecionadas?');">Eliminar selecionadas</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle">
                            <thead>
                                <tr>
                                    <th><input type="checkbox" onclick="toggleCheckboxes(this, 'palavra_ids[]')"></th>
                                    <th>ID</th>
                                    <th>ID FAQ</th>
                                    <th>FAQ associada</th>
                                    <th>Palavra-chave</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($palavras as $palavra): ?>
                                    <tr>
                                        <td><input type="checkbox" name="palavra_ids[]" value="<?php echo $palavra['id']; ?>"></td>
                                        <td><?php echo $palavra['id']; ?></td>
                                        <td><?php echo $palavra['faq_id']; ?></td>
                                        <td><?php echo htmlspecialchars($palavra['pergunta']); ?></td>
                                        <td><?php echo htmlspecialchars($palavra['palavra']); ?></td>
                                        <td><a href="painel-faq.php?editar_palavra=<?php echo $palavra['id']; ?>&filtro_faq_id=<?php echo $filtro_faq_id; ?>&tab=palavras-pane#palavras-pane" class="btn btn-sm btn-primary">Editar</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>

            <div class="tab-pane fade <?php echo $tab_ativa === 'historico-pane' ? 'show active' : ''; ?>" id="historico-pane" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                    <div>
                        <h2 class="h4 mb-1">Histórico de perguntas</h2>
                        <p class="mini-note mb-0">Pode pesquisar, eliminar apenas os registos selecionados ou limpar todo o histórico.</p>
                    </div>
                    <form method="post" action="painel-faq.php#historico-pane">
                        <input type="hidden" name="tab_ativa" value="historico-pane">
                        <button type="submit" name="limpar_historico" class="btn btn-outline-danger btn-sm" onclick="return confirm('Tem a certeza que deseja apagar todo o histórico?');">Limpar histórico completo</button>
                    </form>
                </div>
                <div class="d-flex justify-content-end mb-3">
                    <form method="get" action="painel-faq.php#historico-pane" class="d-flex gap-2 align-items-center">
                        <input type="hidden" name="tab" value="historico-pane">
                        <input type="text" name="pesquisa_historico" class="form-control" placeholder="Pesquisar histórico" value="<?php echo htmlspecialchars($pesquisa_historico); ?>">
                        <button type="submit" class="btn btn-outline-secondary">Pesquisar</button>
                        <?php if ($pesquisa_historico !== ''): ?>
                            <a href="painel-faq.php?tab=historico-pane#historico-pane" class="btn btn-outline-dark">Limpar</a>
                        <?php endif; ?>
                    </form>
                </div>
                <form method="post" action="painel-faq.php#historico-pane">
                    <input type="hidden" name="tab_ativa" value="historico-pane">
                    <div class="action-bar">
                        <button type="submit" name="eliminar_historico_selecionado" class="btn btn-danger" onclick="return confirm('Tem a certeza que deseja eliminar os registos selecionados do histórico?');">Eliminar selecionados</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle">
                            <thead>
                                <tr>
                                    <th><input type="checkbox" onclick="toggleCheckboxes(this, 'historico_ids[]')"></th>
                                    <th>ID</th>
                                    <th>Pergunta do utilizador</th>
                                    <th>FAQ encontrada</th>
                                    <th>Score</th>
                                    <th>Data/Hora</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($historico as $item): ?>
                                    <tr>
                                        <td><input type="checkbox" name="historico_ids[]" value="<?php echo $item['id']; ?>"></td>
                                        <td><?php echo $item['id']; ?></td>
                                        <td><?php echo htmlspecialchars($item['pergunta_utilizador']); ?></td>
                                        <td><?php echo htmlspecialchars($item['pergunta_faq'] ?? 'Sem correspondência'); ?></td>
                                        <td><?php echo $item['score']; ?></td>
                                        <td><?php echo $item['data_hora']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="form-section h-100">
                    <h2 class="h4 mb-3"><?php echo $faq_editar ? 'Editar FAQ' : 'Adicionar FAQ'; ?></h2>
                    <form method="post" action="painel-faq.php#faq-pane">
                        <input type="hidden" name="tab_ativa" value="faq-pane">
                        <?php if ($faq_editar): ?>
                            <input type="hidden" name="id_faq" value="<?php echo $faq_editar['id']; ?>">
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label" for="pergunta">Pergunta</label>
                            <input type="text" class="form-control" id="pergunta" name="pergunta" required value="<?php echo htmlspecialchars($faq_editar['pergunta'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="resposta">Resposta</label>
                            <textarea class="form-control" id="resposta" name="resposta" rows="5" required><?php echo htmlspecialchars($faq_editar['resposta'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="categoria">Categoria</label>
                            <input class="form-control" list="listaCategorias" id="categoria" name="categoria" placeholder="Escolha ou escreva uma nova categoria" value="<?php echo htmlspecialchars($faq_editar['categoria'] ?? ''); ?>">
                            <datalist id="listaCategorias">
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat['categoria']); ?>">
                                    <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="ativo" name="ativo" <?php echo (!isset($faq_editar) || ($faq_editar && $faq_editar['ativo'] == 1)) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="ativo">FAQ ativa</label>
                        </div>
                        <?php if ($faq_editar): ?>
                            <button type="submit" name="guardar_edicao_faq" class="btn btn-primary">Guardar alterações</button>
                            <a href="painel-faq.php?tab=faq-pane#faq-pane" class="btn btn-outline-secondary">Cancelar edição</a>
                        <?php else: ?>
                            <button type="submit" name="adicionar_faq" class="btn btn-tech">Guardar FAQ</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="form-section h-100">
                    <h2 class="h4 mb-3"><?php echo $palavra_editar ? 'Editar palavra-chave' : 'Adicionar palavra-chave'; ?></h2>
                    <form method="post" action="painel-faq.php#palavras-pane">
                        <input type="hidden" name="tab_ativa" value="palavras-pane">
                        <?php if ($palavra_editar): ?>
                            <input type="hidden" name="id_palavra" value="<?php echo $palavra_editar['id']; ?>">
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label" for="faq_id">Escolher FAQ</label>
                            <select class="form-select" id="faq_id" name="faq_id" required>
                                <option value="">Selecione uma FAQ</option>
                                <?php foreach ($faq_options as $faq_option): ?>
                                    <option value="<?php echo $faq_option['id']; ?>" <?php echo ($palavra_editar && $palavra_editar['faq_id'] == $faq_option['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($faq_option['pergunta']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="palavra">Palavra-chave</label>
                            <input type="text" class="form-control" id="palavra" name="palavra" required value="<?php echo htmlspecialchars($palavra_editar['palavra'] ?? ''); ?>">
                        </div>
                        <?php if ($palavra_editar): ?>
                            <button type="submit" name="guardar_edicao_palavra" class="btn btn-primary">Guardar alterações</button>
                            <a href="painel-faq.php?tab=palavras-pane<?php echo $filtro_faq_id > 0 ? '&filtro_faq_id=' . $filtro_faq_id : ''; ?>#palavras-pane" class="btn btn-outline-secondary">Cancelar edição</a>
                        <?php else: ?>
                            <button type="submit" name="adicionar_palavra" class="btn btn-tech">Guardar palavra-chave</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleCheckboxes(source, name) {
            const checkboxes = document.querySelectorAll(`input[name="${name}[]"]`);
            checkboxes.forEach(cb => cb.checked = source.checked);
        }

        document.addEventListener('DOMContentLoaded', function() {
            const triggerTabList = document.querySelectorAll('#adminTabs button[data-bs-toggle="tab"]');
            triggerTabList.forEach(triggerEl => {
                triggerEl.addEventListener('shown.bs.tab', function(event) {
                    const target = event.target.getAttribute('data-bs-target').replace('#', '');
                    const url = new URL(window.location);
                    url.searchParams.set('tab', target);
                    url.hash = target;
                    history.replaceState(null, '', url);
                });
            });

            const url = new URL(window.location);
            const currentTab = url.searchParams.get('tab') || window.location.hash.replace('#', '');
            if (currentTab) {
                const trigger = document.querySelector(`#adminTabs button[data-bs-target="#${currentTab}"]`);
                if (trigger) bootstrap.Tab.getOrCreateInstance(trigger).show();
            }

            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.forEach(function(tooltipTriggerEl) {
                new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
</body>

</html>