<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Se já estiver logado, redirecionar para o dashboard apropriado
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/index.php');
    } elseif (isProfessor()) {
        header('Location: professor/index.php');
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = clean_input($_POST['email']);
    $senha = clean_input($_POST['senha']);

    if (empty($email) || empty($senha)) {
        $error = 'Por favor, preencha todos os campos.';
    } elseif (!validate_email($email)) {
        $error = 'Email inválido.';
    } else {
        $db = new Database();
        $senha_hash = hash_password($senha);
        
        // Primeiro, tentar encontrar nas tabela de administradores
        $db->query('SELECT * FROM administradores WHERE email = :email AND senha = :senha');
        $db->bind(':email', $email);
        $db->bind(':senha', $senha_hash);
        $user = $db->single();
        
        if ($user) {
            // Usuário é administrador
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['nome_completo'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_type'] = 'admin';
            
            header('Location: admin/index.php');
            exit();
        }
        
        // Se não for admin, tentar encontrar na tabela de professores
        $db->query('SELECT * FROM professores WHERE email = :email AND senha = :senha AND ativo = 1');
        $db->bind(':email', $email);
        $db->bind(':senha', $senha_hash);
        $user = $db->single();
        
        if ($user) {
            // Usuário é professor
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['nome_completo'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_type'] = 'professor';
            
            header('Location: professor/index.php');
            exit();
        }
        
        // Se não encontrou em nenhuma tabela
        $error = 'Email ou senha incorretos.';
    }
}

$page_title = 'Login';
$css_path = 'css/style.css';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - SISTEMA DE GESTÃO DE NOTAS E AVALIAÇÕES PARA O ENSINO SECUNDÁRIO EM MOÇAMBIQUE</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?php echo $css_path; ?>" rel="stylesheet">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h3><i class="bi bi-mortarboard-fill me-2"></i>Sistema Escolar</h3>
                <p class="mb-0">Sistema de Gestão de Notas e Avaliações</p>
                <small>Beira, Moçambique</small>
            </div>
            
            <div class="login-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <i class="bi bi-envelope me-1"></i>Email
                        </label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                               placeholder="seu.email@exemplo.com" required>
                        <div class="invalid-feedback">
                            Por favor, insira um email válido.
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="senha" class="form-label">
                            <i class="bi bi-lock me-1"></i>Senha
                        </label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="senha" name="senha" 
                                   placeholder="Sua senha" required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback">
                            Por favor, insira sua senha.
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Entrar
                    </button>
                </form>

                <hr class="my-4">
                
                <div class="text-center">
                    <small class="text-muted">
                        <i class="bi bi-info-circle me-1"></i>
                        Para acesso, contacte o administrador do sistema
                    </small>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const password = document.getElementById('senha');
            const icon = this.querySelector('i');
            
            if (password.type === 'password') {
                password.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                password.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });

        // Form validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();
    </script>
</body>
</html>