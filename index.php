<?php
session_start();

$conexion = new mysqli("localhost", "root", "", "moriii");
if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}

$mensaje = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $correo = trim($_POST["correo"] ?? '');
    $clave  = trim($_POST["clave"] ?? '');
    $accion = $_POST["accion"] ?? '';

    /* 1. Validación básica de campos vacíos */
    if ($correo === '' || $clave === '') {
        $mensaje = "Debes llenar correo y contraseña.";
    }
/* ---------- LOGIN ADMINISTRADOR ---------- */
if ($_SERVER["REQUEST_METHOD"] === "POST" && $_POST["accion"] === "login") {
    $correo = trim($_POST["correo"]);
    $clave  = trim($_POST["clave"]);

    // 1. Intentar como administrador
    $stmt = $conexion->prepare("SELECT id_admin FROM administradores WHERE email = ? AND pass = ? LIMIT 1");
    $stmt->bind_param("ss", $correo, $clave);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $_SESSION["admin"] = $correo;
        header("Location: admin.php");
        exit;
    }

    // 2. Si no es admin, intentar como usuario normal
    $stmt = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE email = ? AND pass = ? LIMIT 1");
    $stmt->bind_param("ss", $correo, $clave);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $_SESSION["usuario"] = $correo;
        header("Location: formulario.php");
        exit;
    }

    // 3. Si no es nadie
    $mensaje = "Usuario o contraseña incorrectos.";
}
    /* 3. Botón CREAR CUENTA */
    elseif ($accion === "save") {
        // ¿existe?
        $check = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE email = ? LIMIT 1");
        $check->bind_param("s", $correo);
        $check->execute();
        $check->store_result();

        if ($check->num_rows === 0) {
            $insert = $conexion->prepare("INSERT INTO usuarios (email, pass) VALUES (?, ?)");
            $insert->bind_param("ss", $correo, $clave);
            $insert->execute();
        }

        $_SESSION["usuario"] = $correo;
        header("Location: formulario.php");
        exit;
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="login.css">
</head>
<body>
<div class="container">
    <div class="login-card mx-auto" style="max-width:420px;">
        <div class="text-center mb-4">
            <i class="fa-solid fa-leaf fa-2x text-success"></i>
            <h4 class="mt-2 fw-bold text-dark">Iniciar Sesión</h4>
        </div>

        <?php if ($mensaje !== ''): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($mensaje) ?></div>
        <?php endif; ?>

            <form method="POST" action="">
    <div class="mb-3 input-group-icon">
        <i class="fa-solid fa-user"></i>
        <input type="text" name="correo" class="form-control" placeholder="Correo" required>
    </div>
    <div class="mb-3 input-group-icon">
        <i class="fa-solid fa-lock"></i>
        <input type="password" name="clave" class="form-control" placeholder="Contraseña" required>
    </div>
    <button type="submit" name="accion" value="login" class="btn btn-outline-admin btn-lg w-100">
        <i class="fa-solid fa-user-shield me-2"></i>Administrador
    </button>

            <button type="submit" name="accion" value="login" class="btn btn-login btn-lg w-100 mb-2">Ingresar</button>
            <button type="submit" name="accion" value="save" class="btn btn-success btn-lg w-100 mb-3">Crear cuenta</button>
  
</form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* Validación rápida del lado del cliente */
document.getElementById('loginForm').addEventListener('submit', function (e) {
    const correo = document.getElementById('correo').value.trim();
    const clave  = document.getElementById('clave').value.trim();
    if (!correo || !clave) {
        e.preventDefault();
        alert('Completa correo y contraseña antes de continuar.');
    }
});
</script>
</body>
</html>