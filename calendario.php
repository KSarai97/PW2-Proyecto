<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.html");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/calendario.css">
    <link rel="icon" type="image/png" href="img/logo.png">
    <title>Calendario de Citas</title>
</head>
<body>
    <header class="site-header">
        <nav class="navbar">
            <ul>
                <li><a href="index.php">Página principal</a></li>
                <li><a href="perfilUs.php">Perfil de usuario</a></li>
                <li><a href="perfilEspecialista.php">Perfil especialista</a></li>
                <li><a href="citas.php">Agendar citas</a></li>
                <li><a href="foro.html">Foro</a></li>
                 <li><a href="logout.php" title="Cerrar sesión">Cerrar sesión</a></li>
            </ul>
        </nav>
    </header>

    <main class="main-content">
        <div class="calendar-container">
            <div class="calendar-header">
                <h1>Calendario de citas</h1>
                <div class="month-navigation">
                    <button class="nav-btn" id="mes-anterior" aria-label="Mes anterior">&lt;</button>
                    <h2 id="mes-titulo" aria-live="polite"></h2>
                    <button class="nav-btn" id="mes-siguiente" aria-label="Mes siguiente">&gt;</button>
                </div>
            </div>

            <!-- Grilla: los días se generan en js/calendario.js -->
            <div class="calendar-grid" id="calendario-grid">
                <div class="day-label">Dom</div>
                <div class="day-label">Lun</div>
                <div class="day-label">Mar</div>
                <div class="day-label">Mié</div>
                <div class="day-label">Jue</div>
                <div class="day-label">Vie</div>
                <div class="day-label">Sáb</div>
            </div>

            <!-- Citas del mes: se generan en js/calendario.js -->
            <div class="upcoming-appointments">
                <h3 id="citas-titulo">Citas del mes</h3>
                <div id="citas-lista"></div>
            </div>
        </div>
    </main>

    <footer class="site-footer">
        <p>&copy; 2026 Brote psique. Todos los derechos reservados.</p>
    </footer>

    <script src="js/calendario.js"></script>
</body>
</html>