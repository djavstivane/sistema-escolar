<?php
/**
 * Footer - Rodapé do sistema
 * Este arquivo deve ser incluído no final de todas as páginas
 */
?>
</main>

    <footer class="bg-dark text-light py-4 mt-auto">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="bi bi-mortarboard-fill me-2"></i>Sistema Escolar</h5>
                    <p class="mb-0">Sistema de Gestão de Notas e Avaliações</p>
                    <small class="text-muted">Beira, Moçambique</small>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">Desenvolvido por Engenheiro Informático: DJAVS RICARDO TIVANE</p>
                    <small class="text-muted">© <?php echo date('Y'); ?> - Todos os direitos reservados</small>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo isset($js_path) ? $js_path : '../js/main.js'; ?>"></script>
</body>
</html>