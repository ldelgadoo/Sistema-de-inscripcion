<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div>
                <p><strong>🏫 Sistema de Inscripción Universitaria</strong></p>
                <p>© <?php echo date('Y'); ?> - Institución Pública</p>
                <p>Versión 1.0.0</p>
            </div>
            
            <div>
                <p>Usuario: <strong><?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></strong></p>
                <p>Rol: <span class="badge"><?php echo $_SESSION['usuario_rol']; ?></span></p>
                <p>Email: <?php echo $_SESSION['usuario_email']; ?></p>
            </div>
            
            <div>
                <p><strong>Contacto</strong></p>
                <p>📧 soporte@institucion.edu</p>
                <p>📞 (01) 234-5678</p>
            </div>
        </div>
    </div>
</footer>
</body>
</html>