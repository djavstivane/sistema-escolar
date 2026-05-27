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
        $nome_completo = clean_input($_POST['nome_completo']);
        $email = clean_input($_POST['email']);
        $telefone = clean_input($_POST['telefone']);
        $senha = clean_input($_POST['senha']);
        
        if (empty($nome_completo) || empty($email) || empty($senha)) {
            $message = 'Por favor, preencha todos os campos obrigatórios.';
            $message_type = 'danger';
        } elseif (!validate_email($email)) {
            $message = 'Email inválido.';
            $message_type = 'danger';
        } else {
            // Verificar se email já existe
            $db->query('SELECT id FROM professores WHERE email = :email');
            $db->bind(':email', $email);
            
            if ($db->single()) {
                $message = 'Este email já está cadastrado.';
                $message_type = 'danger';
            } else {
                $senha_hash = hash_password($senha);
                
                $db->query('INSERT INTO professores (nome_completo, email, telefone, senha, senha_original) 
                           VALUES (:nome_completo, :email, :telefone, :senha, :senha_original)');
                $db->bind(':nome_completo', $nome_completo);
                $db->bind(':email', $email);
                $db->bind(':telefone', $telefone);
                $db->bind(':senha', $senha_hash);
                $db->bind(':senha_original', $senha); // Armazenar senha original criptografada
                
                if ($db->execute()) {
                    $message = 'Professor cadastrado com sucesso! Senha: ' . $senha;
                    $message_type = 'success';
                } else {
                    $message = 'Erro ao cadastrar professor.';
                    $message_type = 'danger';
                }
            }
        }
    } elseif ($action == 'edit') {
        $id = clean_input($_POST['id']);
        $nome_completo = clean_input($_POST['nome_completo']);
        $email = clean_input($_POST['email']);
        $telefone = clean_input($_POST['telefone']);
        
        if (empty($nome_completo) || empty($email)) {
            $message = 'Por favor, preencha todos os campos obrigatórios.';
            $message_type = 'danger';
        } else {
            // Verificar se email já existe em outro professor
            $db->query('SELECT id FROM professores WHERE email = :email AND id != :id');
            $db->bind(':email', $email);
            $db->bind(':id', $id);
            
            if ($db->single()) {
                $message = 'Este email já está cadastrado para outro professor.';
                $message_type = 'danger';
            } else {
                $db->query('UPDATE professores SET nome_completo = :nome_completo, email = :email, telefone = :telefone WHERE id = :id');
                $db->bind(':nome_completo', $nome_completo);
                $db->bind(':email', $email);
                $db->bind(':telefone', $telefone);
                $db->bind(':id', $id);
                
                if ($db->execute()) {
                    $message = 'Professor atualizado com sucesso!';
                    $message_type = 'success';
                } else {
                    $message = 'Erro ao atualizar professor.';
                    $message_type = 'danger';
                }
            }
        }
    } elseif ($action == 'reset_password') {
        $id = clean_input($_POST['id']);
        $nova_senha = clean_input($_POST['nova_senha']);
        
        if (empty($nova_senha)) {
            $message = 'Por favor, insira a nova senha.';
            $message_type = 'danger';
        } elseif (strlen($nova_senha) < 6) {
            $message = 'A senha deve ter no mínimo 6 caracteres.';
            $message_type = 'danger';
        } else {
            $senha_hash = hash_password($nova_senha);
            
            $db->query('UPDATE professores SET senha = :senha, senha_original = :senha_original WHERE id = :id');
            $db->bind(':senha', $senha_hash);
            $db->bind(':senha_original', $nova_senha);
            $db->bind(':id', $id);
            
            if ($db->execute()) {
                $message = 'Senha redefinida com sucesso! Nova senha: ' . $nova_senha;
                $message_type = 'success';
            } else {
                $message = 'Erro ao redefinir senha.';
                $message_type = 'danger';
            }
        }
    } elseif ($action == 'toggle_status') {
        $id = clean_input($_POST['id']);
        $status = clean_input($_POST['status']);
        
        $db->query('UPDATE professores SET ativo = :status WHERE id = :id');
        $db->bind(':status', $status);
        $db->bind(':id', $id);
        
        if ($db->execute()) {
            $message = 'Status do professor atualizado com sucesso!';
            $message_type = 'success';
        } else {
            $message = 'Erro ao atualizar status.';
            $message_type = 'danger';
        }
    }
}

// Buscar professores
$db->query('SELECT p.*, 
            (SELECT COUNT(DISTINCT ptd.turma_id) FROM professor_turma_disciplina ptd WHERE ptd.professor_id = p.id) as total_turmas,
            (SELECT COUNT(DISTINCT ptd.disciplina_id) FROM professor_turma_disciplina ptd WHERE ptd.professor_id = p.id) as total_disciplinas
            FROM professores p 
            ORDER BY p.ativo DESC, p.nome_completo ASC');
$professores = $db->resultset();

$page_title = 'Gestão de Professores';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">Gestão de Professores</h1>
                    <p class="text-muted">Cadastrar e gerir professores e credenciais de acesso</p>
                </div>
                <div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#professorModal">
                        <i class="bi bi-person-plus me-2"></i>Novo Professor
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

    <!-- Tabela de Professores -->
    <div class="card">
        <div class="card-header">
            <h5><i class="bi bi-people me-2"></i>Professores Cadastrados</h5>
        </div>
        <div class="card-body">
            <?php if (empty($professores)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-person-x text-muted" style="font-size: 4rem;"></i>
                    <h5 class="text-muted mt-3">Nenhum professor cadastrado</h5>
                    <p class="text-muted">Clique em "Novo Professor" para adicionar o primeiro professor.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Nome Completo</th>
                                <th>Email</th>
                                <th>Telefone</th>
                                <th>Turmas</th>
                                <th>Disciplinas</th>
                                <th>Status</th>
                                <th>Data Cadastro</th>
                                <th class="text-center" width="200">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($professores as $professor): ?>
                                <tr class="<?php echo $professor['ativo'] ? '' : 'table-secondary'; ?>">
                                    <td>
                                        <i class="bi bi-person-circle me-2"></i>
                                        <strong><?php echo htmlspecialchars($professor['nome_completo']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($professor['email']); ?></td>
                                    <td><?php echo htmlspecialchars($professor['telefone']); ?></td>
                                    <td>
                                        <span class="badge bg-primary"><?php echo $professor['total_turmas']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-success"><?php echo $professor['total_disciplinas']; ?></span>
                                    </td>
                                    <td>
                                        <?php if ($professor['ativo']): ?>
                                            <span class="badge bg-success">Ativo</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inativo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo format_date($professor['data_cadastro']); ?></td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-warning" 
                                                    onclick='editarProfessor(<?php echo json_encode($professor); ?>)'
                                                    data-bs-toggle="tooltip" title="Editar">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-outline-info" 
                                                    onclick='verSenha(<?php echo json_encode($professor); ?>)'
                                                    data-bs-toggle="tooltip" title="Ver Senha">
                                                <i class="bi bi-key"></i>
                                            </button>
                                            <button class="btn btn-outline-primary" 
                                                    onclick='redefinirSenha(<?php echo json_encode($professor); ?>)'
                                                    data-bs-toggle="tooltip" title="Redefinir Senha">
                                                <i class="bi bi-shield-lock"></i>
                                            </button>
                                            <button class="btn btn-outline-<?php echo $professor['ativo'] ? 'secondary' : 'success'; ?>" 
                                                    onclick="toggleStatus(<?php echo $professor['id']; ?>, <?php echo $professor['ativo'] ? 0 : 1; ?>)"
                                                    data-bs-toggle="tooltip" title="<?php echo $professor['ativo'] ? 'Desativar' : 'Ativar'; ?>">
                                                <i class="bi bi-<?php echo $professor['ativo'] ? 'x-circle' : 'check-circle'; ?>"></i>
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

<!-- Modal Novo Professor -->
<div class="modal fade" id="professorModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-person-plus me-2"></i>Novo Professor
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label for="nome_completo" class="form-label">Nome Completo *</label>
                        <input type="text" class="form-control" id="nome_completo" name="nome_completo" required>
                        <div class="invalid-feedback">Por favor, insira o nome completo.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email *</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                        <div class="invalid-feedback">Por favor, insira um email válido.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="telefone" class="form-label">Telefone</label>
                        <input type="tel" class="form-control" id="telefone" name="telefone" placeholder="+258 XX XXX XXX">
                    </div>
                    
                    <div class="mb-3">
                        <label for="senha" class="form-label">Senha Inicial *</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="senha" name="senha" required>
                            <button class="btn btn-outline-secondary" type="button" onclick="gerarSenha()">
                                <i class="bi bi-shuffle"></i> Gerar
                            </button>
                        </div>
                        <div class="form-text">
                            <i class="bi bi-info-circle me-1"></i>
                            A senha será armazenada de forma segura e poderá ser visualizada apenas pelo administrador.
                        </div>
                        <div class="invalid-feedback">Por favor, insira uma senha.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-2"></i>Cadastrar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Editar Professor -->
<div class="modal fade" id="editarProfessorModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-pencil me-2"></i>Editar Professor
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="mb-3">
                        <label for="edit_nome_completo" class="form-label">Nome Completo *</label>
                        <input type="text" class="form-control" id="edit_nome_completo" name="nome_completo" required>
                        <div class="invalid-feedback">Por favor, insira o nome completo.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_email" class="form-label">Email *</label>
                        <input type="email" class="form-control" id="edit_email" name="email" required>
                        <div class="invalid-feedback">Por favor, insira um email válido.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_telefone" class="form-label">Telefone</label>
                        <input type="tel" class="form-control" id="edit_telefone" name="telefone">
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Para alterar a senha, use o botão "Redefinir Senha" na lista de professores.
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

<!-- Modal Ver Senha -->
<div class="modal fade" id="verSenhaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">
                    <i class="bi bi-key me-2"></i>Credenciais de Acesso
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <strong>Atenção:</strong> Estas informações são confidenciais. Use com responsabilidade.
                </div>
                
                <div class="mb-3">
                    <label class="form-label"><strong>Professor:</strong></label>
                    <p class="form-control-plaintext" id="senha_professor_nome"></p>
                </div>
                
                <div class="mb-3">
                    <label class="form-label"><strong>Email:</strong></label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="senha_email" readonly>
                        <button class="btn btn-outline-secondary" type="button" onclick="copiarTexto('senha_email')">
                            <i class="bi bi-clipboard"></i>
                        </button>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label"><strong>Senha:</strong></label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="senha_atual" readonly>
                        <button class="btn btn-outline-secondary" type="button" onclick="toggleSenhaVisibilidade()">
                            <i class="bi bi-eye" id="senha_icon"></i>
                        </button>
                        <button class="btn btn-outline-secondary" type="button" onclick="copiarTexto('senha_atual')">
                            <i class="bi bi-clipboard"></i>
                        </button>
                    </div>
                </div>
                
                <div class="alert alert-info mb-0">
                    <i class="bi bi-info-circle me-2"></i>
                    O professor pode usar estas credenciais para acessar o sistema e lançar notas.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Redefinir Senha -->
<div class="modal fade" id="redefinirSenhaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="bi bi-shield-lock me-2"></i>Redefinir Senha
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="id" id="reset_id">
                    
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        Redefinir senha para: <strong id="reset_professor_nome"></strong>
                    </div>
                    
                    <div class="mb-3">
                        <label for="nova_senha" class="form-label">Nova Senha *</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="nova_senha" name="nova_senha" 
                                   minlength="6" required>
                            <button class="btn btn-outline-secondary" type="button" onclick="gerarNovaSenha()">
                                <i class="bi bi-shuffle"></i> Gerar
                            </button>
                        </div>
                        <div class="form-text">Mínimo 6 caracteres</div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        A nova senha será exibida após a redefinição. Anote e forneça ao professor.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-2"></i>Redefinir Senha
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Form oculto para toggle status -->
<form method="POST" id="toggleStatusForm" style="display: none;">
    <input type="hidden" name="action" value="toggle_status">
    <input type="hidden" name="id" id="toggle_id">
    <input type="hidden" name="status" id="toggle_status">
</form>

<script>
function editarProfessor(professor) {
    document.getElementById('edit_id').value = professor.id;
    document.getElementById('edit_nome_completo').value = professor.nome_completo;
    document.getElementById('edit_email').value = professor.email;
    document.getElementById('edit_telefone').value = professor.telefone || '';
    
    var modal = new bootstrap.Modal(document.getElementById('editarProfessorModal'));
    modal.show();
}

function verSenha(professor) {
    document.getElementById('senha_professor_nome').textContent = professor.nome_completo;
    document.getElementById('senha_email').value = professor.email;
    document.getElementById('senha_atual').value = professor.senha_original || 'Senha não disponível';
    document.getElementById('senha_atual').type = 'password';
    document.getElementById('senha_icon').className = 'bi bi-eye';
    
    var modal = new bootstrap.Modal(document.getElementById('verSenhaModal'));
    modal.show();
}

function redefinirSenha(professor) {
    document.getElementById('reset_id').value = professor.id;
    document.getElementById('reset_professor_nome').textContent = professor.nome_completo;
    document.getElementById('nova_senha').value = '';
    
    var modal = new bootstrap.Modal(document.getElementById('redefinirSenhaModal'));
    modal.show();
}

function toggleStatus(id, status) {
    const action = status == 1 ? 'ativar' : 'desativar';
    if (confirm(`Tem certeza que deseja ${action} este professor?`)) {
        document.getElementById('toggle_id').value = id;
        document.getElementById('toggle_status').value = status;
        document.getElementById('toggleStatusForm').submit();
    }
}

function gerarSenha() {
    const senha = gerarSenhaAleatoria();
    document.getElementById('senha').value = senha;
}

function gerarNovaSenha() {
    const senha = gerarSenhaAleatoria();
    document.getElementById('nova_senha').value = senha;
}

function gerarSenhaAleatoria() {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let senha = '';
    for (let i = 0; i < 8; i++) {
        senha += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    return senha;
}

function toggleSenhaVisibilidade() {
    const senhaInput = document.getElementById('senha_atual');
    const icon = document.getElementById('senha_icon');
    
    if (senhaInput.type === 'password') {
        senhaInput.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        senhaInput.type = 'password';
        icon.className = 'bi bi-eye';
    }
}

function copiarTexto(elementId) {
    const element = document.getElementById(elementId);
    element.select();
    element.setSelectionRange(0, 99999);
    document.execCommand('copy');
    
    // Feedback visual
    const button = event.target.closest('button');
    const originalHTML = button.innerHTML;
    button.innerHTML = '<i class="bi bi-check"></i>';
    setTimeout(() => {
        button.innerHTML = originalHTML;
    }, 1500);
}

// Validação de formulários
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

// Tooltips
var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
});
</script>

<?php include '../includes/footer.php'; ?>