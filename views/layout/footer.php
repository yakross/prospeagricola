    </main>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-brand">
                    <img src="logo.png" alt="ProspeAgricola" class="footer-logo">
                    <p>Sistema de Control de Inventario Agrícola</p>
                </div>
                <div class="footer-links">
                    <a href="index.php">Inicio</a>
                    <a href="mision.html">Misión</a>
                    <a href="vision.html">Visión</a>
                    <?php if (isset($_SESSION['usuario_id'])): ?>
                        <a href="logout.php">Cerrar Sesión</a>
                    <?php else: ?>
                        <a href="login.php">Iniciar Sesión</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> ProspeAgricola. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>
    
    <!-- JavaScript -->
    <script>
        // Mobile Menu Toggle
        document.getElementById('mobileMenuBtn')?.addEventListener('click', function() {
            document.getElementById('navMenu').classList.toggle('active');
            this.classList.toggle('active');
        });
        
        // Alert Dismissible
        document.querySelectorAll('.alert-dismissible .close').forEach(function(btn) {
            btn.addEventListener('click', function() {
                this.closest('.alert').remove();
            });
        });
        
        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            document.querySelectorAll('.alert-dismissible').forEach(function(alert) {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
        
        // Confirm delete actions
        document.querySelectorAll('[data-confirm]').forEach(function(el) {
            el.addEventListener('click', function(e) {
                if (!confirm(this.dataset.confirm)) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
