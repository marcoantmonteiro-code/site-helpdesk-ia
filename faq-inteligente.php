<?php
require 'connect.php';

$pergunta_utilizador = '';
$resposta_final = 'Aqui aparecerá a resposta devolvida pelo sistema com base na FAQ encontrada na base de dados.';
    $melhor_faq = null;
    $melhor_score = 0;

function limpar_texto(string $texto): string {
    $texto = mb_strtolower($texto, 'UTF-8');
    $texto = preg_replace('/[^\p{L}\p{N}\s-]/u', ' ', $texto);
    $texto = preg_replace('/\s+/', ' ', $texto);
    return trim($texto);
}

function separar_palavras(string $texto): array {
    $texto = limpar_texto($texto);

    if ($texto === '') {
        return [];
    }

    $stopwords = [
        'a', 'o', 'as', 'os',
        'um', 'uma', 'uns', 'umas',
        'de', 'da', 'do', 'das', 'dos',
        'em', 'no', 'na', 'nos', 'nas',
        'por', 'para', 'com',
        'e', 'ou',
        'que', 'como', 'qual', 'quais',
        'ao', 'aos', 'à', 'às'
    ];

    $palavras = explode(' ', $texto);
    $resultado = [];

    foreach ($palavras as $palavra) {
        if ($palavra === '') {
            continue;
        }

        if (in_array($palavra, $stopwords, true)) {
            continue;
        }

        $resultado[] = $palavra;
    }

    return array_values(array_unique($resultado));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['pergunta'])) {
    $pergunta_utilizador = trim($_POST['pergunta']);
    $palavras_utilizador = separar_palavras($pergunta_utilizador);

    $sqlFaq = "SELECT * FROM faq WHERE ativo = 1";
    $stmtFaq = $pdo->query($sqlFaq);
    $faqs = $stmtFaq->fetchAll();

    $melhor_faq = null;
    $melhor_score = 0;

    foreach ($faqs as $faq) {
        $score = 0;

        $palavras_pergunta_faq = separar_palavras($faq['pergunta']);

        foreach ($palavras_utilizador as $palavra_user) {
            foreach ($palavras_pergunta_faq as $palavra_faq) {
                if ($palavra_user === $palavra_faq) {
                    $score += 2;
                }
            }
        }

        $stmtPalavras = $pdo->prepare("SELECT palavra FROM palavra_chave WHERE faq_id = ?");
        $stmtPalavras->execute([$faq['id']]);
        $keywords = $stmtPalavras->fetchAll();

        foreach ($palavras_utilizador as $palavra_user) {
            foreach ($keywords as $keyword) {
                $palavra_bd = limpar_texto($keyword['palavra']);
                if ($palavra_user === $palavra_bd) {
                    $score += 1;
                }
            }
        }

        if ($score > $melhor_score) {
            $melhor_score = $score;
            $melhor_faq = $faq;
        }
    }

    if ($melhor_faq !== null && $melhor_score > 4) {
        $resposta_final = $melhor_faq['resposta'];


        $stmtHistorico = $pdo->prepare("INSERT INTO historico_perguntas (pergunta_utilizador, faq_encontrada_id, score) VALUES (?, ?, ?)");
        $stmtHistorico->execute([$pergunta_utilizador, $melhor_faq['id'], $melhor_score]);
    } else {
        $resposta_final = 'Não foi encontrada uma resposta adequada na base de dados. Tente reformular a pergunta.';
        $stmtHistorico = $pdo->prepare("INSERT INTO historico_perguntas (pergunta_utilizador, faq_encontrada_id, score) VALUES (?, NULL, ?)");
        $stmtHistorico->execute([$pergunta_utilizador, $melhor_score]);
    }
}
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Helpdesk IA - FAQ Inteligente</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/estilo.css">
  <link rel="manifest" href="manifest.json">
  <meta name="theme-color" content="#4b5563">
  <style>
    .faq-hero {
      background: linear-gradient(135deg, rgba(43,48,53,0.96), rgba(90,98,104,0.92));
      color: white;
      padding: 80px 0 50px;
    }
    .faq-box {
      background: #ffffff;
      border-radius: 18px;
      padding: 30px;
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.12);
      margin-top: -40px;
      position: relative;
      z-index: 2;
    }
    .result-box {
      background: #eef2f5;
      border-left: 5px solid #6c757d;
      padding: 20px;
      border-radius: 12px;
      min-height: 120px;
    }
    .example-list li {
      margin-bottom: 10px;
    }
    .score-box {
      display: inline-block;
      margin-top: 12px;
      background: #ced4da;
      color: #212529;
      padding: 8px 12px;
      border-radius: 10px;
      font-weight: 600;
    }
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
    <div class="container">
      <a class="navbar-brand fw-bold" href="index.html">Helpdesk IA</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuNav">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="menuNav">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item"><a class="nav-link" href="index.html">Página inicial</a></li>
          <li class="nav-item"><a class="nav-link active" href="faq-inteligente.php">FAQ Inteligente</a></li>
          <li class="nav-item"><a class="nav-link" href="admin/index.php">Administração</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <section class="faq-hero">
    <div class="container text-center">
      <h1 class="display-5 fw-bold">FAQ Inteligente</h1>
      <p class="lead mt-3 mb-0">Área de perguntas e respostas do sistema de helpdesk inteligente.</p>
    </div>
  </section>

  <main class="container mb-5">
    <div class="faq-box">
      <div class="row g-4">
        <div class="col-lg-7">
          <h2 class="h3 mb-3">Coloque a sua pergunta</h2>
          <p class="text-muted">
            O sistema compara a sua pergunta com perguntas e palavras-chave guardadas na base de dados,
            calcula um score e devolve a resposta mais adequada.
          </p>

          <form method="post" action="">
            <div class="mb-3">
              <label for="pergunta" class="form-label">Pergunta</label>
              <textarea class="form-control" id="pergunta" name="pergunta" rows="4" placeholder="Exemplo: Como ligar o projetor da sala?" required><?php echo htmlspecialchars($pergunta_utilizador); ?></textarea>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <button type="submit" class="btn btn-tech">Perguntar</button>
              <a href="index.html" class="btn btn-outline-secondary">Voltar à apresentação</a>
            </div>
          </form>

          <div class="mt-4">
            <h3 class="h5">Resposta encontrada</h3>
            <div class="result-box">
              <?php echo nl2br(htmlspecialchars($resposta_final)); ?>
            </div>
            <?php if (!empty($pergunta_utilizador)): ?>
              <div class="score-box">Score: <?php echo $melhor_score; ?></div>
            <?php endif; ?>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="card info-card h-100">
            <div class="card-body">
              <h3 class="h5">Exemplos de perguntas</h3>
              <ul class="example-list mt-3">
                <li>Como ligar o projetor?</li>
                <li>Como aceder ao Wi-Fi da escola?</li>
                <li>Como instalar a impressora no computador?</li>
                <li>Como alterar a palavra-passe da conta?</li>
                <li>Como entrar na plataforma online?</li>
              </ul>
              <hr>
              <h4 class="h6">Lógica usada</h4>
              <p class="mb-0">
                O programa compara palavras da pergunta do utilizador com a pergunta principal da FAQ e também
                com as palavras-chave associadas, para encontrar a melhor resposta.
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <footer class="footer-section">
    <div class="container d-flex flex-column flex-md-row justify-content-between gap-3">
      <div>
        <strong>Helpdesk IA</strong>
        <p class="mb-0">Projeto de estágio com FAQ Inteligente e suporte técnico.</p>
      </div>
      <div>
        <a href="admin/index.php" class="footer-link">Área administrativa</a>
      </div>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
