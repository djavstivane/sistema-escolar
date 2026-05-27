<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireProfessor();

$db = new Database();
$professor_id = $_SESSION['user_id'];
$turma_id = $_GET['turma'] ?? '';

if (empty($turma_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Turma não especificada']);
    exit();
}

// Verificar se professor tem acesso a esta turma
$db->query('SELECT 1 FROM professor_turma_disciplina WHERE professor_id = :professor_id AND turma_id = :turma_id AND ano_lectivo = :ano_lectivo');
$db->bind(':professor_id', $professor_id);
$db->bind(':turma_id', $turma_id);
$db->bind(':ano_lectivo', get_current_year());

if (!$db->single()) {
    http_response_code(403);
    echo json_encode(['error' => 'Acesso negado']);
    exit();
}

// Buscar alunos da turma
$db->query('SELECT id, numero_aluno, nome_completo FROM alunos WHERE turma_id = :turma_id AND ativo = 1 ORDER BY numero_aluno ASC');
$db->bind(':turma_id', $turma_id);
$alunos = $db->resultset();

header('Content-Type: application/json');
echo json_encode($alunos);
?>
