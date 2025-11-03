<?php
session_start();
$guardado = null; // Evita warning

/* ---------- 0. Recibir carrito UNA sola vez y guardarlo para el segundo POST ---------- */
if (isset($_POST['cart'])) {
    $cart = json_decode($_POST['cart'], true);
    if (!is_array($cart) || !$cart) { header('Location: formulario.php'); exit; }
    $total = array_sum(array_column($cart,'subtotal'));
} elseif (isset($_POST['cartHidden'])) {
    $cart = json_decode($_POST['cartHidden'], true);
    if (!is_array($cart) || !$cart) { header('Location: formulario.php'); exit; }
    $total = array_sum(array_column($cart,'subtotal'));
} else {
    header('Location: formulario.php'); exit;
}
/* ---------- 0. Recibir carrito UNA sola vez y guardarlo para el segundo POST ---------- */
if (isset($_POST['cart'])) {
    $cart = json_decode($_POST['cart'], true);
} elseif (isset($_POST['cartHidden'])) {
    $cart = json_decode($_POST['cartHidden'], true);
} else {
    header('Location: formulario.php'); exit;
}
if (!is_array($cart) || !$cart) { header('Location: formulario.php'); exit; }
$total = array_sum(array_column($cart,'subtotal'));
$_SESSION['cart'] = $cart;   // ← opcional, pero lo dejamos por si lo usas después
/* ---------- 1. Guardar pedido (cuando lleguen los datos personales) ---------- */
if (isset($_POST['nombre'])) {
    $db = new PDO('mysql:host=localhost;dbname=moriii;charset=utf8mb4','root','');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sql = "INSERT INTO pedidos (nom, dpi, tel, direc, total, items)
            VALUES (?,?,?,?,?,?)";
    $stmt = $db->prepare($sql);
    $stmt->execute([
        $_POST['nombre'],
        $_POST['dpi'],
        $_POST['tel'],
        $_POST['direc'],
        $total,
        json_encode($cart, JSON_UNESCAPED_UNICODE)
    ]);
    $idPedido = $db->lastInsertId();
    $guardado = [
        'id'    => $idPedido,
        'nombre'=> htmlspecialchars($_POST['nombre']),
        'total' => number_format($total,2)
    ];
}
?>
<!doctype html>
<html lang="es" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <title>Finalizar pedido | Moringa es Vida</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css " rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css ">
  <link rel="stylesheet" href="carrito.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark" style="background-color: var(--primary);">
  <div class="container">
    <a class="navbar-brand" href="#"><i class="fa-solid fa-leaf"></i> Moringa es Vida</a>
    <div class="d-flex gap-2">
      <a href="formulario.php" class="btn btn-sm btn-outline-light">
        <i class="fa-solid fa-shop me-1"></i> Regresar a la tienda
      </a>
      <button id="themeToggle" class="btn btn-sm btn-outline-light">
        <i class="fa-solid fa-circle-half-stroke"></i>
      </button>
    </div>
  </div>
</nav>

<div class="container my-4">
<?php if ($guardado): /* ---------- Pedido guardado ---------- */ ?>
  <div class="alert alert-success">
    <h5><i class="fa-solid fa-check-circle"></i> ¡Pedido registrado!</h5>
    <p>Tu número de orden es <strong>#<?= $guardado['id'] ?></strong><br>
       Total: <strong>Q <?= $guardado['total'] ?></strong></p>
    <p>En unos segundos se abrirá WhatsApp para que envíes tu pedido.</p>
  </div>
  <?php
  $items = implode('%0A', array_map(function($p){
      return "{$p['cantidad']}x {$p['nombre']} = Q{$p['subtotal']}";
  }, $cart));
  $msg  = "*Nuevo Pedido*%0A%0A";
  $msg .= "*Cliente:* ".urlencode($_POST['nombre'])."%0A";
  $msg .= "*DPI:* ".$_POST['dpi']."%0A";
  $msg .= "*Teléfono:* ".$_POST['tel']."%0A";
  $msg .= "*Dirección:* ".urlencode($_POST['direc'])."%0A%0A";
  $msg .= "*Productos:*%0A".$items."%0A%0A";
  $msg .= "*Total:* Q".number_format($total,2)."%0A%0A";
  ?>
  <script>
    window.open('https://wa.me/50247799763?text= <?= $msg ?>','_blank');
  </script>
  <div class="text-center mt-3">
    <a href="formulario.php" class="btn btn-primary">Volver a la tienda</a>
  </div>

<?php else: /* ---------- Formulario ---------- */ ?>
  <h4><i class="fa-solid fa-user"></i> Datos de envío</h4>
  <form method="POST">
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">Nombre completo</label><input name="nombre" class="form-control" required></div>
      <div class="col-md-6"><label class="form-label">DPI</label><input name="dpi" class="form-control" maxlength="9" required></div>
      <div class="col-md-6"><label class="form-label">Teléfono</label><input name="tel" class="form-control" maxlength="9" required></div>
      <div class="col-md-6"><label class="form-label">Dirección</label><input name="direc" class="form-control" required></div>
    </div>

    <h5 class="mt-4">Resumen de tu pedido</h5>
    <ul class="list-group mb-3">
      <?php foreach ($cart as $p): ?>
        <li class="list-group-item d-flex justify-content-between">
          <span><?= $p['cantidad'] ?> x <?= htmlspecialchars($p['nombre']) ?></span>
          <strong>Q <?= number_format($p['subtotal'],2) ?></strong>
        </li>
      <?php endforeach; ?>
      <li class="list-group-item d-flex justify-content-between">
        <span>Total</span><strong class="fs-5">Q <?= number_format($total,2) ?></strong>
      </li>
    </ul>

    <input type="hidden" name="cartHidden" value="<?= htmlspecialchars(json_encode($cart)) ?>">
      <button type="submit" class="btn btn-success btn-lg">
        <i class="fa-brands fa-whatsapp"></i> Confirmar y enviar pedido
      </button>
    </div>
  </form>
<?php endif; ?>
</div>

<script>
/* ---------- TOGGLE DARK + GUARDAR ---------- */
document.getElementById('themeToggle').onclick = () => {
  const h = document.documentElement;
  const newTheme = h.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
  h.setAttribute('data-bs-theme', newTheme);
  localStorage.setItem('theme', newTheme);
};

/* ---------- APLICAR TEMA GUARDADO ---------- */
(function () {
  const saved = localStorage.getItem('theme');
  if (saved === 'dark') document.documentElement.setAttribute('data-bs-theme', 'dark');
})();
</script>
</body>
</html>