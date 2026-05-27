<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireProfessor();

$db = new Database();
$professor_id = $_SESSION['user_id'];

// Parâmetros
$turma_id = $_GET['turma'] ?? '';
$disciplina_id = $_GET['disciplina'] ?? '';
$trimestre = $_GET['trimestre'] ?? get_current_trimestre();
$formato = $_GET['formato'] ?? 'html';
$ano_lectivo = get_current_year();

if (empty($turma_id) || empty($disciplina_id)) {
    die('Parâmetros inválidos.');
}

// Verificar acesso do professor
$db->query('SELECT 1 FROM professor_turma_disciplina WHERE professor_id = :professor_id AND turma_id = :turma_id AND disciplina_id = :disciplina_id AND ano_lectivo = :ano_lectivo');
$db->bind(':professor_id', $professor_id);
$db->bind(':turma_id', $turma_id);
$db->bind(':disciplina_id', $disciplina_id);
$db->bind(':ano_lectivo', $ano_lectivo);

if (!$db->single()) {
    die('Acesso negado.');
}

// Buscar informações
$db->query('SELECT nome, classe, periodo FROM turmas WHERE id = :id');
$db->bind(':id', $turma_id);
$turma = $db->single();

$db->query('SELECT nome FROM disciplinas WHERE id = :id');
$db->bind(':id', $disciplina_id);
$disciplina = $db->single();

$db->query('SELECT nome_completo FROM professores WHERE id = :id');
$db->bind(':id', $professor_id);
$professor = $db->single();

// Buscar alunos e notas
$db->query('
    SELECT a.numero_aluno, a.nome_completo,
           n.ac1, n.ac2, n.ac3, n.apt, n.media_acs, n.nota_frequencia
    FROM alunos a
    LEFT JOIN notas n ON a.id = n.aluno_id AND n.disciplina_id = :disciplina_id 
                      AND n.trimestre = :trimestre AND n.ano_lectivo = :ano_lectivo
    WHERE a.turma_id = :turma_id AND a.ativo = 1
    ORDER BY a.numero_aluno ASC
');
$db->bind(':turma_id', $turma_id);
$db->bind(':disciplina_id', $disciplina_id);
$db->bind(':trimestre', $trimestre);
$db->bind(':ano_lectivo', $ano_lectivo);
$alunos = $db->resultset();

// Calcular estatísticas
$total_alunos = count($alunos);
$aprovados = 0;
$exames = 0;
$reprovados = 0;
$soma_notas = 0;
$alunos_com_notas = 0;

foreach ($alunos as $aluno) {
    if ($aluno['nota_frequencia']) {
        $soma_notas += $aluno['nota_frequencia'];
        $alunos_com_notas++;
        
        if ($aluno['nota_frequencia'] >= 10) {
            $aprovados++;
        } elseif ($aluno['nota_frequencia'] >= 7) {
            $exames++;
        } else {
            $reprovados++;
        }
    }
}

$media_turma = $alunos_com_notas > 0 ? round($soma_notas / $alunos_com_notas, 1) : 0;

// Definir se é para impressão
$print_mode = $formato === 'print';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pauta de Classe - <?php echo htmlspecialchars($turma['nome']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        @media print {
            .no-print { display: none !important; }
            body { font-size: 12px; }
            .table { font-size: 11px; }
            .page-break { page-break-before: always; }
        }
        
        .header-logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .pauta-header {
            border: 2px solid #000;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .table-pauta {
            border: 2px solid #000;
        }
        
        .table-pauta th,
        .table-pauta td {
            border: 1px solid #000 !important;
            text-align: center;
            vertical-align: middle;
        }
        
        .assinatura {
            margin-top: 50px;
            text-align: center;
        }
        
        .assinatura-linha {
            border-bottom: 1px solid #000;
            width: 300px;
            margin: 20px auto;
        }
    </style>
    
    <?php if ($print_mode): ?>
        <script>
            window.onload = function() {
                window.print();
            }
        </script>
    <?php endif; ?>
</head>
<body>
    <div class="container-fluid">
        <?php if (!$print_mode): ?>
            <div class="no-print mb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h4>Pauta de Classe</h4>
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
        <?php endif; ?>

       
        <div class="header-logo">
            <h3>REPÚBLICA DE MOÇAMBIQUE</h3>
            <h4>MINISTÉRIO DA EDUCAÇÃO E DESENVOLVIMENTO HUMANO</h4>
            <h5>ESCOLA SECUNDÁRIA SAMORA MOISÉS MACHEL</h5>
            <p><strong>Beira - Moçambique</strong></p>
        </div>

        <div class="pauta-header">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Turma:</strong> <?php echo htmlspecialchars($turma['nome']); ?></p>
                    <p><strong>Classe:</strong> <?php echo $turma['classe']; ?>ª</p>
                    <p><strong>Período:</strong> <?php echo htmlspecialchars($turma['periodo']); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Disciplina:</strong> <?php echo htmlspecialchars($disciplina['nome']); ?></p>
                    <p><strong>Trimestre:</strong> <?php echo $trimestre; ?>º</p>
                    <p><strong>Ano Letivo:</strong> <?php echo $ano_lectivo; ?></p>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <p><strong>Professor:</strong> <?php echo htmlspecialchars($professor['nome_completo']); ?></p>
                    <p><strong>Data:</strong> <?php echo format_date(date('Y-m-d')); ?></p>
                </div>
            </div>
        </div>

         
        <table class="table table-pauta table-bordered">
            <thead class="table-dark">
                <tr>
                    <th rowspan="2">Nº</th>
                    <th rowspan="2">NOME DO ALUNO</th>
                    <th colspan="3">AVALIAÇÕES CONTÍNUAS</th>
                    <th rowspan="2">MÉDIA<br>ACs</th>
                    <th rowspan="2">APT</th>
                    <th rowspan="2">NOTA<br>FREQ.</th>
                    <th rowspan="2">SITUAÇÃO</th>
                </tr>
                <tr>
                    <th>1ª AC</th>
                    <th>2ª AC</th>
                    <th>3ª AC</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($alunos as $aluno): ?>
                    <tr>
                        <td><strong><?php echo $aluno['numero_aluno']; ?></strong></td>
                        <td style="text-align: left; padding-left: 10px;">
                            <?php echo htmlspecialchars($aluno['nome_completo']); ?>
                        </td>
                        <td><?php echo $aluno['ac1'] ? number_format($aluno['ac1'], 1) : '-'; ?></td>
                        <td><?php echo $aluno['ac2'] ? number_format($aluno['ac2'], 1) : '-'; ?></td>
                        <td><?php echo $aluno['ac3'] ? number_format($aluno['ac3'], 1) : '-'; ?></td>
                        <td><?php echo $aluno['media_acs'] ? number_format($aluno['media_acs'], 1) : '-'; ?></td>
                        <td><?php echo $aluno['apt'] ? number_format($aluno['apt'], 1) : '-'; ?></td>
                        <td>
                            <strong><?php echo $aluno['nota_frequencia'] ? number_format($aluno['nota_frequencia'], 1) : '-'; ?></strong>
                        </td>
                        <td>
                            <?php 
                            if ($aluno['nota_frequencia']) {
                                echo determinar_situacao($aluno['nota_frequencia']);
                            } else {
                                echo 'Incompleto';
                            }
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6>ESTATÍSTICAS DA TURMA</h6>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <td><strong>Total de Alunos:</strong></td>
                                <td><?php echo $total_alunos; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Aprovados:</strong></td>
                                <td><?php echo $aprovados; ?> (<?php echo $total_alunos > 0 ? round(($aprovados/$total_alunos)*100, 1) : 0; ?>%)</td>
                            </tr>
                            <tr>
                                <td><strong>Admitidos a Exame:</strong></td>
                                <td><?php echo $exames; ?> (<?php echo $total_alunos > 0 ? round(($exames/$total_alunos)*100, 1) : 0; ?>%)</td>
                            </tr>
                            <tr>
                                <td><strong>Reprovados:</strong></td>
                                <td><?php echo $reprovados; ?> (<?php echo $total_alunos > 0 ? round(($reprovados/$total_alunos)*100, 1) : 0; ?>%)</td>
                            </tr>
                            <tr>
                                <td><strong>Média da Turma:</strong></td>
                                <td><?php echo $media_turma; ?> valores</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6>LEGENDA</h6>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li><strong>AC:</strong> Avaliação Contínua</li>
                            <li><strong>APT:</strong> Avaliação Periódica Trimestral</li>
                            <li><strong>Média ACs:</strong> (AC1 + AC2 + AC3) ÷ 3</li>
                            <li><strong>Nota Freq.:</strong> (Média ACs + APT) ÷ 2</li>
                            <li><strong>Aprovado:</strong> Nota ≥ 10</li>
                            <li><strong>Admitido a Exame:</strong> Nota 7-9</li>
                            <li><strong>Reprovado:</strong> Nota < 7</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

      
        <div class="assinatura">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Professor:</strong></p>
                    <div class="assinatura-linha"></div>
                    <p><?php echo htmlspecialchars($professor['nome_completo']); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Director Pedagógico:</strong></p>
                    <div class="assinatura-linha"></div>
                    <p>_________________________</p>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-12">
                    <p><strong>Data:</strong> _____ / _____ / <?php echo $ano_lectivo; ?></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
