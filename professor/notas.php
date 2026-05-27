<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireProfessor();

$db = new Database();
$professor_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Filtros
$turma_id = $_GET['turma'] ?? '';
$disciplina_id = $_GET['disciplina'] ?? '';
$trimestre = $_GET['trimestre'] ?? get_current_trimestre();
$ano_lectivo = get_current_year();

// Processar salvamento de notas
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['salvar_notas'])) {
    $notas_data = $_POST['notas'] ?? [];
    $errors = [];
    $success_count = 0;
    
    foreach ($notas_data as $aluno_id => $notas) {
        $ac1 = !empty($notas['ac1']) ? floatval($notas['ac1']) : null;
        $ac2 = !empty($notas['ac2']) ? floatval($notas['ac2']) : null;
        $ac3 = !empty($notas['ac3']) ? floatval($notas['ac3']) : null;
        $apt = !empty($notas['apt']) ? floatval($notas['apt']) : null;
        
        // Validar notas (0-20)
        foreach (['ac1' => $ac1, 'ac2' => $ac2, 'ac3' => $ac3, 'apt' => $apt] as $tipo => $valor) {
            if ($valor !== null && ($valor < 0 || $valor > 20)) {
                $errors[] = "Nota $tipo do aluno ID $aluno_id deve estar entre 0 e 20.";
                continue 2;
            }
        }
        
        // Verificar se já existe registro
        $db->query('SELECT id FROM notas WHERE aluno_id = :aluno_id AND disciplina_id = :disciplina_id AND trimestre = :trimestre AND ano_lectivo = :ano_lectivo');
        $db->bind(':aluno_id', $aluno_id);
        $db->bind(':disciplina_id', $disciplina_id);
        $db->bind(':trimestre', $trimestre);
        $db->bind(':ano_lectivo', $ano_lectivo);
        $existing = $db->single();
        
        if ($existing) {
            // Atualizar
            $db->query('UPDATE notas SET ac1 = :ac1, ac2 = :ac2, ac3 = :ac3, apt = :apt WHERE id = :id');
            $db->bind(':ac1', $ac1);
            $db->bind(':ac2', $ac2);
            $db->bind(':ac3', $ac3);
            $db->bind(':apt', $apt);
            $db->bind(':id', $existing['id']);
        } else {
            // Inserir
            $db->query('INSERT INTO notas (aluno_id, disciplina_id, professor_id, turma_id, trimestre, ac1, ac2, ac3, apt, ano_lectivo) 
                       VALUES (:aluno_id, :disciplina_id, :professor_id, :turma_id, :trimestre, :ac1, :ac2, :ac3, :apt, :ano_lectivo)');
            $db->bind(':aluno_id', $aluno_id);
            $db->bind(':disciplina_id', $disciplina_id);
            $db->bind(':professor_id', $professor_id);
            $db->bind(':turma_id', $turma_id);
            $db->bind(':trimestre', $trimestre);
            $db->bind(':ac1', $ac1);
            $db->bind(':ac2', $ac2);
            $db->bind(':ac3', $ac3);
            $db->bind(':apt', $apt);
            $db->bind(':ano_lectivo', $ano_lectivo);
        }
        
        if ($db->execute()) {
            $success_count++;
        } else {
            $errors[] = "Erro ao salvar notas do aluno ID $aluno_id.";
        }
    }
    
    if (empty($errors)) {
        $message = "Notas salvas com sucesso! ($success_count registros atualizados)";
        $message_type = 'success';
    } else {
        $message = "Alguns erros ocorreram: " . implode(', ', $errors);
        $message_type = 'danger';
    }
}

// Buscar turmas do professor
$db->query('
    SELECT DISTINCT t.id, t.nome, t.classe 
    FROM professor_turma_disciplina ptd 
    JOIN turmas t ON ptd.turma_id = t.id 
    WHERE ptd.professor_id = :professor_id AND ptd.ano_lectivo = :ano_lectivo AND t.ativa = 1 
    ORDER BY t.classe ASC, t.nome ASC
');
$db->bind(':professor_id', $professor_id);
$db->bind(':ano_lectivo', $ano_lectivo);
$turmas_professor = $db->resultset();

// Buscar disciplinas do professor para a turma selecionada
$disciplinas_professor = [];
if ($turma_id) {
    $db->query('
        SELECT DISTINCT d.id, d.nome 
        FROM professor_turma_disciplina ptd 
        JOIN disciplinas d ON ptd.disciplina_id = d.id 
        WHERE ptd.professor_id = :professor_id AND ptd.turma_id = :turma_id AND ptd.ano_lectivo = :ano_lectivo 
        ORDER BY d.nome ASC
    ');
    $db->bind(':professor_id', $professor_id);
    $db->bind(':turma_id', $turma_id);
    $db->bind(':ano_lectivo', $ano_lectivo);
    $disciplinas_professor = $db->resultset();
}

// Buscar alunos e notas se turma e disciplina estiverem selecionadas
$alunos_notas = [];
$turma_info = null;
$disciplina_info = null;

if ($turma_id && $disciplina_id) {
    // Verificar se professor tem acesso a esta turma/disciplina
    $db->query('SELECT 1 FROM professor_turma_disciplina WHERE professor_id = :professor_id AND turma_id = :turma_id AND disciplina_id = :disciplina_id AND ano_lectivo = :ano_lectivo');
    $db->bind(':professor_id', $professor_id);
    $db->bind(':turma_id', $turma_id);
    $db->bind(':disciplina_id', $disciplina_id);
    $db->bind(':ano_lectivo', $ano_lectivo);
    
    if (!$db->single()) {
        header('Location: notas.php');
        exit();
    }
    
    // Buscar informações da turma e disciplina
    $db->query('SELECT nome, classe FROM turmas WHERE id = :id');
    $db->bind(':id', $turma_id);
    $turma_info = $db->single();
    
    $db->query('SELECT nome FROM disciplinas WHERE id = :id');
    $db->bind(':id', $disciplina_id);
    $disciplina_info = $db->single();
    
    // Buscar alunos com suas notas
    $db->query('
        SELECT a.id, a.numero_aluno, a.nome_completo,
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
    $alunos_notas = $db->resultset();
}

$page_title = 'Lançamento de Notas';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">Lançamento de Notas</h1>
                    <p class="text-muted">
                        <?php if ($turma_info && $disciplina_info): ?>
                            <?php echo htmlspecialchars($turma_info['nome']); ?> - <?php echo htmlspecialchars($disciplina_info['nome']); ?> | <?php echo $trimestre; ?>º Trimestre
                        <?php else: ?>
                            Selecione a turma e disciplina para lançar as notas
                        <?php endif; ?>
                    </p>
                </div>
                <?php if ($turma_info && $disciplina_info): ?>
                    <div>
                        <button type="button" class="btn btn-success" onclick="salvarTodasNotas()">
                            <i class="bi bi-check-lg me-2"></i>Salvar Todas as Notas
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Filtros -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-funnel me-2"></i>Filtros</h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3" id="filtroForm">
                        <div class="col-md-4">
                            <label for="turma" class="form-label">Turma</label>
                            <select class="form-select" id="turma" name="turma" onchange="handleTurmaChange()">
                                <option value="">Selecione a turma...</option>
                                <?php foreach ($turmas_professor as $turma): ?>
                                    <option value="<?php echo $turma['id']; ?>" 
                                            <?php echo $turma_id == $turma['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($turma['nome']); ?> - <?php echo $turma['classe']; ?>ª Classe
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="disciplina" class="form-label">Disciplina</label>
                            <select class="form-select" id="disciplina" name="disciplina" 
                                    <?php echo empty($disciplinas_professor) ? 'disabled' : ''; ?>
                                    onchange="this.form.submit()">
                                <option value="">Selecione a disciplina...</option>
                                <?php foreach ($disciplinas_professor as $disciplina): ?>
                                    <option value="<?php echo $disciplina['id']; ?>" 
                                            <?php echo $disciplina_id == $disciplina['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($disciplina['nome']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="trimestre" class="form-label">Trimestre</label>
                            <select class="form-select" id="trimestre" name="trimestre" onchange="this.form.submit()">
                                <option value="1" <?php echo $trimestre == 1 ? 'selected' : ''; ?>>1º Trimestre</option>
                                <option value="2" <?php echo $trimestre == 2 ? 'selected' : ''; ?>>2º Trimestre</option>
                                <option value="3" <?php echo $trimestre == 3 ? 'selected' : ''; ?>>3º Trimestre</option>
                            </select>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php if ($turma_info && $disciplina_info && !empty($alunos_notas)): ?>
        <!-- Tabela de Notas -->
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-clipboard-data me-2"></i>Notas dos Alunos</h5>
            </div>
            <div class="card-body">
                <form method="POST" id="notasForm">
                    <input type="hidden" name="salvar_notas" value="1">
                    
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th rowspan="2" class="align-middle">Nº</th>
                                    <th rowspan="2" class="align-middle">Nome do Aluno</th>
                                    <th colspan="3" class="text-center">Avaliações Contínuas</th>
                                    <th rowspan="2" class="align-middle">Média ACs</th>
                                    <th rowspan="2" class="align-middle">APT</th>
                                    <th rowspan="2" class="align-middle">Nota Freq.</th>
                                    <th rowspan="2" class="align-middle">Situação</th>
                                </tr>
                                <tr>
                                    <th class="text-center">1ª AC</th>
                                    <th class="text-center">2ª AC</th>
                                    <th class="text-center">3ª AC</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($alunos_notas as $aluno): ?>
                                    <tr>
                                        <td class="text-center">
                                            <strong><?php echo $aluno['numero_aluno']; ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($aluno['nome_completo']); ?></td>
                                        
                                        <!-- ACs -->
                                        <td>
                                            <input type="number" class="form-control nota-input ac1" 
                                                   name="notas[<?php echo $aluno['id']; ?>][ac1]"
                                                   value="<?php echo $aluno['ac1'] ?? ''; ?>"
                                                   min="0" max="20" step="0.1" 
                                                   data-aluno="<?php echo $aluno['id']; ?>">
                                        </td>
                                        <td>
                                            <input type="number" class="form-control nota-input ac2" 
                                                   name="notas[<?php echo $aluno['id']; ?>][ac2]"
                                                   value="<?php echo $aluno['ac2'] ?? ''; ?>"
                                                   min="0" max="20" step="0.1" 
                                                   data-aluno="<?php echo $aluno['id']; ?>">
                                        </td>
                                        <td>
                                            <input type="number" class="form-control nota-input ac3" 
                                                   name="notas[<?php echo $aluno['id']; ?>][ac3]"
                                                   value="<?php echo $aluno['ac3'] ?? ''; ?>"
                                                   min="0" max="20" step="0.1" 
                                                   data-aluno="<?php echo $aluno['id']; ?>">
                                        </td>
                                        
                                        <!-- Média ACs (calculada automaticamente) -->
                                        <td class="text-center">
                                            <span class="media-acs nota-calculada" data-aluno="<?php echo $aluno['id']; ?>">
                                                <?php echo $aluno['media_acs'] ? number_format($aluno['media_acs'], 1) : '-'; ?>
                                            </span>
                                        </td>
                                        
                                        <!-- APT -->
                                        <td>
                                            <input type="number" class="form-control nota-input apt" 
                                                   name="notas[<?php echo $aluno['id']; ?>][apt]"
                                                   value="<?php echo $aluno['apt'] ?? ''; ?>"
                                                   min="0" max="20" step="0.1" 
                                                   data-aluno="<?php echo $aluno['id']; ?>">
                                        </td>
                                        
                                        <!-- Nota de Frequência (calculada automaticamente) -->
                                        <td class="text-center">
                                            <span class="nota-frequencia nota-calculada" data-aluno="<?php echo $aluno['id']; ?>">
                                                <?php echo $aluno['nota_frequencia'] ? number_format($aluno['nota_frequencia'], 1) : '-'; ?>
                                            </span>
                                        </td>
                                        
                                        <!-- Situação -->
                                        <td class="text-center">
                                            <span class="situacao" data-aluno="<?php echo $aluno['id']; ?>">
                                                <?php 
                                                if ($aluno['nota_frequencia']) {
                                                    echo determinar_situacao($aluno['nota_frequencia']);
                                                } else {
                                                    echo 'Incompleto';
                                                }
                                                ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="bi bi-check-lg me-2"></i>Salvar Todas as Notas
                        </button>
                        <button type="button" class="btn btn-secondary btn-lg ms-2" onclick="limparFormulario()">
                            <i class="bi bi-arrow-clockwise me-2"></i>Limpar
                        </button>
                    </div>
                </form>
            </div>
        </div>

    <?php elseif ($turma_info && $disciplina_info && empty($alunos_notas)): ?>
        <!-- Nenhum aluno encontrado -->
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="bi bi-person-x text-muted" style="font-size: 4rem;"></i>
                <h5 class="text-muted mt-3">Nenhum aluno encontrado</h5>
                <p class="text-muted">Esta turma não possui alunos matriculados ou você não tem acesso a ela.</p>
            </div>
        </div>

    <?php else: ?>
        <!-- Mensagem inicial -->
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="bi bi-clipboard-data text-muted" style="font-size: 4rem;"></i>
                <h5 class="text-muted mt-3">Selecione a Turma e Disciplina</h5>
                <p class="text-muted">Use os filtros acima para selecionar a turma e disciplina onde deseja lançar as notas.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function handleTurmaChange() {
    // Limpar a disciplina selecionada quando mudar a turma
    document.getElementById('disciplina').value = '';
    document.getElementById('filtroForm').submit();
}

function salvarTodasNotas() {
    if (validarFormularioNotas()) {
        document.getElementById('notasForm').submit();
    }
}

function limparFormulario() {
    if (confirm('Tem certeza que deseja limpar todas as notas não salvas?')) {
        document.querySelectorAll('.nota-input').forEach(input => {
            input.value = '';
        });
        document.querySelectorAll('.nota-calculada').forEach(span => {
            span.textContent = '-';
        });
        document.querySelectorAll('.situacao').forEach(span => {
            span.textContent = 'Incompleto';
            span.className = 'situacao situacao-incompleto';
        });
    }
}

// Aplicar cálculos automáticos quando as notas mudarem
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.nota-input').forEach(input => {
        input.addEventListener('input', function() {
            calcularMedias(this);
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>