<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireProfessor();

$db = new Database();
$professor_id = $_SESSION['user_id'];

// Buscar turmas do professor
$db->query('
    SELECT DISTINCT t.id, t.nome, t.classe, t.periodo
    FROM professor_turma_disciplina ptd 
    JOIN turmas t ON ptd.turma_id = t.id 
    WHERE ptd.professor_id = :professor_id AND ptd.ano_lectivo = :ano_lectivo AND t.ativa = 1 
    ORDER BY t.classe ASC, t.nome ASC
');
$db->bind(':professor_id', $professor_id);
$db->bind(':ano_lectivo', get_current_year());
$turmas_professor = $db->resultset();

// Buscar disciplinas do professor
$db->query('
    SELECT DISTINCT d.id, d.nome
    FROM professor_turma_disciplina ptd 
    JOIN disciplinas d ON ptd.disciplina_id = d.id 
    WHERE ptd.professor_id = :professor_id AND ptd.ano_lectivo = :ano_lectivo 
    ORDER BY d.nome ASC
');
$db->bind(':professor_id', $professor_id);
$db->bind(':ano_lectivo', get_current_year());
$disciplinas_professor = $db->resultset();

$page_title = 'Relatórios e Cadernetas';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">Relatórios e Cadernetas</h1>
                    <p class="text-muted">Gerar e baixar relatórios de notas dos alunos</p>
                </div>
            </div>
        </div>
    </div>

    
    <div class="row mb-4">
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-header bg-primary text-white">
                    <h5><i class="bi bi-file-earmark-text me-2"></i>Pauta de Classe</h5>
                </div>
                <div class="card-body">
                    <p class="card-text">Relatório completo com todas as notas dos alunos de uma turma em uma disciplina específica.</p>
                    <ul class="list-unstyled">
                        <li><i class="bi bi-check text-success me-2"></i>Todas as avaliações (ACs + APT)</li>
                        <li><i class="bi bi-check text-success me-2"></i>Médias calculadas</li>
                        <li><i class="bi bi-check text-success me-2"></i>Situação dos alunos</li>
                        <li><i class="bi bi-check text-success me-2"></i>Estatísticas da turma</li>
                    </ul>
                </div>
                <div class="card-footer">
                    <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#pautaModal">
                        <i class="bi bi-download me-2"></i>Gerar Pauta
                    </button>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-header bg-info text-white">
                    <h5><i class="bi bi-bar-chart me-2"></i>Relatório Estatístico</h5>
                </div>
                <div class="card-body">
                    <p class="card-text">Análise estatística do desempenho dos alunos por turma e disciplina.</p>
                    <ul class="list-unstyled">
                        <li><i class="bi bi-check text-success me-2"></i>Aprovados/Reprovados</li>
                        <li><i class="bi bi-check text-success me-2"></i>Médias da turma</li>
                        <li><i class="bi bi-check text-success me-2"></i>Gráficos de desempenho</li>
                        <li><i class="bi bi-check text-success me-2"></i>Comparações</li>
                    </ul>
                </div>
                <div class="card-footer">
                    <button class="btn btn-info w-100" data-bs-toggle="modal" data-bs-target="#estatisticaModal">
                        <i class="bi bi-download me-2"></i>Gerar Estatísticas
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-clock-history me-2"></i>Ações Rápidas</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php if (!empty($turmas_professor)): ?>
                            <?php foreach (array_slice($turmas_professor, 0, 3) as $turma): ?>
                                <div class="col-md-4 mb-3">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h6 class="card-title"><?php echo htmlspecialchars($turma['nome']); ?></h6>
                                            <p class="card-text text-muted"><?php echo $turma['classe']; ?>ª Classe - <?php echo htmlspecialchars($turma['periodo']); ?></p>
                                            <div class="btn-group w-100">
                                                <a href="gerar_pauta.php?turma=<?php echo $turma['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary" target="_blank">
                                                    <i class="bi bi-file-earmark-text me-1"></i>Pauta
                                                </a>
                                                <a href="gerar_estatistica.php?turma=<?php echo $turma['id']; ?>" 
                                                   class="btn btn-sm btn-outline-info" target="_blank">
                                                    <i class="bi bi-bar-chart me-1"></i>Stats
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12 text-center py-4">
                                <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                                <p class="text-muted mt-2">Nenhuma turma atribuída para gerar relatórios.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

  
<div class="modal fade" id="pautaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-file-earmark-text me-2"></i>Gerar Pauta de Classe
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="gerar_pauta.php" method="GET" target="_blank">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="turma_pauta" class="form-label">Turma *</label>
                        <select class="form-select" id="turma_pauta" name="turma" required>
                            <option value="">Selecione a turma...</option>
                            <?php foreach ($turmas_professor as $turma): ?>
                                <option value="<?php echo $turma['id']; ?>">
                                    <?php echo htmlspecialchars($turma['nome']); ?> - <?php echo $turma['classe']; ?>ª Classe
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="disciplina_pauta" class="form-label">Disciplina *</label>
                        <select class="form-select" id="disciplina_pauta" name="disciplina" required>
                            <option value="">Selecione a disciplina...</option>
                            <?php foreach ($disciplinas_professor as $disciplina): ?>
                                <option value="<?php echo $disciplina['id']; ?>">
                                    <?php echo htmlspecialchars($disciplina['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="trimestre_pauta" class="form-label">Trimestre *</label>
                        <select class="form-select" id="trimestre_pauta" name="trimestre" required>
                            <option value="1">1º Trimestre</option>
                            <option value="2">2º Trimestre</option>
                            <option value="3">3º Trimestre</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="formato_pauta" class="form-label">Formato</label>
                        <select class="form-select" id="formato_pauta" name="formato">
                            <option value="html">Visualizar (HTML)</option>
                            <option value="print">Imprimir</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-download me-2"></i>Gerar Pauta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<div class="modal fade" id="cadernetaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-person-lines-fill me-2"></i>Gerar Caderneta Individual
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="gerar_caderneta.php" method="GET" target="_blank">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="turma_caderneta" class="form-label">Turma *</label>
                        <select class="form-select" id="turma_caderneta" name="turma" required onchange="carregarAlunos(this.value, 'aluno_caderneta')">
                            <option value="">Selecione a turma...</option>
                            <?php foreach ($turmas_professor as $turma): ?>
                                <option value="<?php echo $turma['id']; ?>">
                                    <?php echo htmlspecialchars($turma['nome']); ?> - <?php echo $turma['classe']; ?>ª Classe
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="aluno_caderneta" class="form-label">Aluno *</label>
                        <select class="form-select" id="aluno_caderneta" name="aluno" required disabled>
                            <option value="">Primeiro selecione a turma...</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="ano_caderneta" class="form-label">Ano Letivo</label>
                        <select class="form-select" id="ano_caderneta" name="ano">
                            <option value="<?php echo get_current_year(); ?>" selected><?php echo get_current_year(); ?></option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-download me-2"></i>Gerar Caderneta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

 
<div class="modal fade" id="estatisticaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-bar-chart me-2"></i>Gerar Relatório Estatístico
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="gerar_estatistica.php" method="GET" target="_blank">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="turma_stat" class="form-label">Turma</label>
                        <select class="form-select" id="turma_stat" name="turma">
                            <option value="">Todas as turmas</option>
                            <?php foreach ($turmas_professor as $turma): ?>
                                <option value="<?php echo $turma['id']; ?>">
                                    <?php echo htmlspecialchars($turma['nome']); ?> - <?php echo $turma['classe']; ?>ª Classe
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="disciplina_stat" class="form-label">Disciplina</label>
                        <select class="form-select" id="disciplina_stat" name="disciplina">
                            <option value="">Todas as disciplinas</option>
                            <?php foreach ($disciplinas_professor as $disciplina): ?>
                                <option value="<?php echo $disciplina['id']; ?>">
                                    <?php echo htmlspecialchars($disciplina['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="trimestre_stat" class="form-label">Trimestre</label>
                        <select class="form-select" id="trimestre_stat" name="trimestre">
                            <option value="">Todos os trimestres</option>
                            <option value="1">1º Trimestre</option>
                            <option value="2">2º Trimestre</option>
                            <option value="3">3º Trimestre</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-info">
                        <i class="bi bi-download me-2"></i>Gerar Estatísticas
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function carregarAlunos(turmaId, selectId) {
    const select = document.getElementById(selectId);
    
    if (!turmaId) {
        select.innerHTML = '<option value="">Primeiro selecione a turma...</option>';
        select.disabled = true;
        return;
    }
    
    select.innerHTML = '<option value="">Carregando...</option>';
    select.disabled = true;
    
    fetch(`../api/get_alunos.php?turma=${turmaId}`)
        .then(response => response.json())
        .then(data => {
            select.innerHTML = '<option value="">Selecione o aluno...</option>';
            data.forEach(aluno => {
                select.innerHTML += `<option value="${aluno.id}">${aluno.numero_aluno} - ${aluno.nome_completo}</option>`;
            });
            select.disabled = false;
        })
        .catch(error => {
            select.innerHTML = '<option value="">Erro ao carregar alunos</option>';
            console.error('Erro:', error);
        });
}
</script>

<?php include '../includes/footer.php'; ?>
