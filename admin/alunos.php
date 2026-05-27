<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAdmin();

$db = new Database();
$message = '';
$message_type = '';

// Filtro por turma
$turma_filter = $_GET['turma'] ?? '';

// Processar ações
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add') {
        $numero_aluno = clean_input($_POST['numero_aluno']);
        $nome_completo = clean_input($_POST['nome_completo']);
        $data_nascimento = clean_input($_POST['data_nascimento']);
        $genero = clean_input($_POST['genero']);
        $turma_id = clean_input($_POST['turma_id']);
        $encarregado_nome = clean_input($_POST['encarregado_nome']);
        $encarregado_telefone = clean_input($_POST['encarregado_telefone']);
        
        if (empty($numero_aluno) || empty($nome_completo) || empty($genero) || empty($turma_id)) {
            $message = 'Por favor, preencha todos os campos obrigatórios.';
            $message_type = 'danger';
        } else {
            // Verificar se número do aluno já existe na turma
            $db->query('SELECT id FROM alunos WHERE numero_aluno = :numero_aluno AND turma_id = :turma_id');
            $db->bind(':numero_aluno', $numero_aluno);
            $db->bind(':turma_id', $turma_id);
            
            if ($db->single()) {
                $message = 'Este número de aluno já existe nesta turma.';
                $message_type = 'danger';
            } else {
                $db->query('INSERT INTO alunos (numero_aluno, nome_completo, data_nascimento, genero, turma_id, encarregado_nome, encarregado_telefone) 
                           VALUES (:numero_aluno, :nome_completo, :data_nascimento, :genero, :turma_id, :encarregado_nome, :encarregado_telefone)');
                $db->bind(':numero_aluno', $numero_aluno);
                $db->bind(':nome_completo', $nome_completo);
                $db->bind(':data_nascimento', $data_nascimento);
                $db->bind(':genero', $genero);
                $db->bind(':turma_id', $turma_id);
                $db->bind(':encarregado_nome', $encarregado_nome);
                $db->bind(':encarregado_telefone', $encarregado_telefone);
                
                if ($db->execute()) {
                    $message = 'Aluno matriculado com sucesso!';
                    $message_type = 'success';
                } else {
                    $message = 'Erro ao matricular aluno.';
                    $message_type = 'danger';
                }
            }
        }
    } elseif ($action == 'edit') {
        $id = clean_input($_POST['id']);
        $numero_aluno = clean_input($_POST['numero_aluno']);
        $nome_completo = clean_input($_POST['nome_completo']);
        $data_nascimento = clean_input($_POST['data_nascimento']);
        $genero = clean_input($_POST['genero']);
        $turma_id = clean_input($_POST['turma_id']);
        $encarregado_nome = clean_input($_POST['encarregado_nome']);
        $encarregado_telefone = clean_input($_POST['encarregado_telefone']);
        
        if (empty($numero_aluno) || empty($nome_completo) || empty($genero) || empty($turma_id)) {
            $message = 'Por favor, preencha todos os campos obrigatórios.';
            $message_type = 'danger';
        } else {
            // Verificar se número do aluno já existe em outra turma
            $db->query('SELECT id FROM alunos WHERE numero_aluno = :numero_aluno AND turma_id = :turma_id AND id != :id');
            $db->bind(':numero_aluno', $numero_aluno);
            $db->bind(':turma_id', $turma_id);
            $db->bind(':id', $id);
            
            if ($db->single()) {
                $message = 'Este número de aluno já existe nesta turma.';
                $message_type = 'danger';
            } else {
                $db->query('UPDATE alunos SET numero_aluno = :numero_aluno, nome_completo = :nome_completo, 
                           data_nascimento = :data_nascimento, genero = :genero, turma_id = :turma_id, 
                           encarregado_nome = :encarregado_nome, encarregado_telefone = :encarregado_telefone 
                           WHERE id = :id');
                $db->bind(':numero_aluno', $numero_aluno);
                $db->bind(':nome_completo', $nome_completo);
                $db->bind(':data_nascimento', $data_nascimento);
                $db->bind(':genero', $genero);
                $db->bind(':turma_id', $turma_id);
                $db->bind(':encarregado_nome', $encarregado_nome);
                $db->bind(':encarregado_telefone', $encarregado_telefone);
                $db->bind(':id', $id);
                
                if ($db->execute()) {
                    $message = 'Aluno atualizado com sucesso!';
                    $message_type = 'success';
                } else {
                    $message = 'Erro ao atualizar aluno.';
                    $message_type = 'danger';
                }
            }
        }
    } elseif ($action == 'delete') {
        $id = clean_input($_POST['id']);
        
        // Verificar se o aluno tem notas lançadas
        $db->query('SELECT COUNT(*) as total FROM notas WHERE aluno_id = :aluno_id');
        $db->bind(':aluno_id', $id);
        $result = $db->single();
        
        if ($result['total'] > 0) {
            $message = 'Não é possível excluir um aluno com notas lançadas. Desative-o em vez disso.';
            $message_type = 'warning';
        } else {
            // Desativar aluno (soft delete)
            $db->query('UPDATE alunos SET ativo = 0 WHERE id = :id');
            $db->bind(':id', $id);
            
            if ($db->execute()) {
                $message = 'Aluno removido com sucesso!';
                $message_type = 'success';
            } else {
                $message = 'Erro ao remover aluno.';
                $message_type = 'danger';
            }
        }
    }
}

// Buscar alunos
$search = $_GET['search'] ?? '';
$query = 'SELECT a.*, t.nome as turma_nome, t.classe FROM alunos a JOIN turmas t ON a.turma_id = t.id WHERE a.ativo = 1';
$params = [];

if (!empty($turma_filter)) {
    $query .= ' AND a.turma_id = :turma_id';
    $params[':turma_id'] = $turma_filter;
}

if (!empty($search)) {
    $query .= ' AND (a.nome_completo LIKE :search OR a.numero_aluno LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

$query .= ' ORDER BY t.classe ASC, t.nome ASC, a.numero_aluno ASC';

$db->query($query);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$alunos = $db->resultset();

// Buscar turmas para o formulário
$db->query('SELECT id, nome, classe, ano_lectivo FROM turmas WHERE ativa = 1 ORDER BY classe ASC, nome ASC');
$turmas = $db->resultset();

$page_title = 'Gestão de Alunos';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">Gestão de Alunos</h1>
                    <p class="text-muted">Matricular e gerir alunos da escola</p>
                </div>
                <div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#alunoModal">
                        <i class="bi bi-person-plus-fill me-2"></i>Matricular Aluno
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

    <!-- Filtros -->
    <div class="row mb-4">
        <div class="col-md-4">
            <form method="GET" class="d-flex">
                <input type="text" class="form-control me-2" name="search" 
                       placeholder="Buscar por nome ou número..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                <input type="hidden" name="turma" value="<?php echo htmlspecialchars($turma_filter); ?>">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="bi bi-search"></i>
                </button>
            </form>
        </div>
        <div class="col-md-4">
            <form method="GET">
                <select class="form-select" name="turma" onchange="this.form.submit()">
                    <option value="">Todas as turmas</option>
                    <?php foreach ($turmas as $turma): ?>
                        <option value="<?php echo $turma['id']; ?>" 
                                <?php echo $turma_filter == $turma['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($turma['nome']); ?> - <?php echo $turma['classe']; ?>ª Classe
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
            </form>
        </div>
        <div class="col-md-4 text-end">
            <small class="text-muted">
                Total: <?php echo count($alunos); ?> alunos
            </small>
        </div>
    </div>

    <!-- Tabela de Alunos -->
    <div class="card">
        <div class="card-header">
            <h5><i class="bi bi-people me-2"></i>Alunos Matriculados</h5>
        </div>
        <div class="card-body">
            <?php if (empty($alunos)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-person-x text-muted" style="font-size: 4rem;"></i>
                    <h5 class="text-muted mt-3">Nenhum aluno encontrado</h5>
                    <p class="text-muted">Clique em "Matricular Aluno" para adicionar o primeiro aluno.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nº</th>
                                <th>Nome Completo</th>
                                <th>Turma</th>
                                <th>Gênero</th>
                                <th>Idade</th>
                                <th>Encarregado</th>
                                <th>Data Matrícula</th>
                                <th width="120">Ações</th>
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
                                        <span class="badge bg-primary">
                                            <?php echo htmlspecialchars($aluno['turma_nome']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <i class="bi bi-<?php echo $aluno['genero'] == 'M' ? 'person' : 'person-dress'; ?> me-1"></i>
                                        <?php echo $aluno['genero'] == 'M' ? 'Masculino' : 'Feminino'; ?>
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
                                        <?php if ($aluno['encarregado_nome']): ?>
                                            <div>
                                                <strong><?php echo htmlspecialchars($aluno['encarregado_nome']); ?></strong>
                                                <?php if ($aluno['encarregado_telefone']): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($aluno['encarregado_telefone']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo format_date($aluno['data_matricula']); ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-warning" 
                                                    onclick='editarAluno(<?php echo json_encode($aluno); ?>)'
                                                    data-bs-toggle="tooltip" title="Editar">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-outline-danger" 
                                                    onclick="excluirAluno(<?php echo $aluno['id']; ?>, '<?php echo htmlspecialchars($aluno['nome_completo']); ?>')"
                                                    data-bs-toggle="tooltip" title="Excluir">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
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

<!-- Modal Adicionar Aluno -->
<div class="modal fade" id="alunoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-person-plus-fill me-2"></i>Matricular Aluno
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="numero_aluno" class="form-label">Número do Aluno *</label>
                            <input type="number" class="form-control" id="numero_aluno" name="numero_aluno" 
                                   min="1" max="99" required>
                            <div class="invalid-feedback">Insira o número do aluno (1-99).</div>
                        </div>
                        <div class="col-md-9 mb-3">
                            <label for="nome_completo" class="form-label">Nome Completo *</label>
                            <input type="text" class="form-control" id="nome_completo" name="nome_completo" required>
                            <div class="invalid-feedback">Por favor, insira o nome completo.</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="data_nascimento" class="form-label">Data de Nascimento</label>
                            <input type="date" class="form-control" id="data_nascimento" name="data_nascimento">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="genero" class="form-label">Gênero *</label>
                            <select class="form-select" id="genero" name="genero" required>
                                <option value="">Selecione...</option>
                                <option value="M">Masculino</option>
                                <option value="F">Feminino</option>
                            </select>
                            <div class="invalid-feedback">Selecione o gênero.</div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="turma_id" class="form-label">Turma *</label>
                            <select class="form-select" id="turma_id" name="turma_id" required>
                                <option value="">Selecione a turma...</option>
                                <?php foreach ($turmas as $turma): ?>
                                    <option value="<?php echo $turma['id']; ?>" 
                                            <?php echo $turma_filter == $turma['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($turma['nome']); ?> - <?php echo $turma['classe']; ?>ª Classe
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Selecione uma turma.</div>
                        </div>
                    </div>
                    
                    <hr>
                    <h6 class="text-muted mb-3">Dados do Encarregado de Educação</h6>
                    
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="encarregado_nome" class="form-label">Nome do Encarregado</label>
                            <input type="text" class="form-control" id="encarregado_nome" name="encarregado_nome" 
                                   placeholder="Nome completo do encarregado">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="encarregado_telefone" class="form-label">Telefone</label>
                            <input type="tel" class="form-control" id="encarregado_telefone" name="encarregado_telefone" 
                                   placeholder="+258 XX XXX XXX">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-2"></i>Matricular
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Editar Aluno -->
<div class="modal fade" id="editarAlunoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-pencil me-2"></i>Editar Aluno
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="edit_numero_aluno" class="form-label">Número do Aluno *</label>
                            <input type="number" class="form-control" id="edit_numero_aluno" name="numero_aluno" 
                                   min="1" max="99" required>
                            <div class="invalid-feedback">Insira o número do aluno (1-99).</div>
                        </div>
                        <div class="col-md-9 mb-3">
                            <label for="edit_nome_completo" class="form-label">Nome Completo *</label>
                            <input type="text" class="form-control" id="edit_nome_completo" name="nome_completo" required>
                            <div class="invalid-feedback">Por favor, insira o nome completo.</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="edit_data_nascimento" class="form-label">Data de Nascimento</label>
                            <input type="date" class="form-control" id="edit_data_nascimento" name="data_nascimento">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="edit_genero" class="form-label">Gênero *</label>
                            <select class="form-select" id="edit_genero" name="genero" required>
                                <option value="M">Masculino</option>
                                <option value="F">Feminino</option>
                            </select>
                            <div class="invalid-feedback">Selecione o gênero.</div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="edit_turma_id" class="form-label">Turma *</label>
                            <select class="form-select" id="edit_turma_id" name="turma_id" required>
                                <?php foreach ($turmas as $turma): ?>
                                    <option value="<?php echo $turma['id']; ?>">
                                        <?php echo htmlspecialchars($turma['nome']); ?> - <?php echo $turma['classe']; ?>ª Classe
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Selecione uma turma.</div>
                        </div>
                    </div>
                    
                    <hr>
                    <h6 class="text-muted mb-3">Dados do Encarregado de Educação</h6>
                    
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="edit_encarregado_nome" class="form-label">Nome do Encarregado</label>
                            <input type="text" class="form-control" id="edit_encarregado_nome" name="encarregado_nome" 
                                   placeholder="Nome completo do encarregado">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="edit_encarregado_telefone" class="form-label">Telefone</label>
                            <input type="tel" class="form-control" id="edit_encarregado_telefone" name="encarregado_telefone" 
                                   placeholder="+258 XX XXX XXX">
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

<!-- Form oculto para exclusão -->
<form method="POST" id="deleteForm" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="delete_id">
</form>

<script>
function editarAluno(aluno) {
    document.getElementById('edit_id').value = aluno.id;
    document.getElementById('edit_numero_aluno').value = aluno.numero_aluno;
    document.getElementById('edit_nome_completo').value = aluno.nome_completo;
    document.getElementById('edit_data_nascimento').value = aluno.data_nascimento || '';
    document.getElementById('edit_genero').value = aluno.genero;
    document.getElementById('edit_turma_id').value = aluno.turma_id;
    document.getElementById('edit_encarregado_nome').value = aluno.encarregado_nome || '';
    document.getElementById('edit_encarregado_telefone').value = aluno.encarregado_telefone || '';
    
    var modal = new bootstrap.Modal(document.getElementById('editarAlunoModal'));
    modal.show();
}

function excluirAluno(id, nome) {
    if (confirm(`Tem certeza que deseja remover o aluno "${nome}"?\n\nEsta ação irá desativar o aluno no sistema.`)) {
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

// Inicializar tooltips
var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
});
</script>

<?php include '../includes/footer.php'; ?>