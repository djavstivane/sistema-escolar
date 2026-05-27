<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAdmin();

$db = new Database();
$message = '';
$message_type = '';

// Obter parâmetros
$aluno_id = $_GET['aluno_id'] ?? 0;
$trimestre = $_GET['trimestre'] ?? '';
$ano_lectivo = $_GET['ano_lectivo'] ?? get_current_year();

if (!$aluno_id) {
    header('Location: alunos.php');
    exit();
}

// Buscar dados do aluno
$db->query('SELECT a.*, t.nome as turma_nome, t.classe, t.periodo 
            FROM alunos a 
            JOIN turmas t ON a.turma_id = t.id 
            WHERE a.id = :id');
$db->bind(':id', $aluno_id);
$aluno = $db->single();

if (!$aluno) {
    header('Location: alunos.php');
    exit();
}

// Buscar notas do aluno
$query = 'SELECT n.*, d.nome as disciplina, d.codigo, p.nome_completo as professor
          FROM notas n
          JOIN disciplinas d ON n.disciplina_id = d.id
          JOIN professores p ON n.professor_id = p.id
          WHERE n.aluno_id = :aluno_id AND n.ano_lectivo = :ano_lectivo';

$params = [':aluno_id' => $aluno_id, ':ano_lectivo' => $ano_lectivo];

if (!empty($trimestre)) {
    $query .= ' AND n.trimestre = :trimestre';
    $params[':trimestre'] = $trimestre;
}

$query .= ' ORDER BY n.trimestre ASC, d.nome ASC';

$db->query($query);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$notas = $db->resultset();

// Organizar notas por trimestre
$notas_por_trimestre = [];
foreach ($notas as $nota) {
    $trim = $nota['trimestre'];
    if (!isset($notas_por_trimestre[$trim])) {
        $notas_por_trimestre[$trim] = [];
    }
    $notas_por_trimestre[$trim][] = $nota;
}

$page_title = 'Caderneta Escolar - ' . $aluno['nome_completo'];
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            .container { max-width: 100%; }
        }
        
        .caderneta-header {
            text-align: center;
            border-bottom: 3px solid #0d6efd;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        
        .aluno-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .table-notas {
            margin-bottom: 40px;
        }
        
        .table-notas th {
            background: #0d6efd;
            color: white;
            font-weight: bold;
            text-align: center;
        }
        
        .trimestre-header {
            background: #0dcaf0;
            color: white;
            padding: 10px;
            margin: 30px 0 15px 0;
            border-radius: 5px;
        }
        
        .aprovado { color: #198754; font-weight: bold; }
        .exame { color: #ffc107; font-weight: bold; }
        .reprovado { color: #dc3545; font-weight: bold; }
        
        .assinatura-box {
            margin-top: 60px;
            border-top: 2px solid #000;
            padding-top: 10px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container my-4">
        <!-- Botões de ação (não imprimíveis) -->
        <div class="no-print mb-3">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="bi bi-printer"></i> Imprimir Caderneta
            </button>
            <a href="alunos.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>

        <!-- Cabeçalho da Caderneta -->
        <div class="caderneta-header">
            <h2>REPÚBLICA DE MOÇAMBIQUE</h2>
            <h3>MINISTÉRIO DA EDUCAÇÃO E DESENVOLVIMENTO HUMANO</h3>
            <h4>Escola Secundária Samora Moisés Machel</h4>
            <h5>CADERNETA ESCOLAR</h5>
            <p><strong>Ano Letivo: <?php echo $ano_lectivo; ?></strong></p>
        </div>

        <!-- Informações do Aluno -->
        <div class="aluno-info">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Nome do Aluno:</strong> <?php echo htmlspecialchars($aluno['nome_completo']); ?></p>
                    <p><strong>Número:</strong> <?php echo $aluno['numero_aluno']; ?></p>
                    <p><strong>Turma:</strong> <?php echo htmlspecialchars($aluno['turma_nome']); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Classe:</strong> <?php echo $aluno['classe']; ?>ª Classe</p>
                    <p><strong>Período:</strong> <?php echo htmlspecialchars($aluno['periodo']); ?></p>
                    <p><strong>Data de Nascimento:</strong> 
                        <?php echo $aluno['data_nascimento'] ? date('d/m/Y', strtotime($aluno['data_nascimento'])) : 'N/A'; ?>
                    </p>
                </div>
            </div>
            <?php if ($aluno['encarregado_nome']): ?>
                <p><strong>Encarregado de Educação:</strong> <?php echo htmlspecialchars($aluno['encarregado_nome']); ?>
                    <?php if ($aluno['encarregado_telefone']): ?>
                        - Tel: <?php echo htmlspecialchars($aluno['encarregado_telefone']); ?>
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        </div>

        <?php if (empty($notas)): ?>
            <div class="alert alert-warning">
                <strong>Atenção!</strong> Não há notas lançadas para este aluno no ano letivo <?php echo $ano_lectivo; ?>.
            </div>
        <?php else: ?>
            <?php foreach ($notas_por_trimestre as $trim => $notas_trim): ?>
                <div class="trimestre-header">
                    <h4 class="mb-0"><?php echo $trim; ?>º TRIMESTRE</h4>
                </div>

                <table class="table table-bordered table-notas">
                    <thead>
                        <tr>
                            <th rowspan="2">Disciplina</th>
                            <th colspan="3">Avaliações Contínuas</th>
                            <th rowspan="2">Média ACs</th>
                            <th rowspan="2">APT</th>
                            <th rowspan="2">Nota Freq.</th>
                            <th rowspan="2">Situação</th>
                        </tr>
                        <tr>
                            <th>1ª AC</th>
                            <th>2ª AC</th>
                            <th>3ª AC</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_notas = 0;
                        $count_disciplinas = 0;
                        foreach ($notas_trim as $nota): 
                            if ($nota['nota_frequencia'] !== null) {
                                $total_notas += $nota['nota_frequencia'];
                                $count_disciplinas++;
                            }
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($nota['disciplina']); ?></strong></td>
                                <td class="text-center"><?php echo $nota['ac1'] !== null ? number_format($nota['ac1'], 1) : '-'; ?></td>
                                <td class="text-center"><?php echo $nota['ac2'] !== null ? number_format($nota['ac2'], 1) : '-'; ?></td>
                                <td class="text-center"><?php echo $nota['ac3'] !== null ? number_format($nota['ac3'], 1) : '-'; ?></td>
                                <td class="text-center"><strong><?php echo $nota['media_acs'] !== null ? number_format($nota['media_acs'], 1) : '-'; ?></strong></td>
                                <td class="text-center"><?php echo $nota['apt'] !== null ? number_format($nota['apt'], 1) : '-'; ?></td>
                                <td class="text-center"><strong><?php echo $nota['nota_frequencia'] !== null ? number_format($nota['nota_frequencia'], 1) : '-'; ?></strong></td>
                                <td class="text-center">
                                    <?php 
                                    if ($nota['nota_frequencia'] !== null) {
                                        $situacao = determinar_situacao($nota['nota_frequencia']);
                                        $class = '';
                                        if (strpos($situacao, 'Aprovado') !== false) {
                                            $class = 'aprovado';
                                        } elseif (strpos($situacao, 'Exame') !== false) {
                                            $class = 'exame';
                                        } else {
                                            $class = 'reprovado';
                                        }
                                        echo '<span class="' . $class . '">' . $situacao . '</span>';
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="table-secondary">
                            <td colspan="6" class="text-end"><strong>MÉDIA GERAL DO TRIMESTRE:</strong></td>
                            <td class="text-center" colspan="2">
                                <strong style="font-size: 1.2rem;">
                                    <?php 
                                    if ($count_disciplinas > 0) {
                                        $media_geral = $total_notas / $count_disciplinas;
                                        echo number_format($media_geral, 1);
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </strong>
                            </td>
                        </tr>
                    </tbody>
                </table>
            <?php endforeach; ?>

            <!-- Resumo Anual (se tiver todos os trimestres) -->
            <?php if (count($notas_por_trimestre) >= 3): ?>
                <div class="alert alert-info mt-4">
                    <h5>RESUMO ANUAL</h5>
                    <?php
                    $medias_trimestrais = [];
                    foreach ($notas_por_trimestre as $trim => $notas_trim) {
                        $total = 0;
                        $count = 0;
                        foreach ($notas_trim as $nota) {
                            if ($nota['nota_frequencia'] !== null) {
                                $total += $nota['nota_frequencia'];
                                $count++;
                            }
                        }
                        if ($count > 0) {
                            $medias_trimestrais[$trim] = $total / $count;
                        }
                    }
                    
                    if (count($medias_trimestrais) >= 3) {
                        $media_anual = array_sum($medias_trimestrais) / count($medias_trimestrais);
                        
                        echo '<p><strong>Média 1º Trimestre:</strong> ' . number_format($medias_trimestrais[1], 1) . '</p>';
                        echo '<p><strong>Média 2º Trimestre:</strong> ' . number_format($medias_trimestrais[2], 1) . '</p>';
                        echo '<p><strong>Média 3º Trimestre:</strong> ' . number_format($medias_trimestrais[3], 1) . '</p>';
                        echo '<h5 class="mt-3"><strong>MÉDIA ANUAL: ' . number_format($media_anual, 1) . '</strong></h5>';
                        
                        $situacao_final = '';
                        if ($media_anual >= 10) {
                            $situacao_final = '<span class="aprovado">APROVADO</span>';
                        } elseif ($media_anual >= 7) {
                            $situacao_final = '<span class="exame">ADMITIDO A EXAME</span>';
                        } else {
                            $situacao_final = '<span class="reprovado">REPROVADO</span>';
                        }
                        echo '<h5 class="mt-2">Situação Final: ' . $situacao_final . '</h5>';
                    }
                    ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Observações -->
        <div class="mt-4">
            <h5>OBSERVAÇÕES:</h5>
            <div style="border: 1px solid #ccc; min-height: 80px; padding: 10px; border-radius: 5px;">
                <!-- Espaço para observações manuscritas -->
            </div>
        </div>

        <!-- Assinaturas -->
        <div class="row mt-5">
            <div class="col-md-4">
                <div class="assinatura-box">
                    <p class="mb-0">O Director</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="assinatura-box">
                    <p class="mb-0">O Director de Turma</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="assinatura-box">
                    <p class="mb-0">O Encarregado de Educação</p>
                </div>
            </div>
        </div>

        <!-- Rodapé -->
        <div class="text-center mt-5 text-muted">
            <small>Escola Secundária Samora Moisés Machel - Beira, Moçambique</small><br>
            <small>Data de emissão: <?php echo date('d/m/Y'); ?></small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>