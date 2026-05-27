<?php
// Funções Auxiliares do Sistema
session_start();

// Verificar se o usuário está logado
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
}

// Verificar se é administrador
function isAdmin() {
    return isLoggedIn() && $_SESSION['user_type'] === 'admin';
}

// Verificar se é professor
function isProfessor() {
    return isLoggedIn() && $_SESSION['user_type'] === 'professor';
}

// Redirecionar se não estiver logado
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../index.php');
        exit();
    }
}

// Redirecionar se não for admin
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ../index.php');
        exit();
    }
}

// Redirecionar se não for professor
function requireProfessor() {
    if (!isProfessor()) {
        header('Location: ../index.php');
        exit();
    }
}

// Limpar dados de entrada
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Validar email
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Gerar senha hash
function hash_password($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

// Verificar senha
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

// Calcular média das ACs
function calcular_media_acs($ac1, $ac2, $ac3) {
    if ($ac1 !== null && $ac2 !== null && $ac3 !== null) {
        return round(($ac1 + $ac2 + $ac3) / 3, 2);
    }
    return null;
}

// Calcular nota de frequência
function calcular_nota_frequencia($media_acs, $apt) {
    if ($media_acs !== null && $apt !== null) {
        return round(($media_acs + $apt) / 2, 2);
    }
    return null;
}

// Determinar situação do aluno
function determinar_situacao($nota_frequencia) {
    if ($nota_frequencia === null) return 'Incompleto';
    if ($nota_frequencia >= 10) return 'Aprovado';
    if ($nota_frequencia >= 7) return 'Admitido a Exame';
    return 'Reprovado';
}

// Formatar data para exibição
function format_date($date) {
    return date('d/m/Y', strtotime($date));
}

// Formatar data e hora para exibição
function format_datetime($datetime) {
    return date('d/m/Y H:i', strtotime($datetime));
}

// Obter ano letivo atual
function get_current_year() {
    return date('Y');
}

// Obter trimestre atual baseado no mês
function get_current_trimestre() {
    $month = date('n');
    if ($month >= 2 && $month <= 4) return 1;
    if ($month >= 5 && $month <= 8) return 2;
    if ($month >= 9 && $month <= 11) return 3;
    return 1; // Janeiro = preparação para o 1º trimestre
}
?>
