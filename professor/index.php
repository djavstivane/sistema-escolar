<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireProfessor();

$db = new Database();
$professor_id = $_SESSION['user_id'];

// Define o CSS personalizado ANTES de incluir o header


// Estatísticas do professor
$db->query('SELECT COUNT(DISTINCT turma_id) as total FROM professor_turma_disciplina WHERE professor_id = :professor_id AND ano_lectivo = :ano_lectivo');
$db->bind(':professor_id', $professor_id);
$db->bind(':ano_lectivo', get_current_year());
$total_turmas = $db->single()['total'];

$db->query('SELECT COUNT(DISTINCT disciplina_id) as total FROM professor_turma_disciplina WHERE professor_id = :professor_id AND ano_lectivo = :ano_lectivo');
$db->bind(':professor_id', $professor_id);
$db->bind(':ano_lectivo', get_current_year());
$total_disciplinas = $db->single()['total'];

$db->query('
    SELECT COUNT(DISTINCT a.id) as total 
    FROM alunos a 
    JOIN professor_turma_disciplina ptd ON a.turma_id = ptd.turma_id 
    WHERE ptd.professor_id = :professor_id AND ptd.ano_lectivo = :ano_lectivo AND a.ativo = 1
');
$db->bind(':professor_id', $professor_id);
$db->bind(':ano_lectivo', get_current_year());
$total_alunos = $db->single()['total'];

// Turmas do professor
$db->query('
    SELECT DISTINCT t.id, t.nome, t.classe, d.nome as disciplina, d.id as disciplina_id,
           COUNT(a.id) as total_alunos
    FROM professor_turma_disciplina ptd
    JOIN turmas t ON ptd.turma_id = t.id
    JOIN disciplinas d ON ptd.disciplina_id = d.id
    LEFT JOIN alunos a ON t.id = a.turma_id AND a.ativo = 1
    WHERE ptd.professor_id = :professor_id AND ptd.ano_lectivo = :ano_lectivo AND t.ativa = 1
    GROUP BY t.id, t.nome, t.classe, d.nome, d.id
    ORDER BY t.classe ASC, t.nome ASC, d.nome ASC
');
$db->bind(':professor_id', $professor_id);
$db->bind(':ano_lectivo', get_current_year());
$turmas_disciplinas = $db->resultset();

// Notas pendentes (alunos sem todas as notas lançadas)
$trimestre_atual = get_current_trimestre();
$db->query('
    SELECT COUNT(DISTINCT a.id) as total
    FROM alunos a
    JOIN professor_turma_disciplina ptd ON a.turma_id = ptd.turma_id
    LEFT JOIN notas n ON a.id = n.aluno_id AND n.disciplina_id = ptd.disciplina_id 
                      AND n.trimestre = :trimestre AND n.ano_lectivo = :ano_lectivo
    WHERE ptd.professor_id = :professor_id AND ptd.ano_lectivo = :ano_lectivo 
          AND a.ativo = 1 AND (n.id IS NULL OR n.ac1 IS NULL OR n.ac2 IS NULL OR n.ac3 IS NULL OR n.apt IS NULL)
');
$db->bind(':professor_id', $professor_id);
$db->bind(':trimestre', $trimestre_atual);
$db->bind(':ano_lectivo', get_current_year());
$notas_pendentes = $db->single()['total'];

$page_title = 'Dashboard do Professor';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">Dashboard do Professor</h1>
                    <p class="text-muted">Bem-vindo, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
                </div>
                <div class="text-end">
                    <small class="text-muted">
                        <i class="bi bi-calendar3 me-1"></i>
                        <?php echo format_date(date('Y-m-d')); ?> | <?php echo $trimestre_atual; ?>º Trimestre
                    </small>
                </div>
            </div>
        </div>
    </div>

      
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card bg-primary text-white">
                <div class="dashboard-icon">
                    <i class="bi bi-people"></i>
                </div>
                <div class="stat-number"><?php echo $total_turmas; ?></div>
                <div class="stat-label text-white-50">Turmas Atribuídas</div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card bg-success text-white">
                <div class="dashboard-icon">
                    <i class="bi bi-book"></i>
                </div>
                <div class="stat-number"><?php echo $total_disciplinas; ?></div>
                <div class="stat-label text-white-50">Disciplinas</div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card bg-info text-white">
                <div class="dashboard-icon">
                    <i class="bi bi-person-lines-fill"></i>
                </div>
                <div class="stat-number"><?php echo $total_alunos; ?></div>
                <div class="stat-label text-white-50">Total de Alunos</div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card bg-warning text-white">
                <div class="dashboard-icon">
                    <i class="bi bi-clipboard-data"></i>
                </div>
                <div class="stat-number"><?php echo $notas_pendentes; ?></div>
                <div class="stat-label text-white-50">Notas Pendentes</div>
            </div>
        </div>
    </div>

      
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-lightning-charge me-2"></i>Ações Rápidas</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <a href="notas.php" class="btn btn-primary w-100">
                                <i class="bi bi-clipboard-data me-2"></i>
                                Lançar Notas
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <a href="turmas.php" class="btn btn-success w-100">
                                <i class="bi bi-people-fill me-2"></i>
                                Ver Minhas Turmas
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <a href="relatorios.php" class="btn btn-info w-100">
                                <i class="bi bi-file-earmark-text me-2"></i>
                                Gerar Relatórios
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

     <!-- Minhas Turmas e Disciplinas -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-mortarboard me-2"></i>Minhas Turmas e Disciplinas</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($turmas_disciplinas)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                            <h5 class="text-muted mt-3">Nenhuma turma atribuída</h5>
                            <p class="text-muted">Contacte o administrador para atribuir turmas e disciplinas.</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($turmas_disciplinas as $td): ?>
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card h-100 border-start border-primary border-4">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <div>
                                                    <h5 class="card-title mb-1"><?php echo htmlspecialchars($td['nome']); ?></h5>
                                                    <p class="text-muted mb-0"><?php echo htmlspecialchars($td['classe']); ?>ª Classe</p>
                                                </div>
                                                <span class="badge bg-primary"><?php echo $td['total_alunos']; ?> alunos</span>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <h6 class="text-primary">
                                                    <i class="bi bi-book me-1"></i>
                                                    <?php echo htmlspecialchars($td['disciplina']); ?>
                                                </h6>
                                            </div>

                                            <?php
                                            // Verificar progresso das notas para esta turma/disciplina
                                            $db->query('
                                                SELECT 
                                                    COUNT(a.id) as total_alunos,
                                                    COUNT(n.id) as alunos_com_notas,
                                                    COUNT(CASE WHEN n.ac1 IS NOT NULL AND n.ac2 IS NOT NULL AND n.ac3 IS NOT NULL AND n.apt IS NOT NULL THEN 1 END) as notas_completas
                                                FROM alunos a
                                                LEFT JOIN notas n ON a.id = n.aluno_id AND n.disciplina_id = :disciplina_id 
                                                                  AND n.trimestre = :trimestre AND n.ano_lectivo = :ano_lectivo
                                                WHERE a.turma_id = :turma_id AND a.ativo = 1
                                            ');
                                            $db->bind(':disciplina_id', $td['disciplina_id']);
                                            $db->bind(':turma_id', $td['id']);
                                            $db->bind(':trimestre', $trimestre_atual);
                                            $db->bind(':ano_lectivo', get_current_year());
                                            $progresso = $db->single();
                                            
                                            $percentual = $progresso['total_alunos'] > 0 ? 
                                                         round(($progresso['notas_completas'] / $progresso['total_alunos']) * 100) : 0;
                                            ?>

                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <small class="text-muted">Progresso das Notas</small>
                                                    <small class="text-muted"><?php echo $percentual; ?>%</small>
                                                </div>
                                                <div class="progress" style="height: 6px;">
                                                    <div class="progress-bar" role="progressbar" 
                                                         style="width: <?php echo $percentual; ?>%"
                                                         aria-valuenow="<?php echo $percentual; ?>" 
                                                         aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                                <small class="text-muted">
                                                    <?php echo $progresso['notas_completas']; ?> de <?php echo $progresso['total_alunos']; ?> completas
                                                </small>
                                            </div>
                                        </div>
                                        <div class="card-footer">
                                            <div class="btn-group w-100">
                                                <a href="notas.php?turma=<?php echo $td['id']; ?>&disciplina=<?php echo $td['disciplina_id']; ?>" 
                                                   class="btn btn-primary btn-sm">
                                                    <i class="bi bi-clipboard-data me-1"></i>Lançar Notas
                                                </a>
                                                <a href="turmas.php?id=<?php echo $td['id']; ?>" 
                                                   class="btn btn-outline-primary btn-sm">
                                                    <i class="bi bi-eye me-1"></i>Ver Alunos
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>


    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-info-circle me-2"></i>Sistema de Avaliação</h5>
                </div>
                <div class="card-body">
                    <h6>Como funciona o cálculo das notas:</h6>
                    <ol class="mb-3">
                        <li><strong>ACs (Avaliações Contínuas):</strong> 3 notas por trimestre</li>
                        <li><strong>Média das ACs:</strong> (AC1 + AC2 + AC3) ÷ 3</li>
                        <li><strong>APT:</strong> Avaliação Periódica Trimestral</li>
                        <li><strong>Nota de Frequência:</strong> (Média ACs + APT) ÷ 2</li>
                    </ol>
                    
                    <div class="alert alert-info">
                        <small>
                            <i class="bi bi-lightbulb me-1"></i>
                            <strong>Dica:</strong> O sistema calcula automaticamente as médias conforme você insere as notas.
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-award me-2"></i>Critérios de Aprovação</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="border rounded p-2 mb-2 bg-success text-white">
                                <strong>≥ 10</strong>
                            </div>
                            <small class="text-success">Aprovado</small>
                        </div>
                        <div class="col-4">
                            <div class="border rounded p-2 mb-2 bg-warning text-dark">
                                <strong>7-9</strong>
                            </div>
                            <small class="text-warning">Admitido a Exame</small>
                        </div>
                        <div class="col-4">
                            <div class="border rounded p-2 mb-2 bg-danger text-white">
                                <strong>&lt; 7</strong>
                            </div>
                            <small class="text-danger">Reprovado</small>
                        </div>
                    </div>
                    
                    <div class="alert alert-warning mt-3">
                        <small>
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            <strong>Importante:</strong> Todas as notas devem estar entre 0 e 20 valores.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>