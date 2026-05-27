<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAdmin();

$db = new Database();
$message = '';
$message_type = '';

// Filtros
$area_filter = $_GET['area'] ?? '';
$classe_filter = $_GET['classe'] ?? '';

// Processar ações
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add') {
        $nome = clean_input($_POST['nome']);
        $codigo = clean_input($_POST['codigo']);
        $area = clean_input($_POST['area']);
        $classe = clean_input($_POST['classe']);
        $carga_horaria = clean_input($_POST['carga_horaria']);
        $obrigatoria = isset($_POST['obrigatoria']) ? 1 : 0;
        
        if (empty($nome) || empty($codigo)) {
            $message = 'Por favor, preencha todos os campos obrigatórios.';
            $message_type = 'danger';
        } else {
            // Verificar se código já existe
            $db->query('SELECT id FROM disciplinas WHERE codigo = :codigo');
            $db->bind(':codigo', $codigo);
            
            if ($db->single()) {
                $message = 'Já existe uma disciplina com este código.';
                $message_type = 'danger';
            } else {
                $db->query('INSERT INTO disciplinas (nome, codigo, area, classe, carga_horaria, obrigatoria) 
                           VALUES (:nome, :codigo, :area, :classe, :carga_horaria, :obrigatoria)');
                $db->bind(':nome', $nome);
                $db->bind(':codigo', $codigo);
                $db->bind(':area', $area);
                $db->bind(':classe', $classe);
                $db->bind(':carga_horaria', $carga_horaria);
                $db->bind(':obrigatoria', $obrigatoria);
                
                if ($db->execute()) {
                    $message = 'Disciplina criada com sucesso!';
                    $message_type = 'success';
                } else {
                    $message = 'Erro ao criar disciplina.';
                    $message_type = 'danger';
                }
            }
        }
    } elseif ($action == 'edit') {
        $id = clean_input($_POST['id']);
        $nome = clean_input($_POST['nome']);
        $codigo = clean_input($_POST['codigo']);
        $area = clean_input($_POST['area']);
        $classe = clean_input($_POST['classe']);
        $carga_horaria = clean_input($_POST['carga_horaria']);
        $obrigatoria = isset($_POST['obrigatoria']) ? 1 : 0;
        
        if (empty($nome) || empty($codigo)) {
            $message = 'Por favor, preencha todos os campos obrigatórios.';
            $message_type = 'danger';
        } else {
            // Verificar se código já existe em outra disciplina
            $db->query('SELECT id FROM disciplinas WHERE codigo = :codigo AND id != :id');
            $db->bind(':codigo', $codigo);
            $db->bind(':id', $id);
            
            if ($db->single()) {
                $message = 'Já existe outra disciplina com este código.';
                $message_type = 'danger';
            } else {
                $db->query('UPDATE disciplinas SET nome = :nome, codigo = :codigo, area = :area, 
                           classe = :classe, carga_horaria = :carga_horaria, obrigatoria = :obrigatoria 
                           WHERE id = :id');
                $db->bind(':nome', $nome);
                $db->bind(':codigo', $codigo);
                $db->bind(':area', $area);
                $db->bind(':classe', $classe);
                $db->bind(':carga_horaria', $carga_horaria);
                $db->bind(':obrigatoria', $obrigatoria);
                $db->bind(':id', $id);
                
                if ($db->execute()) {
                    $message = 'Disciplina atualizada com sucesso!';
                    $message_type = 'success';
                } else {
                    $message = 'Erro ao atualizar disciplina.';
                    $message_type = 'danger';
                }
            }
        }
    } elseif ($action == 'delete') {
        $id = clean_input($_POST['id']);
        
        // Verificar se há professores atribuídos
        $db->query('SELECT COUNT(*) as total FROM professor_turma_disciplina WHERE disciplina_id = :disciplina_id');
        $db->bind(':disciplina_id', $id);
        $result = $db->single();
        
        if ($result['total'] > 0) {
            $message = 'Não é possível excluir uma disciplina com professores atribuídos.';
            $message_type = 'danger';
        } else {
            $db->query('DELETE FROM disciplinas WHERE id = :id');
            $db->bind(':id', $id);
            
            if ($db->execute()) {
                $message = 'Disciplina excluída com sucesso!';
                $message_type = 'success';
            } else {
                $message = 'Erro ao excluir disciplina.';
                $message_type = 'danger';
            }
        }
    } elseif ($action == 'duplicate') {
        $id = clean_input($_POST['id']);
        $nova_classe = clean_input($_POST['nova_classe']);
        
        // Buscar disciplina original
        $db->query('SELECT * FROM disciplinas WHERE id = :id');
        $db->bind(':id', $id);
        $disciplina = $db->single();
        
        if ($disciplina) {
            $novo_codigo = $disciplina['codigo'] . '-' . $nova_classe;
            
            $db->query('INSERT INTO disciplinas (nome, codigo, area, classe, carga_horaria, obrigatoria) 
                       VALUES (:nome, :codigo, :area, :classe, :carga_horaria, :obrigatoria)');
            $db->bind(':nome', $disciplina['nome']);
            $db->bind(':codigo', $novo_codigo);
            $db->bind(':area', $disciplina['area']);
            $db->bind(':classe', $nova_classe);
            $db->bind(':carga_horaria', $disciplina['carga_horaria']);
            $db->bind(':obrigatoria', $disciplina['obrigatoria']);
            
            if ($db->execute()) {
                $message = 'Disciplina duplicada com sucesso para a ' . $nova_classe . 'ª classe!';
                $message_type = 'success';
            } else {
                $message = 'Erro ao duplicar disciplina.';
                $message_type = 'danger';
            }
        }
    }
}

// Buscar disciplinas
$query = 'SELECT d.*, 
          (SELECT COUNT(DISTINCT ptd.professor_id) FROM professor_turma_disciplina ptd WHERE ptd.disciplina_id = d.id) as total_professores,
          (SELECT COUNT(DISTINCT ptd.turma_id) FROM professor_turma_disciplina ptd WHERE ptd.disciplina_id = d.id) as total_turmas
          FROM disciplinas d WHERE 1=1';
$params = [];

if (!empty($area_filter)) {
    $query .= ' AND d.area = :area';
    $params[':area'] = $area_filter;
}

if (!empty($classe_filter)) {
    $query .= ' AND d.classe = :classe';
    $params[':classe'] = $classe_filter;
}

$query .= ' ORDER BY d.area ASC, d.classe ASC, d.nome ASC';

$db->query($query);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$disciplinas = $db->resultset();

// Estatísticas
$db->query('SELECT COUNT(*) as total FROM disciplinas');
$total_disciplinas = $db->single()['total'];

$db->query('SELECT COUNT(DISTINCT area) as total FROM disciplinas WHERE area IS NOT NULL');
$total_areas = $db->single()['total'];

$page_title = 'Gestão de Disciplinas';
include '../includes/header.php';

// Definir áreas de ensino
$areas = [
    'A' => 'Área A - Letras',
    'B' => 'Área B - Ciências com Biologia',
    'C' => 'Área C - Ciências com Geografia',
    'D' => 'Área D - Ciências com Desenho',
    'Comum' => 'Disciplinas Comuns'
];

// Cores para as áreas
$area_colors = [
    'A' => 'primary',
    'B' => 'success',
    'C' => 'info',
    'D' => 'warning',
    'Comum' => 'secondary'
];
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">Gestão de Disciplinas</h1>
                    <p class="text-muted">Gerir disciplinas por área e classe</p>
                </div>
                <div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#disciplinaModal">
                        <i class="bi bi-book me-2"></i>Nova Disciplina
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

    <!-- Estatísticas -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-primary">
                <div class="card-body text-center">
                    <i class="bi bi-book-fill text-primary" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0"><?php echo $total_disciplinas; ?></h3>
                    <p class="text-muted mb-0">Total de Disciplinas</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-success">
                <div class="card-body text-center">
                    <i class="bi bi-diagram-3 text-success" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0"><?php echo $total_areas; ?></h3>
                    <p class="text-muted mb-0">Áreas de Ensino</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-info">
                <div class="card-body text-center">
                    <i class="bi bi-mortarboard text-info" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0">8ª - 12ª</h3>
                    <p class="text-muted mb-0">Classes Cobertas</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="row g-3" id="filtroForm">
                        <div class="col-md-6">
                            <label for="area" class="form-label">Área de Ensino</label>
                            <select class="form-select" id="area" name="area" onchange="this.form.submit()">
                                <option value="">Todas as Áreas</option>
                                <?php foreach ($areas as $key => $label): ?>
                                    <option value="<?php echo $key; ?>" <?php echo $area_filter == $key ? 'selected' : ''; ?>>
                                        <?php echo $label; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="classe" class="form-label">Classe</label>
                            <select class="form-select" id="classe" name="classe" onchange="this.form.submit()">
                                <option value="">Todas as Classes</option>
                                <?php for ($i = 8; $i <= 12; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $classe_filter == $i ? 'selected' : ''; ?>>
                                        <?php echo $i; ?>ª Classe
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h6 class="mb-3">Legenda de Áreas</h6>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($areas as $key => $label): ?>
                            <span class="badge bg-<?php echo $area_colors[$key]; ?>"><?php echo $label; ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Lista de Disciplinas -->
    <?php if (empty($disciplinas)): ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="bi bi-book text-muted" style="font-size: 4rem;"></i>
                <h5 class="text-muted mt-3">Nenhuma disciplina encontrada</h5>
                <p class="text-muted">Clique em "Nova Disciplina" para adicionar a primeira disciplina.</p>
            </div>
        </div>
    <?php else: ?>
        <!-- Agrupar por área -->
        <?php
        $disciplinas_por_area = [];
        foreach ($disciplinas as $disc) {
            $area = $disc['area'] ?: 'Comum';
            if (!isset($disciplinas_por_area[$area])) {
                $disciplinas_por_area[$area] = [];
            }
            $disciplinas_por_area[$area][] = $disc;
        }
        ?>

        <?php foreach ($disciplinas_por_area as $area => $discs): ?>
            <div class="card mb-4">
                <div class="card-header bg-<?php echo $area_colors[$area]; ?> text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-diagram-3 me-2"></i>
                        <?php echo $areas[$area] ?? 'Área ' . $area; ?>
                        <span class="badge bg-light text-dark ms-2"><?php echo count($discs); ?> disciplinas</span>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Código</th>
                                    <th>Nome</th>
                                    <th>Classe</th>
                                    <th>Carga Horária</th>
                                    <th>Tipo</th>
                                    <th>Professores</th>
                                    <th>Turmas</th>
                                    <th class="text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($discs as $disciplina): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($disciplina['codigo']); ?></code></td>
                                        <td><strong><?php echo htmlspecialchars($disciplina['nome']); ?></strong></td>
                                        <td>
                                            <?php if ($disciplina['classe']): ?>
                                                <span class="badge bg-secondary"><?php echo $disciplina['classe']; ?>ª Classe</span>
                                            <?php else: ?>
                                                <span class="text-muted">Todas</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $disciplina['carga_horaria'] ? $disciplina['carga_horaria'] . 'h/semana' : '-'; ?></td>
                                        <td>
                                            <?php if ($disciplina['obrigatoria']): ?>
                                                <span class="badge bg-success">Obrigatória</span>
                                            <?php else: ?>
                                                <span class="badge bg-info">Optativa</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo $disciplina['total_professores']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-warning text-dark"><?php echo $disciplina['total_turmas']; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-warning" 
                                                        onclick='editarDisciplina(<?php echo json_encode($disciplina); ?>)'
                                                        data-bs-toggle="tooltip" title="Editar">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-outline-info" 
                                                        onclick='duplicarDisciplina(<?php echo json_encode($disciplina); ?>)'
                                                        data-bs-toggle="tooltip" title="Duplicar para outra classe">
                                                    <i class="bi bi-files"></i>
                                                </button>
                                                <button class="btn btn-outline-danger" 
                                                        onclick="excluirDisciplina(<?php echo $disciplina['id']; ?>, '<?php echo htmlspecialchars($disciplina['nome']); ?>')"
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
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Modal Nova Disciplina -->
<div class="modal fade" id="disciplinaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-book me-2"></i>Nova Disciplina
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="codigo" class="form-label">Código *</label>
                            <input type="text" class="form-control" id="codigo" name="codigo" 
                                   placeholder="Ex: MAT, PORT" required>
                            <div class="invalid-feedback">Insira o código.</div>
                        </div>
                        <div class="col-md-8 mb-3">
                            <label for="nome" class="form-label">Nome da Disciplina *</label>
                            <input type="text" class="form-control" id="nome" name="nome" 
                                   placeholder="Ex: Matemática" required>
                            <div class="invalid-feedback">Insira o nome.</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="area" class="form-label">Área de Ensino</label>
                            <select class="form-select" id="area" name="area">
                                <option value="">Selecione...</option>
                                <?php foreach ($areas as $key => $label): ?>
                                    <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="classe" class="form-label">Classe</label>
                            <select class="form-select" id="classe" name="classe">
                                <option value="">Todas as classes</option>
                                <?php for ($i = 8; $i <= 12; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?>ª Classe</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="carga_horaria" class="form-label">Carga Horária (h/semana)</label>
                            <input type="number" class="form-control" id="carga_horaria" name="carga_horaria" 
                                   min="1" max="10" placeholder="Ex: 4">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label d-block">Tipo</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="obrigatoria" name="obrigatoria" checked>
                                <label class="form-check-label" for="obrigatoria">
                                    Disciplina Obrigatória
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-2"></i>Criar Disciplina
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Editar Disciplina -->
<div class="modal fade" id="editarDisciplinaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-pencil me-2"></i>Editar Disciplina
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="edit_codigo" class="form-label">Código *</label>
                            <input type="text" class="form-control" id="edit_codigo" name="codigo" required>
                            <div class="invalid-feedback">Insira o código.</div>
                        </div>
                        <div class="col-md-8 mb-3">
                            <label for="edit_nome" class="form-label">Nome da Disciplina *</label>
                            <input type="text" class="form-control" id="edit_nome" name="nome" required>
                            <div class="invalid-feedback">Insira o nome.</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_area" class="form-label">Área de Ensino</label>
                            <select class="form-select" id="edit_area" name="area">
                                <option value="">Selecione...</option>
                                <?php foreach ($areas as $key => $label): ?>
                                    <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_classe" class="form-label">Classe</label>
                            <select class="form-select" id="edit_classe" name="classe">
                                <option value="">Todas as classes</option>
                                <?php for ($i = 8; $i <= 12; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?>ª Classe</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_carga_horaria" class="form-label">Carga Horária (h/semana)</label>
                            <input type="number" class="form-control" id="edit_carga_horaria" name="carga_horaria" 
                                   min="1" max="10">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label d-block">Tipo</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="edit_obrigatoria" name="obrigatoria">
                                <label class="form-check-label" for="edit_obrigatoria">
                                    Disciplina Obrigatória
                                </label>
                            </div>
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

<!-- Modal Duplicar Disciplina -->
<div class="modal fade" id="duplicarDisciplinaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-files me-2"></i>Duplicar Disciplina
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="duplicate">
                    <input type="hidden" name="id" id="dup_id">
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Duplicar disciplina: <strong id="dup_nome"></strong>
                    </div>
                    
                    <div class="mb-3">
                        <label for="nova_classe" class="form-label">Selecione a classe de destino *</label>
                        <select class="form-select" id="nova_classe" name="nova_classe" required>
                            <option value="">Selecione a classe...</option>
                            <?php for ($i = 8; $i <= 12; $i++): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?>ª Classe</option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <p class="text-muted small">
                        A disciplina será duplicada com as mesmas configurações para a classe selecionada.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-info">
                        <i class="bi bi-files me-2"></i>Duplicar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Forms ocultos -->
<form method="POST" id="deleteForm" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="delete_id">
</form>

<script>
function editarDisciplina(disciplina) {
    document.getElementById('edit_id').value = disciplina.id;
    document.getElementById('edit_codigo').value = disciplina.codigo;
    document.getElementById('edit_nome').value = disciplina.nome;
    document.getElementById('edit_area').value = disciplina.area || '';
    document.getElementById('edit_classe').value = disciplina.classe || '';
    document.getElementById('edit_carga_horaria').value = disciplina.carga_horaria || '';
    document.getElementById('edit_obrigatoria').checked = disciplina.obrigatoria == 1;
    
    var modal = new bootstrap.Modal(document.getElementById('editarDisciplinaModal'));
    modal.show();
}

function duplicarDisciplina(disciplina) {
    document.getElementById('dup_id').value = disciplina.id;
    document.getElementById('dup_nome').textContent = disciplina.nome;
    document.getElementById('nova_classe').value = '';
    
    var modal = new bootstrap.Modal(document.getElementById('duplicarDisciplinaModal'));
    modal.show();
}

function excluirDisciplina(id, nome) {
    if (confirm(`Tem certeza que deseja excluir a disciplina "${nome}"?\n\nEsta ação não pode ser desfeita.`)) {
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