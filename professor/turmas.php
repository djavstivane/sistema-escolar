<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireProfessor();

$db = new Database();
$professor_id = $_SESSION['user_id'];

// Se foi especificada uma turma específica
$turma_id = $_GET['id'] ?? '';

if ($turma_id) {
    // Buscar detalhes da turma específica
    $db->query('
        SELECT DISTINCT t.*, d.nome as disciplina, d.id as disciplina_id
        FROM professor_turma_disciplina ptd
        JOIN turmas t ON ptd.turma_id = t.id
        JOIN disciplinas d ON ptd.disciplina_id = d.id
        WHERE ptd.professor_id = :professor_id AND t.id = :turma_id 
              AND ptd.ano_lectivo = :ano_lectivo AND t.ativa = 1
    ');
    $db->bind(':professor_id', $professor_id);
    $db->bind(':turma_id', $turma_id);
    $db->bind(':ano_lectivo', get_current_year());
    $turma_detalhes = $db->resultset();
    
    if (empty($turma_detalhes)) {
        header('Location: turmas.php');
        exit();
    }
    
    // Buscar alunos da turma
    $db->query('
        SELECT a.*, 
               COUNT(DISTINCT ptd.disciplina_id) as total_disciplinas,
               COUNT(DISTINCT n.disciplina_id) as disciplinas_com_notas
        FROM alunos a
        JOIN professor_turma_disciplina ptd ON a.turma_id = ptd.turma_id
        LEFT JOIN notas n ON a.id = n.aluno_id AND n.professor_id = :professor_id 
                          AND n.trimestre = :trimestre AND n.ano_lectivo = :ano_lectivo
        WHERE a.turma_id = :turma_id AND ptd.professor_id = :professor_id 
              AND ptd.ano_lectivo = :ano_lectivo AND a.ativo = 1
        GROUP BY a.id
        ORDER BY a.numero_aluno ASC
    ');
    $db->bind(':professor_id', $professor_id);
    $db->bind(':turma_id', $turma_id);
    $db->bind(':trimestre', get_current_trimestre());
    $db->bind(':ano_lectivo', get_current_year());
    $alunos = $db->resultset();
    
} else {
    // Buscar todas as turmas do professor
    $db->query('
        SELECT DISTINCT t.id, t.nome, t.classe, t.periodo,
               COUNT(DISTINCT a.id) as total_alunos,
               COUNT(DISTINCT ptd.disciplina_id) as total_disciplinas
        FROM professor_turma_disciplina ptd
        JOIN turmas t ON ptd.turma_id = t.id
        LEFT JOIN alunos a ON t.id = a.turma_id AND a.ativo = 1
        WHERE ptd.professor_id = :professor_id AND ptd.ano_lectivo = :ano_lectivo AND t.ativa = 1
        GROUP BY t.id
        ORDER BY t.classe ASC, t.nome ASC
    ');
    $db->bind(':professor_id', $professor_id);
    $db->bind(':ano_lectivo', get_current_year());
    $turmas = $db->resultset();
}

$page_title = $turma_id ? 'Detalhes da Turma' : 'Minhas Turmas';
include '../includes/header.php';
?>

<div class="container-fluid">
    <?php if ($turma_id): ?>
         Detalhes de uma turma específica 
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="turmas.php">Minhas Turmas</a></li>
                                <li class="breadcrumb-item active"><?php echo htmlspecialchars($turma_detalhes[0]['nome']); ?></li>
                            </ol>
                        </nav>
                        <h1 class="h3 mb-0"><?php echo htmlspecialchars($turma_detalhes[0]['nome']); ?> - <?php echo $turma_detalhes[0]['classe']; ?>ª Classe</h1>
                        <p class="text-muted">Período: <?php echo htmlspecialchars($turma_detalhes[0]['periodo']); ?> | Ano Letivo: <?php echo $turma_detalhes[0]['ano_lectivo']; ?></p>
                    </div>
                    <div>
                        <a href="notas.php?turma=<?php echo $turma_id; ?>" class="btn btn-primary">
                            <i class="bi bi-clipboard-data me-2"></i>Lançar Notas
                        </a>
                    </div>
                </div>
            </div>
        </div>

    
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-book me-2"></i>Disciplinas que Leciona</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($turma_detalhes as $disciplina): ?>
                                <div class="col-md-4 mb-3">
                                    <div class="card bg-light">
                                        <div class="card-body text-center">
                                            <i class="bi bi-book text-primary" style="font-size: 2rem;"></i>
                                            <h6 class="mt-2"><?php echo htmlspecialchars($disciplina['disciplina']); ?></h6>
                                            <a href="notas.php?turma=<?php echo $turma_id; ?>&disciplina=<?php echo $disciplina['disciplina_id']; ?>" 
                                               class="btn btn-sm btn-primary">
                                                <i class="bi bi-clipboard-data me-1"></i>Lançar Notas
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-people me-2"></i>Alunos da Turma (<?php echo count($alunos); ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($alunos)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-person-x text-muted" style="font-size: 4rem;"></i>
                        <h5 class="text-muted mt-3">Nenhum aluno matriculado</h5>
                        <p class="text-muted">Esta turma ainda não possui alunos matriculados.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Nº</th>
                                    <th>Nome do Aluno</th>
                                    <th>Gênero</th>
                                    <th>Idade</th>
                                    <th>Progresso das Notas</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($alunos as $aluno): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $aluno['numero_aluno']; ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($aluno['nome_completo']); ?></td>
                                        <td>
                                            <i class="bi bi-<?php echo $aluno['genero'] == 'M' ? 'person' : 'person-dress'; ?> me-1"></i>
                                            <?php echo $aluno['genero'] == 'M' ? 'M' : 'F'; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            if ($aluno['data_nascimento']) {
                                                $idade = date_diff(date_create($aluno['data_nascimento']), date_create('today'))->y;
                                                echo $idade . ' anos';
                                            } else {
                                                echo 'N/A';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php
                                            $percentual = $aluno['total_disciplinas'] > 0 ? 
                                                         round(($aluno['disciplinas_com_notas'] / $aluno['total_disciplinas']) * 100) : 0;
                                            ?>
                                            <div class="d-flex align-items-center">
                                                <div class="progress me-2" style="width: 100px; height: 6px;">
                                                    <div class="progress-bar" role="progressbar" 
                                                         style="width: <?php echo $percentual; ?>%"></div>
                                                </div>
                                                <small class="text-muted"><?php echo $percentual; ?>%</small>
                                            </div>
                                        </td>
                                        <td>
                                            <a href="notas.php?turma=<?php echo $turma_id; ?>&aluno=<?php echo $aluno['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-clipboard-data me-1"></i>Ver Notas
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php else: ?>
        
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-0">Minhas Turmas</h1>
                        <p class="text-muted">Turmas e disciplinas atribuídas para o ano letivo <?php echo get_current_year(); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <?php if (empty($turmas)): ?>
                <div class="col-12">
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="bi bi-people-fill text-muted" style="font-size: 4rem;"></i>
                            <h5 class="text-muted mt-3">Nenhuma turma atribuída</h5>
                            <p class="text-muted">Contacte o administrador para atribuir turmas e disciplinas.</p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($turmas as $turma): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header bg-primary text-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><?php echo htmlspecialchars($turma['nome']); ?></h5>
                                    <span class="badge bg-light text-primary"><?php echo $turma['classe']; ?>ª Classe</span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row text-center mb-3">
                                    <div class="col-6">
                                        <div class="border-end">
                                            <h4 class="text-primary mb-0"><?php echo $turma['total_alunos']; ?></h4>
                                            <small class="text-muted">Alunos</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <h4 class="text-success mb-0"><?php echo $turma['total_disciplinas']; ?></h4>
                                        <small class="text-muted">Disciplinas</small>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <small class="text-muted">
                                        <i class="bi bi-clock me-1"></i>Período: <?php echo htmlspecialchars($turma['periodo']); ?>
                                    </small>
                                </div>

                                <?php
                                // Buscar disciplinas desta turma
                                $db->query('
                                    SELECT d.nome 
                                    FROM professor_turma_disciplina ptd 
                                    JOIN disciplinas d ON ptd.disciplina_id = d.id 
                                    WHERE ptd.professor_id = :professor_id AND ptd.turma_id = :turma_id 
                                          AND ptd.ano_lectivo = :ano_lectivo 
                                    ORDER BY d.nome
                                ');
                                $db->bind(':professor_id', $professor_id);
                                $db->bind(':turma_id', $turma['id']);
                                $db->bind(':ano_lectivo', get_current_year());
                                $disciplinas_turma = $db->resultset();
                                ?>
                                
                                <div class="mb-3">
                                    <h6 class="text-muted mb-2">Suas Disciplinas:</h6>
                                    <?php foreach (array_slice($disciplinas_turma, 0, 3) as $disc): ?>
                                        <span class="badge bg-light text-dark me-1 mb-1">
                                            <?php echo htmlspecialchars($disc['nome']); ?>
                                        </span>
                                    <?php endforeach; ?>
                                    <?php if (count($disciplinas_turma) > 3): ?>
                                        <span class="badge bg-secondary">+<?php echo count($disciplinas_turma) - 3; ?> mais</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="btn-group w-100">
                                    <a href="turmas.php?id=<?php echo $turma['id']; ?>" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-eye me-1"></i>Ver Detalhes
                                    </a>
                                    <a href="notas.php?turma=<?php echo $turma['id']; ?>" class="btn btn-primary btn-sm">
                                        <i class="bi bi-clipboard-data me-1"></i>Lançar Notas
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
