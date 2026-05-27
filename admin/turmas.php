<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAdmin();

$db = new Database();
$message = '';
$message_type = '';

// Processar ações
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add') {
        $nome = clean_input($_POST['nome']);
        $classe = clean_input($_POST['classe']);
        $ano_lectivo = clean_input($_POST['ano_lectivo']);
        $periodo = clean_input($_POST['periodo']);
        
        if (empty($nome) || empty($classe) || empty($ano_lectivo)) {
            $message = 'Por favor, preencha todos os campos obrigatórios.';
            $message_type = 'danger';
        } else {
            $db->query('SELECT id FROM turmas WHERE nome = :nome AND classe = :classe AND ano_lectivo = :ano_lectivo');
            $db->bind(':nome', $nome);
            $db->bind(':classe', $classe);
            $db->bind(':ano_lectivo', $ano_lectivo);
            
            if ($db->single()) {
                $message = 'Esta turma já existe para este ano letivo.';
                $message_type = 'danger';
            } else {
                $db->query('INSERT INTO turmas (nome, classe, ano_lectivo, periodo) VALUES (:nome, :classe, :ano_lectivo, :periodo)');
                $db->bind(':nome', $nome);
                $db->bind(':classe', $classe);
                $db->bind(':ano_lectivo', $ano_lectivo);
                $db->bind(':periodo', $periodo);
                
                if ($db->execute()) {
                    $message = 'Turma criada com sucesso!';
                    $message_type = 'success';
                } else {
                    $message = 'Erro ao criar turma.';
                    $message_type = 'danger';
                }
            }
        }
    } elseif ($action == 'edit') {
        $id = clean_input($_POST['id']);
        $nome = clean_input($_POST['nome']);
        $classe = clean_input($_POST['classe']);
        $periodo = clean_input($_POST['periodo']);
        
        if (empty($nome) || empty($classe)) {
            $message = 'Por favor, preencha todos os campos obrigatórios.';
            $message_type = 'danger';
        } else {
            $db->query('UPDATE turmas SET nome = :nome, classe = :classe, periodo = :periodo WHERE id = :id');
            $db->bind(':nome', $nome);
            $db->bind(':classe', $classe);
            $db->bind(':periodo', $periodo);
            $db->bind(':id', $id);
            
            if ($db->execute()) {
                $message = 'Turma atualizada com sucesso!';
                $message_type = 'success';
            } else {
                $message = 'Erro ao atualizar turma.';
                $message_type = 'danger';
            }
        }
    } elseif ($action == 'delete') {
        $id = clean_input($_POST['id']);
        
        // Verificar se há alunos na turma
        $db->query('SELECT COUNT(*) as total FROM alunos WHERE turma_id = :turma_id AND ativo = 1');
        $db->bind(':turma_id', $id);
        $result = $db->single();
        
        if ($result['total'] > 0) {
            $message = 'Não é possível excluir uma turma com alunos ativos. Remova ou transfira os alunos primeiro.';
            $message_type = 'danger';
        } else {
            $db->query('UPDATE turmas SET ativa = 0 WHERE id = :id');
            $db->bind(':id', $id);
            
            if ($db->execute()) {
                $message = 'Turma desativada com sucesso!';
                $message_type = 'success';
            } else {
                $message = 'Erro ao desativar turma.';
                $message_type = 'danger';
            }
        }
    } elseif ($action == 'assign_professor') {
        $professor_id = clean_input($_POST['professor_id']);
        $turma_id = clean_input($_POST['turma_id']);
        $disciplina_id = clean_input($_POST['disciplina_id']);
        $ano_lectivo = clean_input($_POST['ano_lectivo']);
        
        if (empty($professor_id) || empty($turma_id) || empty($disciplina_id)) {
            $message = 'Por favor, preencha todos os campos.';
            $message_type = 'danger';
        } else {
            $db->query('SELECT id FROM professor_turma_disciplina WHERE professor_id = :professor_id AND turma_id = :turma_id AND disciplina_id = :disciplina_id AND ano_lectivo = :ano_lectivo');
            $db->bind(':professor_id', $professor_id);
            $db->bind(':turma_id', $turma_id);
            $db->bind(':disciplina_id', $disciplina_id);
            $db->bind(':ano_lectivo', $ano_lectivo);
            
            if ($db->single()) {
                $message = 'Este professor já está atribuído a esta disciplina nesta turma.';
                $message_type = 'warning';
            } else {
                $db->query('INSERT INTO professor_turma_disciplina (professor_id, turma_id, disciplina_id, ano_lectivo) VALUES (:professor_id, :turma_id, :disciplina_id, :ano_lectivo)');
                $db->bind(':professor_id', $professor_id);
                $db->bind(':turma_id', $turma_id);
                $db->bind(':disciplina_id', $disciplina_id);
                $db->bind(':ano_lectivo', $ano_lectivo);
                
                if ($db->execute()) {
                    $message = 'Professor atribuído com sucesso!';
                    $message_type = 'success';
                } else {
                    $message = 'Erro ao atribuir professor.';
                    $message_type = 'danger';
                }
            }
        }
    } elseif ($action == 'remove_professor') {
        $id = clean_input($_POST['atribuicao_id']);
        
        $db->query('DELETE FROM professor_turma_disciplina WHERE id = :id');
        $db->bind(':id', $id);
        
        if ($db->execute()) {
            $message = 'Atribuição removida com sucesso!';
            $message_type = 'success';
        } else {
            $message = 'Erro ao remover atribuição.';
            $message_type = 'danger';
        }
    }
}

// Buscar turmas
$db->query('SELECT t.*, COUNT(a.id) as total_alunos FROM turmas t LEFT JOIN alunos a ON t.id = a.turma_id AND a.ativo = 1 WHERE t.ativa = 1 GROUP BY t.id ORDER BY t.classe ASC, t.nome ASC');
$turmas = $db->resultset();

// Buscar professores para atribuição
$db->query('SELECT id, nome_completo FROM professores WHERE ativo = 1 ORDER BY nome_completo ASC');
$professores = $db->resultset();

// Buscar disciplinas
$db->query('SELECT id, nome FROM disciplinas ORDER BY nome ASC');
$disciplinas = $db->resultset();

$page_title = 'Gestão de Turmas';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">Gestão de Turmas</h1>
                    <p class="text-muted">Criar turmas e atribuir professores</p>
                </div>
                <div>
                    <button class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#turmaModal">
                        <i class="bi bi-people-fill me-2"></i>Nova Turma
                    </button>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#atribuicaoModal">
                        <i class="bi bi-person-check me-2"></i>Atribuir Professor
                    </button>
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

    <div class="row">
        <?php if (empty($turmas)): ?>
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-people-fill text-muted" style="font-size: 4rem;"></i>
                        <h5 class="text-muted mt-3">Nenhuma turma criada</h5>
                        <p class="text-muted">Clique em "Nova Turma" para criar a primeira turma.</p>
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
                                    <?php
                                    // CORREÇÃO: Buscar professores sem filtrar por ano letivo específico
                                    // Mostra todos os professores atribuídos à turma
                                    $db->query('SELECT COUNT(DISTINCT professor_id) as total FROM professor_turma_disciplina WHERE turma_id = :turma_id');
                                    $db->bind(':turma_id', $turma['id']);
                                    $result_prof = $db->single();
                                    $total_professores = $result_prof ? $result_prof['total'] : 0;
                                    ?>
                                    <h4 class="text-success mb-0"><?php echo $total_professores; ?></h4>
                                    <small class="text-muted">Professores</small>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="bi bi-calendar3 me-1"></i>Ano Letivo: <?php echo $turma['ano_lectivo']; ?>
                                </small><br>
                                <small class="text-muted">
                                    <i class="bi bi-clock me-1"></i>Período: <?php echo htmlspecialchars($turma['periodo']); ?>
                                </small>
                            </div>
                            
                            <?php
                            // CORREÇÃO: Buscar disciplinas sem filtrar por ano letivo específico
                            $db->query('
                                SELECT d.nome as disciplina, p.nome_completo as professor 
                                FROM professor_turma_disciplina ptd 
                                JOIN disciplinas d ON ptd.disciplina_id = d.id 
                                JOIN professores p ON ptd.professor_id = p.id 
                                WHERE ptd.turma_id = :turma_id
                                ORDER BY d.nome
                            ');
                            $db->bind(':turma_id', $turma['id']);
                            $disciplinas_turma = $db->resultset();
                            ?>
                            
                            <?php if (!empty($disciplinas_turma)): ?>
                                <div class="mb-3">
                                    <h6 class="text-muted mb-2">Disciplinas:</h6>
                                    <?php foreach (array_slice($disciplinas_turma, 0, 3) as $disc): ?>
                                        <span class="badge bg-light text-dark me-1 mb-1">
                                            <?php echo htmlspecialchars($disc['disciplina']); ?>
                                        </span>
                                    <?php endforeach; ?>
                                    <?php if (count($disciplinas_turma) > 3): ?>
                                        <span class="badge bg-secondary">+<?php echo count($disciplinas_turma) - 3; ?> mais</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer">
                            <div class="btn-group w-100 mb-2">
                                <a href="turma_detalhes.php?id=<?php echo $turma['id']; ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-eye me-1"></i>Detalhes
                                </a>
                                <button class="btn btn-outline-warning btn-sm" onclick="editarTurma(<?php echo htmlspecialchars(json_encode($turma)); ?>)">
                                    <i class="bi bi-pencil me-1"></i>Editar
                                </button>
                                <button class="btn btn-outline-danger btn-sm" onclick="confirmarExclusao(<?php echo $turma['id']; ?>, '<?php echo htmlspecialchars($turma['nome']); ?>')">
                                    <i class="bi bi-trash me-1"></i>Excluir
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Nova Turma -->
<div class="modal fade" id="turmaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-people-fill me-2"></i>Nova Turma
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="nome" class="form-label">Nome da Turma *</label>
                            <input type="text" class="form-control" id="nome" name="nome" 
                                   placeholder="Ex: 10ª A, 11ª B" required>
                            <div class="invalid-feedback">Por favor, insira o nome da turma.</div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="classe" class="form-label">Classe *</label>
                            <select class="form-select" id="classe" name="classe" required>
                                <option value="">Selecione...</option>
                                <?php for ($i = 8; $i <= 12; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?>ª Classe</option>
                                <?php endfor; ?>
                            </select>
                            <div class="invalid-feedback">Selecione a classe.</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="ano_lectivo" class="form-label">Ano Letivo *</label>
                            <select class="form-select" id="ano_lectivo" name="ano_lectivo" required>
                                <option value="">Selecione...</option>
                                <?php 
                                $current_year = date('Y');
                                for ($i = $current_year - 1; $i <= $current_year + 1; $i++): 
                                ?>
                                    <option value="<?php echo $i; ?>" <?php echo $i == $current_year ? 'selected' : ''; ?>>
                                        <?php echo $i; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                            <div class="invalid-feedback">Selecione o ano letivo.</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="periodo" class="form-label">Período</label>
                            <select class="form-select" id="periodo" name="periodo">
                                <option value="Manhã" selected>Manhã</option>
                                <option value="Tarde">Tarde</option>
                                <option value="Noite">Noite</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-lg me-2"></i>Criar Turma
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Editar Turma -->
<div class="modal fade" id="editarTurmaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-pencil me-2"></i>Editar Turma
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="edit_nome" class="form-label">Nome da Turma *</label>
                            <input type="text" class="form-control" id="edit_nome" name="nome" required>
                            <div class="invalid-feedback">Por favor, insira o nome da turma.</div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="edit_classe" class="form-label">Classe *</label>
                            <select class="form-select" id="edit_classe" name="classe" required>
                                <?php for ($i = 8; $i <= 12; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?>ª Classe</option>
                                <?php endfor; ?>
                            </select>
                            <div class="invalid-feedback">Selecione a classe.</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_periodo" class="form-label">Período</label>
                        <select class="form-select" id="edit_periodo" name="periodo">
                            <option value="Manhã">Manhã</option>
                            <option value="Tarde">Tarde</option>
                            <option value="Noite">Noite</option>
                        </select>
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

<!-- Modal Atribuir Professor -->
<div class="modal fade" id="atribuicaoModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-person-check me-2"></i>Atribuir Professor
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="action" value="assign_professor">
                    
                    <div class="mb-3">
                        <label for="professor_id" class="form-label">Professor *</label>
                        <select class="form-select" id="professor_id" name="professor_id" required>
                            <option value="">Selecione o professor...</option>
                            <?php foreach ($professores as $professor): ?>
                                <option value="<?php echo $professor['id']; ?>">
                                    <?php echo htmlspecialchars($professor['nome_completo']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Selecione um professor.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="turma_id" class="form-label">Turma *</label>
                        <select class="form-select" id="turma_id" name="turma_id" required>
                            <option value="">Selecione a turma...</option>
                            <?php foreach ($turmas as $turma): ?>
                                <option value="<?php echo $turma['id']; ?>" data-ano="<?php echo $turma['ano_lectivo']; ?>">
                                    <?php echo htmlspecialchars($turma['nome']); ?> - <?php echo $turma['classe']; ?>ª Classe (<?php echo $turma['ano_lectivo']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Selecione uma turma.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="disciplina_id" class="form-label">Disciplina *</label>
                        <select class="form-select" id="disciplina_id" name="disciplina_id" required>
                            <option value="">Selecione a disciplina...</option>
                            <?php foreach ($disciplinas as $disciplina): ?>
                                <option value="<?php echo $disciplina['id']; ?>">
                                    <?php echo htmlspecialchars($disciplina['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Selecione uma disciplina.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="ano_lectivo_attr" class="form-label">Ano Letivo *</label>
                        <select class="form-select" id="ano_lectivo_attr" name="ano_lectivo" required>
                            <?php 
                            $current_year = date('Y');
                            for ($i = $current_year - 1; $i <= $current_year + 1; $i++): 
                            ?>
                                <option value="<?php echo $i; ?>" <?php echo $i == $current_year ? 'selected' : ''; ?>>
                                    <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                        <div class="invalid-feedback">Selecione o ano letivo.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-2"></i>Atribuir
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Form oculto para exclusão -->
<form method="POST" id="deleteForm" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="delete_id">
</form>

<script>
// Auto-preencher ano letivo baseado na turma selecionada
document.getElementById('turma_id').addEventListener('change', function() {
    var selectedOption = this.options[this.selectedIndex];
    var anoLectivo = selectedOption.getAttribute('data-ano');
    if (anoLectivo) {
        document.getElementById('ano_lectivo_attr').value = anoLectivo;
    }
});

function editarTurma(turma) {
    document.getElementById('edit_id').value = turma.id;
    document.getElementById('edit_nome').value = turma.nome;
    document.getElementById('edit_classe').value = turma.classe;
    document.getElementById('edit_periodo').value = turma.periodo;
    
    var modal = new bootstrap.Modal(document.getElementById('editarTurmaModal'));
    modal.show();
}

function confirmarExclusao(id, nome) {
    if (confirm(`Tem certeza que deseja excluir a turma "${nome}"?\n\nEsta ação desativará a turma no sistema.`)) {
        document.getElementById('delete_id').value = id;
        document.getElementById('deleteForm').submit();
    }
}

// Validação de formulários Bootstrap
(function() {
    'use strict';
    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();
</script>

<?php include '../includes/footer.php'; ?>