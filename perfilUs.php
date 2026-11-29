<?php
session_start();

require_once __DIR__ . '/Data/Conexion.php';

// Comprobar sesión
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.html");
    exit();
}

// Conectar con MongoDB
$db = Conexion::conectar();

// Buscar documento que contiene al usuario
$documento = $db->usuarios->findOne([
    'usuarios.id' => (int) $_SESSION['id_usuario']
]);

$datosUsuario = null;

if ($documento && isset($documento['usuarios'])) {
    foreach ($documento['usuarios'] as $user) {
        if ((string)$user['id'] === (string)$_SESSION['id_usuario']) {
            $datosUsuario = $user;
            break;
        }
    }
}

// Si no existe, no destruir la sesión automáticamente
if (!$datosUsuario) {
    die("No se encontraron los datos del usuario en MongoDB.");
}

$usuarioActual = $datosUsuario['usuario'];

$esEspecialista = (
    isset($datosUsuario['rol']) &&
    $datosUsuario['rol'] == '1'
);
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/perfil.css">
    <link rel="icon" type="image/png" href="img/logo.png">
    <title>Mi Perfil - Brote Psique</title>
</head>
<body>

    <header class="site-header">
        <nav class="navbar">
            <ul>
                <li><a href="index.php">Página principal</a></li>
                <li><a href="citas.php">Agendar citas</a></li>
                <li><a href="calendario.php">Calendario de citas</a></li>
                <li><a href="foro.html">Foro</a></li>
                 <li><a href="logout.php" title="Cerrar sesión">Cerrar sesión</a></li>
            </ul>
        </nav>
    </header>

    <main class="main-content">
        <div class="container">
            <div class="profile-box">
                
                <div class="profile-header">
                    <h1>Perfil de <em><?php echo htmlspecialchars($datosUsuario['usuario']); ?></em></h1>
                    <p><?php echo $esEspecialista ? "Panel de Especialista Verificado" : "Panel de Usuario Operativo"; ?></p>
                </div>

                <?php if (isset($mensajeExito)): ?>
                    <p style="color: green; text-align: center; font-weight: bold;"><?php echo $mensajeExito; ?></p>
                <?php endif; ?>

                <!-- Vista y Formulario de Gestión Integrado en el mismo PHP -->
                <div class="profile-image">
                    <img src="<?php echo htmlspecialchars($datosUsuario['avatar'] ?? 'foto_perfil/default.png'); ?>" alt="Foto de perfil" width="150" height="150" style="border-radius: 50%; object-fit: cover;">
                </div>

                <form action="perfil.php" method="POST" autocomplete="off">
                    <fieldset>
                        <legend>Información personal</legend>
                        <div class="field">
                            <label for="fname">Nombre(s):</label>
                            <input type="text" id="fname" name="fname" value="<?php echo htmlspecialchars($datosUsuario['nombre'] ?? ''); ?>" required>
                        </div>
                        <div class="field">
                            <label for="id_apP">Apellido paterno:</label>
                            <input type="text" id="id_apP" name="id_apP" value="<?php echo htmlspecialchars($datosUsuario['apellido_paterno'] ?? ''); ?>">
                        </div>
                        <div class="field">
                            <label for="id_apM">Apellido materno:</label>
                            <input type="text" id="id_apM" name="id_apM" value="<?php echo htmlspecialchars($datosUsuario['apellido_materno'] ?? ''); ?>">
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Información de acceso</legend>
                        <div class="field">
                            <label for="id_email">Correo electrónico:</label>
                            <input type="email" id="id_email" name="id_email" value="<?php echo htmlspecialchars($datosUsuario['email'] ?? ''); ?>" required>
                        </div>
                        <div class="field">
                            <label for="id_pass">Nueva contraseña (opcional):</label>
                            <input type="password" id="id_pass" name="id_pass" placeholder="Dejar en blanco para mantener la actual">
                        </div>
                    </fieldset>

                    <!-- Secciones personalizadas condicionales según el rol -->
                    <?php if ($esEspecialista): ?>
                        <fieldset>
                            <legend>Detalles Profesionales (Especialista)</legend>
                            <p><strong>Especialidad:</strong> Psicología Clínica / Terapia Cognitivo-Conductual</p>
                            <p><strong>Modalidad:</strong> Presencial y En línea</p>
                        </fieldset>
                    <?php endif; ?>

                    <fieldset>
                        <legend>Acciones de la cuenta</legend>
                        <div class="button-group" style="display: flex; gap: 10px; justify-content: center;">
                            <button type="submit" name="modificar" value="1" style="background-color: #3f6b5e; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer;">Guardar Cambios</button>
                            <button type="submit" name="eliminar" value="1" onclick="return confirm('¿Estás seguro de eliminar tu cuenta?');" style="background-color: #a85858; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer;">Eliminar Cuenta</button>
                        </div>
                    </fieldset>
                </form>

            </div>
        </div>
    </main>

    <footer class="site-footer">
        <p>&copy; 2026 Brote psique. Todos los derechos reservados.</p>
    </footer>

</body>
</html>