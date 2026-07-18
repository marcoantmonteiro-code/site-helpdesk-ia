<?php
require_once "../connect.php";

$caminho_pasta = isset($_POST['caminho_pasta']) ? trim($_POST['caminho_pasta']) : '';
$erros = [];
$resultados = [];
$total_ficheiros = 0;
$ficheiros_suspeitos = 0;

// LISTA DE AMEAÇAS ENCONTRADAS (NOVO)
$ameacasEncontradas = [];

if ($caminho_pasta === '') {
    $erros[] = "Nenhuma pasta foi indicada.";
} elseif (!is_dir($caminho_pasta)) {
    $erros[] = "A pasta indicada não existe ou não é acessível no servidor.";
} else {
    try {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($caminho_pasta, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $ficheiro) {
            if ($ficheiro->isFile()) {
                $total_ficheiros++;
                $caminho_ficheiro = $ficheiro->getPathname();
                $hash_sha256 = hash_file("sha256", $caminho_ficheiro);

                // Procurar hash na BD
                $sql = "SELECT * FROM ameacas_hash WHERE sha256 = :sha256";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':sha256' => $hash_sha256]);
                $ameaca = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($ameaca) {
                    $ficheiros_suspeitos++;

                    // Guardar para mostrar no resultado
                    $resultados[] = [
                        'ficheiro' => $caminho_ficheiro,
                        'nome_ameaca' => $ameaca['nome_ameaca'],
                        'tipo' => $ameaca['tipo'],
                        'nivel_risco' => $ameaca['nivel_risco']
                    ];

                    // Guardar ID da ameaça (NOVO)
                    $ameacasEncontradas[] = (int)$ameaca['id'];
                }
            }
        }

        $resumo = $ficheiros_suspeitos > 0
            ? "Foram encontrados {$ficheiros_suspeitos} ficheiros suspeitos."
            : "Nenhum ficheiro suspeito encontrado.";

        // Inserir histórico
        $sqlHist = "INSERT INTO historico_seguranca (caminho_pasta, total_ficheiros, ficheiros_suspeitos, resumo)
                    VALUES (:caminho_pasta, :total_ficheiros, :ficheiros_suspeitos, :resumo)";
        $stmtHist = $pdo->prepare($sqlHist);
        $stmtHist->execute([
            ':caminho_pasta' => $caminho_pasta,
            ':total_ficheiros' => $total_ficheiros,
            ':ficheiros_suspeitos' => $ficheiros_suspeitos,
            ':resumo' => $resumo
        ]);

        // Obter ID do histórico inserido (NOVO)
        $idHistorico = $pdo->lastInsertId();

        // Inserir ameaças encontradas na tabela de relação (NOVO)
        if (!empty($ameacasEncontradas)) {
            $stmtRel = $pdo->prepare("
                INSERT INTO historico_seguranca_ameaca (historico_id, ameaca_id)
                VALUES (:h, :a)
            ");

            foreach ($ameacasEncontradas as $idAmeaca) {
                $stmtRel->execute([
                    ':h' => $idHistorico,
                    ':a' => $idAmeaca
                ]);
            }
        }

    } catch (Exception $e) {
        $erros[] = "Erro durante a análise: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultado do Teste de Segurança</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body { background: #f3f4f6; color: #1f2937; font-family: Arial, sans-serif; }
        .result-box {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
            padding: 30px;
            margin-top: 40px;
        }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="result-box">
        <h1 class="h3 mb-4">Resultado do teste de segurança</h1>
        <p><strong>Pasta analisada:</strong> <?php echo htmlspecialchars($caminho_pasta); ?></p>
        <p><strong>Total de ficheiros analisados:</strong> <?php echo (int)$total_ficheiros; ?></p>

        <?php if (!empty($erros)): ?>
            <div class="alert alert-danger">
                <?php foreach ($erros as $erro): ?>
                    <div><?php echo htmlspecialchars($erro); ?></div>
                <?php endforeach; ?>
            </div>
        <?php elseif ($ficheiros_suspeitos > 0): ?>
            <div class="alert alert-danger">
                Foram encontrados <?php echo (int)$ficheiros_suspeitos; ?> ficheiros suspeitos.
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="thead-light">
                        <tr>
                            <th>Ficheiro</th>
                            <th>Ameaça</th>
                            <th>Tipo</th>
                            <th>Risco</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($resultados as $linha): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($linha['ficheiro']); ?></td>
                                <td><?php echo htmlspecialchars($linha['nome_ameaca']); ?></td>
                                <td><?php echo htmlspecialchars($linha['tipo']); ?></td>
                                <td><?php echo htmlspecialchars($linha['nivel_risco']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-success">
                Não foram encontrados ficheiros com hashes iguais aos registos existentes na base de dados.
            </div>
        <?php endif; ?>

        <a href="../index.html#teste-seguranca" class="btn btn-primary mt-3">Voltar ao teste de segurança</a>
    </div>
</div>
</body>
</html>
