<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireProfessor();

$db = new Database();
$professor_id = $_SESSION['user_id'];

// Parâmetros
$turma_id = $_GET['turma'] ?? '';
$disciplina_id = $_GET['disciplina'] ?? '';
$trimestre = $_GET['trimestre'] ?? '';
$ano_lectivo = get_current_year();

// Construir query base
$where_conditions = ['ptd.professor_id = :professor_id', 'ptd.ano_lectivo = :ano_lectivo'];
$params = [':professor_id' => $professor_id, ':ano_lectivo' => $ano_lectivo];

if ($turma_id) {
    $where_conditions[] = 'ptd.turma_id = :turma_id';
    $params[':turma_id'] = $turma_id;
}

if ($disciplina_id) {
    $where_conditions[] = 'ptd.disciplina_id = :disciplina_id';
    $params[':disciplina_id'] = $disciplina_id;
}

if ($trimestre) {
    $where_conditions[] = 'n.trimestre = :trimestre';
    $params[':trimestre'] = $trimestre;
}

$where_clause = implode(' AND ', $where_conditions);

// Buscar estatísticas gerais
$db->query("
    SELECT 
        COUNT(DISTINCT a.id) as total_alunos,
        COUNT(DISTINCT CASE WHEN n.nota_frequencia >= 10 THEN a.id END) as aprovados,
        COUNT(DISTINCT CASE WHEN n.nota_frequencia >= 7 AND n.nota_frequencia < 10 THEN a.id END) as exames,
        COUNT(DISTINCT CASE WHEN n.nota_frequencia < 7 THEN a.id END) as reprovados,
        AVG(n.nota_frequencia) as media_geral,
        MAX(n.nota_frequencia) as nota_maxima,
        MIN(n.nota_frequencia) as nota_minima
    FROM professor_turma_disciplina ptd
    JOIN alunos a ON ptd.turma_id = a.turma_id AND a.ativo = 1
    LEFT JOIN notas n ON a.id = n.aluno_id AND n.disciplina_id = ptd.disciplina_id 
                      AND n.ano_lectivo = ptd.ano_lectivo
    WHERE $where_clause
");

foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$estatisticas = $db->single();

// Buscar detalhes por turma/disciplina
$db->query("
    SELECT 
        t.nome as turma_nome, t.classe,
        d.nome as disciplina_nome,
        COUNT(DISTINCT a.id) as total_alunos,
        COUNT(DISTINCT CASE WHEN n.nota_frequencia >= 10 THEN a.id END) as aprovados,
        COUNT(DISTINCT CASE WHEN n.nota_frequencia >= 7 AND n.nota_frequencia < 10 THEN a.id END) as exames,
        COUNT(DISTINCT CASE WHEN n.nota_frequencia < 7 THEN a.id END) as reprovados,
        AVG(n.nota_frequencia) as media_turma
    FROM professor_turma_disciplina ptd
    JOIN turmas t ON ptd.turma_id = t.id
    JOIN disciplinas d ON ptd.disciplina_id = d.id
    JOIN alunos a ON ptd.turma_id = a.turma_id AND a.ativo = 1
    LEFT JOIN notas n ON a.id = n.aluno_id AND n.disciplina_id = ptd.disciplina_id 
                      AND n.ano_lectivo = ptd.ano_lectivo
    WHERE $where_clause
    GROUP BY t.id, d.id
    ORDER BY t.classe ASC, t.nome ASC, d.nome ASC
");

foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$detalhes = $db->resultset();

// Buscar informações para o cabeçalho
$turma_info = null;
$disciplina_info = null;

if ($turma_id) {
    $db->query('SELECT nome, classe FROM turmas WHERE id = :id');
    $db->bind(':id', $turma_id);
    $turma_info = $db->single();
}

if ($disciplina_id) {
    $db->query('SELECT nome FROM disciplinas WHERE id = :id');
    $db->bind(':id', $disciplina_id);
    $disciplina_info = $db->single();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório Estatístico</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        @media print {
            .no-print { display: none !important; }
            .chart-container { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="no-print mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <h4>Relatório Estatístico</h4>
                <div>
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="bi bi-printer me-2"></i>Imprimir
                    </button>
                    <button onclick="window.close()" class="btn btn-secondary">
                        <i class="bi bi-x-lg me-2"></i>Fechar
                    </button>
                </div>
            </div>
            <hr>
        </div>

        <!-- Cabeçalho -->
        <div class="text-center mb-4">
            <h3>ESCOLA SECUNDÁRIA SAMORA MOISÉS MACHEL</h3>
            <h5>RELATÓRIO ESTATÍSTICO DE DESEMPENHO</h5>
            <p>
                <?php if ($turma_info): ?>
                    Turma: <?php echo htmlspecialchars($turma_info['nome']); ?> |
                <?php endif; ?>
                <?php if ($disciplina_info): ?>
                    Disciplina: <?php echo htmlspecialchars($disciplina_info['nome']); ?> |
                <?php endif; ?>
                <?php if ($trimestre): ?>
                    <?php echo $trimestre; ?>º Trimestre |
                <?php endif; ?>
                Ano Letivo: <?php echo $ano_lectivo; ?>
            </p>
        </div>

        <!-- Estatísticas Gerais -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h2 class="text-primary"><?php echo $estatisticas['total_alunos']; ?></h2>
                        <p class="card-text">Total de Alunos</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h2 class="text-success"><?php echo $estatisticas['aprovados']; ?></h2>
                        <p class="card-text">Aprovados</p>
                        <small class="text-muted">
                            <?php echo $estatisticas['total_alunos'] > 0 ? round(($estatisticas['aprovados']/$estatisticas['total_alunos'])*100, 1) : 0; ?>%
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h2 class="text-warning"><?php echo $estatisticas['exames']; ?></h2>
                        <p class="card-text">Admitidos a Exame</p>
                        <small class="text-muted">
                            <?php echo $estatisticas['total_alunos'] > 0 ? round(($estatisticas['exames']/$estatisticas['total_alunos'])*100, 1) : 0; ?>%
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h2 class="text-danger"><?php echo $estatisticas['reprovados']; ?></h2>
                        <p class="card-text">Reprovados</p>
                        <small class="text-muted">
                            <?php echo $estatisticas['total_alunos'] > 0 ? round(($estatisticas['reprovados']/$estatisticas['total_alunos'])*100, 1) : 0; ?>%
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card chart-container">
                    <div class="card-header">
                        <h6>Distribuição por Situação</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="situacaoChart" width="400" height="300"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6>Indicadores de Desempenho</h6>
                    </div>
                    <div class="card-body">
                        <table class="table">
                            <tr>
                                <td><strong>Média Geral:</strong></td>
                                <td><?php echo $estatisticas['media_geral'] ? number_format($estatisticas['media_geral'], 1) : 'N/A'; ?> valores</td>
                            </tr>
                            <tr>
                                <td><strong>Nota Máxima:</strong></td>
                                <td><?php echo $estatisticas['nota_maxima'] ? number_format($estatisticas['nota_maxima'], 1) : 'N/A'; ?> valores</td>
                            </tr>
                            <tr>
                                <td><strong>Nota Mínima:</strong></td>
                                <td><?php echo $estatisticas['nota_minima'] ? number_format($estatisticas['nota_minima'], 1) : 'N/A'; ?> valores</td>
                            </tr>
                            <tr>
                                <td><strong>Taxa de Aprovação:</strong></td>
                                <td><?php echo $estatisticas['total_alunos'] > 0 ? round(($estatisticas['aprovados']/$estatisticas['total_alunos'])*100, 1) : 0; ?>%</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detalhes por Turma/Disciplina -->
        <?php if (!empty($detalhes)): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h6>Detalhes por Turma e Disciplina</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Turma</th>
                                <th>Disciplina</th>
                                <th>Total</th>
                                <th>Aprovados</th>
                                <th>Exames</th>
                                <th>Reprovados</th>
                                <th>Média</th>
                                <th>Taxa Aprovação</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($detalhes as $detalhe): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($detalhe['turma_nome']); ?></td>
                                <td><?php echo htmlspecialchars($detalhe['disciplina_nome']); ?></td>
                                <td><?php echo $detalhe['total_alunos']; ?></td>
                                <td class="text-success"><?php echo $detalhe['aprovados']; ?></td>
                                <td class="text-warning"><?php echo $detalhe['exames']; ?></td>
                                <td class="text-danger"><?php echo $detalhe['reprovados']; ?></td>
                                <td><?php echo $detalhe['media_turma'] ? number_format($detalhe['media_turma'], 1) : 'N/A'; ?></td>
                                <td>
                                    <?php 
                                    $taxa = $detalhe['total_alunos'] > 0 ? round(($detalhe['aprovados']/$detalhe['total_alunos'])*100, 1) : 0;
                                    $cor = $taxa >= 70 ? 'success' : ($taxa >= 50 ? 'warning' : 'danger');
                                    ?>
                                    <span class="badge bg-<?php echo $cor; ?>"><?php echo $taxa; ?>%</span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Rodapé -->
        <div class="text-center mt-4">
            <small class="text-muted">
                Relatório gerado em <?php echo date('d/m/Y H:i'); ?> | 
                Professor: <?php echo htmlspecialchars($_SESSION['user_name']); ?>
            </small>
        </div>
    </div>

    <script>
        // Gráfico de Situação
        const ctx = document.getElementById('situacaoChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Aprovados', 'Admitidos a Exame', 'Reprovados'],
                datasets: [{
                    data: [
                        <?php echo $estatisticas['aprovados']; ?>,
                        <?php echo $estatisticas['exames']; ?>,
                        <?php echo $estatisticas['reprovados']; ?>
                    ],
                    backgroundColor: [
                        '#198754',
                        '#ffc107',
                        '#dc3545'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    </script>
</body>
</html>
