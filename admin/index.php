<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAdmin();

$db = new Database();

// Estatísticas do dashboard com validação
$db->query('SELECT COUNT(*) as total FROM professores WHERE ativo = 1');
$result = $db->single();
$total_professores = $result ? $result['total'] : 0;

$db->query('SELECT COUNT(*) as total FROM turmas WHERE ativa = 1');
$result = $db->single();
$total_turmas = $result ? $result['total'] : 0;

$db->query('SELECT COUNT(*) as total FROM alunos WHERE ativo = 1');
$result = $db->single();
$total_alunos = $result ? $result['total'] : 0;

$db->query('SELECT COUNT(*) as total FROM disciplinas');
$result = $db->single();
$total_disciplinas = $result ? $result['total'] : 0;

// Últimos professores cadastrados
$db->query('SELECT nome_completo, email, data_cadastro FROM professores WHERE ativo = 1 ORDER BY data_cadastro DESC LIMIT 5');
$ultimos_professores = $db->resultset();

// Turmas com mais alunos
$db->query('
    SELECT t.nome, t.classe, COUNT(a.id) as total_alunos 
    FROM turmas t 
    LEFT JOIN alunos a ON t.id = a.turma_id AND a.ativo = 1
    WHERE t.ativa = 1 
    GROUP BY t.id 
    ORDER BY total_alunos DESC 
    LIMIT 5
');
$turmas_populares = $db->resultset();

// Estatísticas adicionais
$db->query('SELECT COUNT(DISTINCT turma_id) as total FROM professor_turma_disciplina');
$result = $db->single();
$turmas_com_professores = $result ? $result['total'] : 0;

$db->query('SELECT COUNT(*) as total FROM notas WHERE YEAR(data_lancamento) = YEAR(CURDATE())');
$result = $db->single();
$notas_lancadas_ano = $result ? $result['total'] : 0;

$page_title = 'Dashboard Administrativo';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">Dashboard Administrativo</h1>
                    <p class="text-muted">Bem-vindo, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
                </div>
                <div class="text-end">
                    <small class="text-muted">
                        <i class="bi bi-calendar3 me-1"></i>
                        <?php echo format_date(date('Y-m-d')); ?>
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- Estatísticas Principais -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card bg-primary text-white">
                <div class="dashboard-icon">
                    <i class="bi bi-person-badge"></i>
                </div>
                <div class="stat-number"><?php echo $total_professores; ?></div>
                <div class="stat-label text-white-50">Professores Ativos</div>
                <a href="professores.php" class="stretched-link text-decoration-none"></a>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card bg-success text-white">
                <div class="dashboard-icon">
                    <i class="bi bi-people"></i>
                </div>
                <div class="stat-number"><?php echo $total_turmas; ?></div>
                <div class="stat-label text-white-50">Turmas Ativas</div>
                <a href="turmas.php" class="stretched-link text-decoration-none"></a>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card bg-info text-white">
                <div class="dashboard-icon">
                    <i class="bi bi-person-lines-fill"></i>
                </div>
                <div class="stat-number"><?php echo $total_alunos; ?></div>
                <div class="stat-label text-white-50">Alunos Matriculados</div>
                <a href="alunos.php" class="stretched-link text-decoration-none"></a>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card bg-warning text-white">
                <div class="dashboard-icon">
                    <i class="bi bi-book"></i>
                </div>
                <div class="stat-number"><?php echo $total_disciplinas; ?></div>
                <div class="stat-label text-white-50">Disciplinas</div>
                <a href="disciplinas.php" class="stretched-link text-decoration-none"></a>
            </div>
        </div>
    </div>

    <!-- Estatísticas Secundárias -->
    <div class="row mb-4">
        <div class="col-md-6 mb-4">
            <div class="card border-left-primary">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Turmas com Professores
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $turmas_com_professores; ?> de <?php echo $total_turmas; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-person-check-fill text-primary" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 mb-4">
            <div class="card border-left-success">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Notas Lançadas (<?php echo date('Y'); ?>)
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $notas_lancadas_ano; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-clipboard-check-fill text-success" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
 
    <!-- Ações Rápidas -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-lightning-charge me-2"></i>Ações Rápidas</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <a href="professores.php" class="btn btn-primary w-100">
                                <i class="bi bi-person-plus me-2"></i>
                                Cadastrar Professor
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="turmas.php" class="btn btn-success w-100">
                                <i class="bi bi-people-fill me-2"></i>
                                Criar Turma
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="alunos.php" class="btn btn-info w-100">
                                <i class="bi bi-person-plus-fill me-2"></i>
                                Matricular Aluno
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="disciplinas.php" class="btn btn-warning w-100">
                                <i class="bi bi-book-half me-2"></i>
                                Gerir Disciplinas
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Informações Detalhadas -->
    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-clock-history me-2"></i>Últimos Professores Cadastrados</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($ultimos_professores)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-2 mb-0">Nenhum professor cadastrado ainda</p>
                            <a href="professores.php" class="btn btn-primary btn-sm mt-3">
                                <i class="bi bi-person-plus me-1"></i>Cadastrar Primeiro Professor
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($ultimos_professores as $professor): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <h6 class="mb-1">
                                            <i class="bi bi-person-circle text-primary me-2"></i>
                                            <?php echo htmlspecialchars($professor['nome_completo']); ?>
                                        </h6>
                                        <small class="text-muted">
                                            <i class="bi bi-envelope me-1"></i>
                                            <?php echo htmlspecialchars($professor['email']); ?>
                                        </small>
                                    </div>
                                    <small class="text-muted">
                                        <i class="bi bi-calendar3 me-1"></i>
                                        <?php echo format_date($professor['data_cadastro']); ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="text-center mt-3">
                            <a href="professores.php" class="btn btn-outline-primary btn-sm">
                                Ver Todos os Professores <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-bar-chart me-2"></i>Turmas com Mais Alunos</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($turmas_populares)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-2 mb-0">Nenhuma turma criada ainda</p>
                            <a href="turmas.php" class="btn btn-success btn-sm mt-3">
                                <i class="bi bi-people-fill me-1"></i>Criar Primeira Turma
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($turmas_populares as $turma): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <h6 class="mb-1">
                                            <i class="bi bi-people-fill text-success me-2"></i>
                                            <?php echo htmlspecialchars($turma['nome']); ?>
                                        </h6>
                                        <small class="text-muted">
                                            <i class="bi bi-mortarboard me-1"></i>
                                            <?php echo $turma['classe']; ?>ª Classe
                                        </small>
                                    </div>
                                    <span class="badge bg-primary rounded-pill">
                                        <?php echo $turma['total_alunos']; ?> 
                                        <?php echo $turma['total_alunos'] == 1 ? 'aluno' : 'alunos'; ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="text-center mt-3">
                            <a href="turmas.php" class="btn btn-outline-success btn-sm">
                                Ver Todas as Turmas <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Sobre o Sistema -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-info-circle me-2"></i>Sobre o Sistema</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <h6>Sistema de Gestão de Notas Escolares</h6>
                            <p class="text-muted mb-3">
                                Este sistema foi desenvolvido especificamente para a Escola Secundária Samora Moisés Machel, 
                                com o objetivo de digitalizar e automatizar o processo de lançamento e cálculo de notas dos alunos.
                            </p>
                            <ul class="list-unstyled">
                                <li><i class="bi bi-check-circle text-success me-2"></i>Cálculo automático de médias</li>
                                <li><i class="bi bi-check-circle text-success me-2"></i>Gestão de professores e turmas</li>
                                <li><i class="bi bi-check-circle text-success me-2"></i>Relatórios e cadernetas digitais</li>
                                <li><i class="bi bi-check-circle text-success me-2"></i>Interface responsiva e intuitiva</li>
                                <li><i class="bi bi-check-circle text-success me-2"></i>Sistema multi-usuário com diferentes níveis de acesso</li>
                            </ul>
                        </div>
                        <div class="col-md-4 text-center">
                            <div class="bg-light rounded p-4">
                                <i class="bi bi-mortarboard-fill text-primary" style="font-size: 4rem;"></i>
                                <h6 class="mt-3 mb-2">Sistema Escolar</h6>
                                <h5 class="text-primary mb-3">Gestão de Notas e Avaliações</h5>
                                <small class="text-muted">
                                    <i class="bi bi-geo-alt-fill me-1"></i>
                                    Beira, Moçambique
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.stat-card {
    border-radius: 0.5rem;
    padding: 1.5rem;
    position: relative;
    overflow: hidden;
    box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15);
}

.stat-card .dashboard-icon {
    position: absolute;
    right: 1rem;
    top: 1rem;
    opacity: 0.3;
    font-size: 3rem;
}

.stat-number {
    font-size: 2.5rem;
    font-weight: bold;
    margin-bottom: 0.5rem;
}

.stat-label {
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.05rem;
}

.border-left-primary {
    border-left: 4px solid #0d6efd !important;
}

.border-left-success {
    border-left: 4px solid #198754 !important;
}

.stretched-link::after {
    position: absolute;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    z-index: 1;
    content: "";
}
</style>

<?php include '../includes/footer.php'; ?>