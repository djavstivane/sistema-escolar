<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAdmin();

$db = new Database();
$message = '';
$message_type = '';
$turma_id = $_GET['id'] ?? 0;

// Processar ações
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'delete_nota') {
        $nota_id = clean_input($_POST['nota_id']);
        
        $db->query('DELETE FROM notas WHERE id = :id');
        $db->bind(':id', $nota_id);
        
        if ($db->execute()) {
            $message = 'Nota excluída com sucesso!';
            $message_type = 'success';
        } else {
            $message = 'Erro ao excluir nota.';
            $message_type = 'danger';
        }
    } elseif ($action == 'edit_nota') {
        $nota_id = clean_input($_POST['nota_id']);
        $ac1 = !empty($_POST['ac1']) ? floatval($_POST['ac1']) : null;
        $ac2 = !empty($_POST['ac2']) ? floatval($_POST['ac2']) : null;
        $ac3 = !empty($_POST['ac3']) ? floatval($_POST['ac3']) : null;
        $apt = !empty($_POST['apt']) ? floatval($_POST['apt']) : null;
        
        // Validar notas
        $valid = true;
        foreach ([$ac1, $ac2, $ac3, $apt] as $nota) {
            if ($nota !== null && ($nota < 0 || $nota > 20)) {
                $message = 'As notas devem estar entre 0 e 20.';
                $message_type = 'danger';
                $valid = false;
                break;
            }
        }
        
        if ($valid) {
            $db->query('UPDATE notas SET ac1 = :ac1, ac2 = :ac2, ac3 = :ac3, apt = :apt WHERE id = :id');
            $db->bind(':ac1', $ac1);
            $db->bind(':ac2', $ac2);
            $db->bind(':ac3', $ac3);
            $db->bind(':apt', $apt);
            $db->bind(':id', $nota_id);
            
            if ($db->execute()) {
                $message = 'Nota atualizada com sucesso!';
                $message_type = 'success';
            } else {
                $message = 'Erro ao atualizar nota.';
                $message_type = 'danger';
            }
        }
    } elseif ($action == 'remove_professor') {
        $atribuicao_id = clean_input($_POST['atribuicao_id']);
        
        $db->query('DELETE FROM professor_turma_disciplina WHERE id = :id');
        $db->bind(':id', $atribuicao_id);
        
        if ($db->execute()) {
            $message = 'Professor removido com sucesso!';
            $message_type = 'success';
        } else {
            $message = 'Erro ao remover professor.';
            $message_type = 'danger';
        }
    }
}

// Buscar informações da turma
$db->query('SELECT * FROM turmas WHERE id = :id AND ativa = 1');
$db->bind(':id', $turma_id);
$turma = $db->single();

if (!$turma) {
    header('Location: turmas.php');
    exit();
}

// Buscar alunos da turma
$db->query('SELECT * FROM alunos WHERE turma_id = :turma_id AND ativo = 1 ORDER BY numero_aluno ASC');
$db->bind(':turma_id', $turma_id);
$alunos = $db->resultset();

// CORREÇÃO: Buscar professores atribuídos sem filtrar por ano letivo específico
$db->query('
    SELECT ptd.id as atribuicao_id, p.nome_completo as professor, d.nome as disciplina, d.id as disciplina_id
    FROM professor_turma_disciplina ptd
    JOIN professores p ON ptd.professor_id = p.id
    JOIN disciplinas d ON ptd.disciplina_id = d.id
    WHERE ptd.turma_id = :turma_id
    ORDER BY d.nome ASC
');
$db->bind(':turma_id', $turma_id);
$professores_atribuidos = $db->resultset();

// Estatísticas da turma
$db->query('SELECT COUNT(*) as total FROM alunos WHERE turma_id = :turma_id AND ativo = 1');
$db->bind(':turma_id', $turma_id);
$stats_alunos = $db->single()['total'];

// CORREÇÃO: Buscar professores sem filtrar por ano letivo específico
$db->query('SELECT COUNT(DISTINCT professor_id) as total FROM professor_turma_disciplina WHERE turma_id = :turma_id');
$db->bind(':turma_id', $turma_id);
$result_prof = $db->single();
$stats_professores = $result_prof ? $result_prof['total'] : 0;

// CORREÇÃO: Buscar disciplinas sem filtrar por ano letivo específico
$db->query('SELECT COUNT(DISTINCT disciplina_id) as total FROM professor_turma_disciplina WHERE turma_id = :turma_id');
$db->bind(':turma_id', $turma_id);
$result_disc = $db->single();
$stats_disciplinas = $result_disc ? $result_disc['total'] : 0;

$page_title = 'Detalhes da Turma - ' . $turma['nome'];
include '../includes/header.php';
?>

<div class="container-fluid">
    <!-- Cabeçalho -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <a href="turmas.php" class="text-decoration-none text-muted mb-2 d-inline-block">
                        <i class="bi bi-arrow-left me-1"></i>Voltar às Turmas
                    </a>
                    <h1 class="h3 mb-0"><?php echo htmlspecialchars($turma['nome']); ?></h1>
                    <p class="text-muted">
                        <?php echo $turma['classe']; ?>ª Classe - Período: <?php echo htmlspecialchars($turma['periodo']); ?> - Ano Letivo: <?php echo $turma['ano_lectivo']; ?>
                    </p>
                </div>
                <div>
                    <a href="alunos.php?turma=<?php echo $turma_id; ?>" class="btn btn-primary">
                        <i class="bi bi-person-plus me-2"></i>Adicionar Aluno
                    </a>
                </div>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Estatísticas -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-primary">
                <div class="card-body text-center">
                    <i class="bi bi-people-fill text-primary" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0"><?php echo $stats_alunos; ?></h3>
                    <p class="text-muted mb-0">Alunos Matriculados</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-success">
                <div class="card-body text-center">
                    <i class="bi bi-person-badge text-success" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0"><?php echo $stats_professores; ?></h3>
                    <p class="text-muted mb-0">Professores</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-info">
                <div class="card-body text-center">
                    <i class="bi bi-book text-info" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0"><?php echo $stats_disciplinas; ?></h3>
                    <p class="text-muted mb-0">Disciplinas</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs de Navegação -->
    <ul class="nav nav-tabs mb-4" id="turmaTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="alunos-tab" data-bs-toggle="tab" data-bs-target="#alunos" type="button">
                <i class="bi bi-people me-2"></i>Alunos
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="professores-tab" data-bs-toggle="tab" data-bs-target="#professores" type="button">
                <i class="bi bi-person-badge me-2"></i>Professores
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="notas-tab" data-bs-toggle="tab" data-bs-target="#notas" type="button">
                <i class="bi bi-clipboard-data me-2"></i>Notas
            </button>
        </li>
    </ul>

    <!-- Conteúdo das Tabs -->
    <div class="tab-content" id="turmaTabsContent">
        <!-- Tab Alunos -->
        <div class="tab-pane fade show active" id="alunos">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-people me-2"></i>Lista de Alunos</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($alunos)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-person-x text-muted" style="font-size: 3rem;"></i>
                            <h5 class="text-muted mt-3">Nenhum aluno matriculado</h5>
                            <p class="text-muted">Esta turma ainda não possui alunos.</p>
                            <a href="alunos.php?turma=<?php echo $turma_id; ?>" class="btn btn-primary">
                                <i class="bi bi-person-plus me-2"></i>Adicionar Aluno
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Nº</th>
                                        <th>Nome Completo</th>
                                        <th>Data de Nascimento</th>
                                        <th>Género</th>
                                        <th class="text-center">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($alunos as $aluno): ?>
                                        <tr>
                                            <td><strong><?php echo $aluno['numero_aluno']; ?></strong></td>
                                            <td><?php echo htmlspecialchars($aluno['nome_completo']); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($aluno['data_nascimento'])); ?></td>
                                            <td>
                                                <?php if ($aluno['genero'] == 'M'): ?>
                                                    <span class="badge bg-primary">Masculino</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Feminino</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <a href="alunos.php?edit=<?php echo $aluno['id']; ?>" class="btn btn-sm btn-outline-warning">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <button class="btn btn-sm btn-outline-info" onclick="verDetalhesAluno(<?php echo $aluno['id']; ?>)">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Tab Professores -->
        <div class="tab-pane fade" id="professores">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-person-badge me-2"></i>Professores e Disciplinas</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($professores_atribuidos)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-person-x-fill text-muted" style="font-size: 3rem;"></i>
                            <h5 class="text-muted mt-3">Nenhum professor atribuído</h5>
                            <p class="text-muted">Esta turma ainda não possui professores atribuídos.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Professor</th>
                                        <th>Disciplina</th>
                                        <th class="text-center">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($professores_atribuidos as $atribuicao): ?>
                                        <tr>
                                            <td>
                                                <i class="bi bi-person-circle me-2"></i>
                                                <?php echo htmlspecialchars($atribuicao['professor']); ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?php echo htmlspecialchars($atribuicao['disciplina']); ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <a href="../professor/notas.php?turma=<?php echo $turma_id; ?>&disciplina=<?php echo $atribuicao['disciplina_id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary" title="Ver Notas">
                                                    <i class="bi bi-clipboard-data"></i> Notas
                                                </a>
                                                <button class="btn btn-sm btn-outline-danger" 
                                                        onclick="removerProfessor(<?php echo $atribuicao['atribuicao_id']; ?>, '<?php echo htmlspecialchars($atribuicao['professor']); ?>', '<?php echo htmlspecialchars($atribuicao['disciplina']); ?>')">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Tab Notas -->
        <div class="tab-pane fade" id="notas">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <h5 class="mb-0"><i class="bi bi-clipboard-data me-2"></i>Gestão de Notas</h5>
                        <div class="d-flex gap-2 mt-2 mt-md-0">
                            <select class="form-select form-select-sm" id="filtroDisciplina" onchange="filtrarNotas()" style="min-width: 180px;">
                                <option value="">Todas as Disciplinas</option>
                            </select>
                            <select class="form-select form-select-sm" id="filtroTrimestre" onchange="filtrarNotas()" style="min-width: 150px;">
                                <option value="">Todos os Trimestres</option>
                                <option value="1">1º Trimestre</option>
                                <option value="2">2º Trimestre</option>
                                <option value="3">3º Trimestre</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php
                    // CORREÇÃO: Buscar notas sem filtrar por ano letivo específico (mostra todas)
                    $db->query('
                        SELECT n.*, a.nome_completo as aluno, a.numero_aluno, d.nome as disciplina,
                               p.nome_completo as professor
                        FROM notas n
                        JOIN alunos a ON n.aluno_id = a.id
                        JOIN disciplinas d ON n.disciplina_id = d.id
                        JOIN professores p ON n.professor_id = p.id
                        WHERE n.turma_id = :turma_id
                        ORDER BY a.numero_aluno ASC, n.trimestre ASC, d.nome ASC
                    ');
                    $db->bind(':turma_id', $turma_id);
                    $notas = $db->resultset();
                    ?>

                    <?php if (empty($notas)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-clipboard-x text-muted" style="font-size: 3rem;"></i>
                            <h5 class="text-muted mt-3">Nenhuma nota lançada</h5>
                            <p class="text-muted">Ainda não há notas registradas para esta turma.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm" id="tabelaNotas">
                                <thead class="table-light">
                                    <tr>
                                        <th>Nº</th>
                                        <th>Aluno</th>
                                        <th>Disciplina</th>
                                        <th>Trimestre</th>
                                        <th>AC1</th>
                                        <th>AC2</th>
                                        <th>AC3</th>
                                        <th>Média ACs</th>
                                        <th>APT</th>
                                        <th>Nota Final</th>
                                        <th>Professor</th>
                                        <th class="text-center">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $disciplinas_notas = [];
                                    foreach ($notas as $nota): 
                                        // Coletar disciplinas únicas para o filtro
                                        if (!in_array($nota['disciplina'], $disciplinas_notas)) {
                                            $disciplinas_notas[] = $nota['disciplina'];
                                        }
                                    ?>
                                        <tr data-trimestre="<?php echo $nota['trimestre']; ?>" data-disciplina="<?php echo htmlspecialchars($nota['disciplina']); ?>">
                                            <td><strong><?php echo $nota['numero_aluno']; ?></strong></td>
                                            <td><?php echo htmlspecialchars($nota['aluno']); ?></td>
                                            <td>
                                                <span class="badge bg-secondary">
                                                    <?php echo htmlspecialchars($nota['disciplina']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo $nota['trimestre']; ?>º Trim</td>
                                            <td><?php echo $nota['ac1'] !== null ? number_format($nota['ac1'], 1) : '-'; ?></td>
                                            <td><?php echo $nota['ac2'] !== null ? number_format($nota['ac2'], 1) : '-'; ?></td>
                                            <td><?php echo $nota['ac3'] !== null ? number_format($nota['ac3'], 1) : '-'; ?></td>
                                            <td><strong><?php echo $nota['media_acs'] !== null ? number_format($nota['media_acs'], 1) : '-'; ?></strong></td>
                                            <td><?php echo $nota['apt'] !== null ? number_format($nota['apt'], 1) : '-'; ?></td>
                                            <td>
                                                <strong class="text-primary">
                                                    <?php echo $nota['nota_frequencia'] !== null ? number_format($nota['nota_frequencia'], 1) : '-'; ?>
                                                </strong>
                                            </td>
                                            <td><small><?php echo htmlspecialchars($nota['professor']); ?></small></td>
                                            <td class="text-center">
                                                <button class="btn btn-sm btn-outline-warning" 
                                                        onclick='editarNota(<?php echo json_encode($nota); ?>)'>
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger" 
                                                        onclick="excluirNota(<?php echo $nota['id']; ?>, '<?php echo htmlspecialchars($nota['aluno']); ?>', '<?php echo htmlspecialchars($nota['disciplina']); ?>')">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Adicionar disciplinas ao filtro via JavaScript -->
                        <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            var disciplinas = <?php echo json_encode(array_unique($disciplinas_notas)); ?>;
                            var select = document.getElementById('filtroDisciplina');
                            disciplinas.forEach(function(disciplina) {
                                var option = document.createElement('option');
                                option.value = disciplina;
                                option.textContent = disciplina;
                                select.appendChild(option);
                            });
                        });
                        </script>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Editar Nota -->
<div class="modal fade" id="editarNotaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-pencil me-2"></i>Editar Nota
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit_nota">
                    <input type="hidden" name="nota_id" id="nota_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Aluno</label>
                        <input type="text" class="form-control" id="nota_aluno" readonly>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Disciplina / Trimestre</label>
                        <input type="text" class="form-control" id="nota_info" readonly>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-3">
                            <label for="edit_ac1" class="form-label">1ª AC</label>
                            <input type="number" class="form-control" id="edit_ac1" name="ac1" min="0" max="20" step="0.1">
                        </div>
                        <div class="col-md-3">
                            <label for="edit_ac2" class="form-label">2ª AC</label>
                            <input type="number" class="form-control" id="edit_ac2" name="ac2" min="0" max="20" step="0.1">
                        </div>
                        <div class="col-md-3">
                            <label for="edit_ac3" class="form-label">3ª AC</label>
                            <input type="number" class="form-control" id="edit_ac3" name="ac3" min="0" max="20" step="0.1">
                        </div>
                        <div class="col-md-3">
                            <label for="edit_apt" class="form-label">APT</label>
                            <input type="number" class="form-control" id="edit_apt" name="apt" min="0" max="20" step="0.1">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-check-lg me-2"></i>Atualizar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Forms ocultos para ações -->
<form method="POST" id="deleteNotaForm" style="display: none;">
    <input type="hidden" name="action" value="delete_nota">
    <input type="hidden" name="nota_id" id="delete_nota_id">
</form>

<form method="POST" id="removeProfessorForm" style="display: none;">
    <input type="hidden" name="action" value="remove_professor">
    <input type="hidden" name="atribuicao_id" id="remove_atribuicao_id">
</form>

<script>
function verDetalhesAluno(alunoId) {
    window.location.href = 'alunos.php?view=' + alunoId;
}

function editarNota(nota) {
    document.getElementById('nota_id').value = nota.id;
    document.getElementById('nota_aluno').value = nota.aluno;
    document.getElementById('nota_info').value = nota.disciplina + ' - ' + nota.trimestre + 'º Trimestre';
    document.getElementById('edit_ac1').value = nota.ac1 || '';
    document.getElementById('edit_ac2').value = nota.ac2 || '';
    document.getElementById('edit_ac3').value = nota.ac3 || '';
    document.getElementById('edit_apt').value = nota.apt || '';
    
    var modal = new bootstrap.Modal(document.getElementById('editarNotaModal'));
    modal.show();
}

function excluirNota(notaId, aluno, disciplina) {
    if (confirm(`Tem certeza que deseja excluir as notas de ${aluno} em ${disciplina}?`)) {
        document.getElementById('delete_nota_id').value = notaId;
        document.getElementById('deleteNotaForm').submit();
    }
}

function removerProfessor(atribuicaoId, professor, disciplina) {
    if (confirm(`Tem certeza que deseja remover ${professor} da disciplina ${disciplina}?`)) {
        document.getElementById('remove_atribuicao_id').value = atribuicaoId;
        document.getElementById('removeProfessorForm').submit();
    }
}

function filtrarNotas() {
    var trimestre = document.getElementById('filtroTrimestre').value;
    var disciplina = document.getElementById('filtroDisciplina').value;
    var linhas = document.querySelectorAll('#tabelaNotas tbody tr');
    
    linhas.forEach(function(linha) {
        var mostrarTrimestre = trimestre === '' || linha.getAttribute('data-trimestre') === trimestre;
        var mostrarDisciplina = disciplina === '' || linha.getAttribute('data-disciplina') === disciplina;
        
        if (mostrarTrimestre && mostrarDisciplina) {
            linha.style.display = '';
        } else {
            linha.style.display = 'none';
        }
    });
}
</script>

<?php include '../includes/footer.php'; ?>