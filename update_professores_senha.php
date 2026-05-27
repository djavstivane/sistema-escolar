<?php
require_once 'config/database.php';

$db = new Database();

try {
    $db->query("ALTER TABLE professores ADD COLUMN senha_original VARCHAR(255) NULL AFTER senha");
    $db->execute();
    echo "✓ Coluna senha_original adicionada com sucesso!<br>";
    echo "<a href='admin/professores.php'>Ir para Gestão de Professores</a>";
} catch (Exception $e) {
    echo "Erro ou coluna já existe: " . $e->getMessage();
}
?>