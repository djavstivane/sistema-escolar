<?php
/**
 * Script de Instalação do Sistema Escolar
 * Escola Secundária Samora Moisés Machel
 */

// Verificar se já foi instalado
if (file_exists('config/.installed')) {
    die('Sistema já foi instalado. Para reinstalar, delete o arquivo config/.installed');
}

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';

// Processar formulários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step == 2) {
        // Testar conexão com banco
        $host = $_POST['host'] ?? 'localhost';
        $dbname = $_POST['dbname'] ?? 'escola_samora_machel';
        $username = $_POST['username'] ?? 'root';
        $password = $_POST['password'] ?? '';
        
        try {
            $pdo = new PDO("mysql:host=$host", $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Criar base de dados se não existir
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$dbname`");
            
            // Executar script SQL
            $sql = file_get_contents('database/escola.sql');
            $pdo->exec($sql);
            
            // Criar arquivo de configuração
            $config = "<?php
class Database {
    private \$host = '$host';
    private \$db_name = '$dbname';
    private \$username = '$username';
    private \$password = '$password';
    private \$conn;

    public function __construct() {
        \$this->conn = null;
        try {
            \$this->conn = new PDO(
                \"mysql:host=\" . \$this->host . \";dbname=\" . \$this->db_name . \";charset=utf8mb4\",
                \$this->username,
                \$this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException \$e) {
            die('Erro de conexão: ' . \$e->getMessage());
        }
    }

    public function query(\$query) {
        \$this->stmt = \$this->conn->prepare(\$query);
    }

    public function bind(\$param, \$value, \$type = null) {
        if (is_null(\$type)) {
            switch (true) {
                case is_int(\$value):
                    \$type = PDO::PARAM_INT;
                    break;
                case is_bool(\$value):
                    \$type = PDO::PARAM_BOOL;
                    break;
                case is_null(\$value):
                    \$type = PDO::PARAM_NULL;
                    break;
                default:
                    \$type = PDO::PARAM_STR;
            }
        }
        \$this->stmt->bindValue(\$param, \$value, \$type);
    }

    public function execute() {
        return \$this->stmt->execute();
    }

    public function resultset() {
        \$this->execute();
        return \$this->stmt->fetchAll();
    }

    public function single() {
        \$this->execute();
        return \$this->stmt->fetch();
    }

    public function rowCount() {
        return \$this->stmt->rowCount();
    }

    public function lastInsertId() {
        return \$this->conn->lastInsertId();
    }
}
?>";
            
            file_put_contents('config/database.php', $config);
            
            // Marcar como instalado
            file_put_contents('config/.installed', date('Y-m-d H:i:s'));
            
            $success = 'Sistema instalado com sucesso!';
            $step = 3;
            
        } catch (Exception $e) {
            $error = 'Erro na instalação: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalação - Sistema Escolar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="bi bi-gear-fill me-2"></i>Instalação do Sistema Escolar</h4>
                        <p class="mb-0">Sistema Escolar</p>
                    </div>
                    <div class="card-body">
                        
                        <!-- Progress Bar -->
                        <div class="progress mb-4">
                            <div class="progress-bar" style="width: <?php echo ($step/3)*100; ?>%"></div>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="bi bi-check-circle me-2"></i><?php echo $success; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($step == 1): ?>
                            <!-- Passo 1: Verificações -->
                            <h5>Passo 1: Verificações do Sistema</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Requisitos PHP:</h6>
                                    <ul class="list-unstyled">
                                        <li>
                                            <i class="bi bi-<?php echo version_compare(PHP_VERSION, '7.4.0', '>=') ? 'check-circle text-success' : 'x-circle text-danger'; ?>"></i>
                                            PHP <?php echo PHP_VERSION; ?> (≥7.4.0)
                                        </li>
                                        <li>
                                            <i class="bi bi-<?php echo extension_loaded('pdo') ? 'check-circle text-success' : 'x-circle text-danger'; ?>"></i>
                                            PDO Extension
                                        </li>
                                        <li>
                                            <i class="bi bi-<?php echo extension_loaded('pdo_mysql') ? 'check-circle text-success' : 'x-circle text-danger'; ?>"></i>
                                            PDO MySQL Extension
                                        </li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6>Permissões de Arquivos:</h6>
                                    <ul class="list-unstyled">
                                        <li>
                                            <i class="bi bi-<?php echo is_writable('config/') ? 'check-circle text-success' : 'x-circle text-danger'; ?>"></i>
                                            Pasta config/ (escrita)
                                        </li>
                                        <li>
                                            <i class="bi bi-<?php echo file_exists('database/escola.sql') ? 'check-circle text-success' : 'x-circle text-danger'; ?>"></i>
                                            Arquivo escola.sql
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            
                            <div class="text-end">
                                <a href="?step=2" class="btn btn-primary">
                                    Próximo <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                            
                        <?php elseif ($step == 2): ?>
                            <!-- Passo 2: Configuração do Banco -->
                            <h5>Passo 2: Configuração do Banco de Dados</h5>
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Servidor MySQL:</label>
                                            <input type="text" class="form-control" name="host" value="localhost" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Nome da Base de Dados:</label>
                                            <input type="text" class="form-control" name="dbname" value="escola_samora_machel" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Usuário MySQL:</label>
                                            <input type="text" class="form-control" name="username" value="root" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Senha MySQL:</label>
                                            <input type="password" class="form-control" name="password" placeholder="Deixe vazio para XAMPP">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>
                                    <strong>Para XAMPP:</strong> Usuário: root, Senha: (vazio)
                                </div>
                                
                                <div class="text-end">
                                    <button type="submit" class="btn btn-success">
                                        <i class="bi bi-database-fill-add me-2"></i>Instalar Sistema
                                    </button>
                                </div>
                            </form>
                            
                        <?php elseif ($step == 3): ?>
                            <!-- Passo 3: Conclusão -->
                            <h5>Passo 3: Instalação Concluída!</h5>
                            
                            <div class="alert alert-success">
                                <h6><i class="bi bi-check-circle me-2"></i>Sistema instalado com sucesso!</h6>
                                <p class="mb-0">O sistema está pronto para uso.</p>
                            </div>
                            
                            <div class="card">
                                <div class="card-header">
                                    <h6>Dados de Acesso Padrão:</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <strong>Administrador:</strong><br>
                                            Email: admin@escola.mz<br>
                                            Senha: admin123
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Professor (teste):</strong><br>
                                            Email: professor@escola.mz<br>
                                            Senha: prof123
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="alert alert-warning mt-3">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <strong>Importante:</strong> Altere as senhas padrão após o primeiro acesso!
                            </div>
                            
                            <div class="text-center">
                                <a href="index.php" class="btn btn-primary btn-lg">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Acessar Sistema
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
