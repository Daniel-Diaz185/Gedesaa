<?php
session_start();
/* ---------- CONEXIÓN ---------- */
$db = new PDO('mysql:host=localhost;dbname=moriii;charset=utf8mb4','root','');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

/* ---------- LOGOUT ---------- */
if(isset($_POST['logout'])){ session_destroy(); header('Location: index.php'); exit; }

/* ---------- MARCAR ENTREGADO (AJAX) ---------- */
if(isset($_GET['done'])){
    $sql=$db->prepare("UPDATE pedidos SET estado='entregado' WHERE id_pedidos=?");
    $sql->execute([$_GET['done']]);
    exit(json_encode(['ok'=>true]));
}

/* ---------- LISTAR PEDIDOS ---------- */
$pedidos = $db->query("SELECT * FROM pedidos ORDER BY id_pedidos Asc");
/* ---------- RESUMEN ---------- */
$totales   = $db->query("SELECT COUNT(*) c, SUM(total) s FROM pedidos")->fetch();
$pendiente = $db->query("SELECT COUNT(*) c FROM pedidos WHERE estado<>'entregado'")->fetchColumn();
?>
<!doctype html>
<html lang="es" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <title>Administrador | Moringa es Vida</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="stilo2.css">
</head>
<body>
<div class="d-flex">
  <!-- ========== SIDEBAR ========== -->
  <nav id="sidebar" class="p-3">
    <div class="d-flex align-items-center mb-4">
      <i class="fa-solid fa-leaf fa-2x text-success me-2"></i>
      <h5 class="mb-0 fw-bold">Moringa es Vida</h5>
    </div>
    <ul class="nav flex-column">
      <li class="nav-item mb-1"><a class="nav-link active" href="#"><i class="fa-solid fa-receipt me-2"></i>Pedidos</a></li>
    </ul>
    <form method="POST" class="mt-auto d-block">
      <button name="logout" class="btn btn-sm btn-outline-light w-100"><i class="fa-solid fa-right-from-bracket me-2"></i>Salir</button>
    </form>
  </nav>

  <!-- ========== CONTENT ========== -->
  <main class="flex-fill p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="fw-bold mb-0">Panel de administración</h2>
      <button id="themeToggle" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-circle-half-stroke"></i></button>
    </div>

    <!-- CARDS -->
    <div class="row g-3 mb-4">
      <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body d-flex align-items-center">
            <div class="card-icon bg-success text-white me-3"><i class="fa-solid fa-receipt"></i></div>
            <div>
              <h5 class="mb-0 fw-bold"><?= $totales['c'] ?></h5><small class="text-muted">Total pedidos</small>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body d-flex align-items-center">
            <div class="card-icon bg-warning text-white me-3"><i class="fa-solid fa-clock"></i></div>
            <div>
              <h5 class="mb-0 fw-bold" id="pendientes-count"><?= $pendiente ?></h5><small class="text-muted">Pendientes</small>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body d-flex align-items-center">
            <div class="card-icon bg-info text-white me-3">
              <span class="fw-bold" style="font-size:1.75rem;">Q</span>
            </div>
            <div>
              <h5 class="mb-0 fw-bold">Q <?= number_format($totales['s'],2) ?></h5><small class="text-muted">Ventas</small>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TABLE -->
    <div class="table-responsive bg-white shadow-sm rounded">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>#</th><th>Cliente</th><th>Teléfono</th><th>Dirección</th>
            <th>Total</th><th>Estado</th><th>Productos</th><th></th>
          </tr>
        </thead>
        <tbody id="tblPedidos">
        <?php foreach ($pedidos as $p):
          $items = json_decode($p['items'], true);
          $badge = match($p['estado']){
              'entregado'=>'<span class="badge badge-status bg-success">Entregado</span>',
              'enviado'  =>'<span class="badge badge-status bg-info text-white">Enviado</span>',
              'cancelado'=>'<span class="badge badge-status bg-danger">Cancelado</span>',
              default    =>'<span class="badge badge-status bg-warning text-dark">Pendiente</span>'
          };
        ?>
          <tr id="row-<?= $p['id_pedidos'] ?>">
            <td><?= $p['id_pedidos'] ?></td>
            <td><?= htmlspecialchars($p['nom']) ?></td>
            <td><?= htmlspecialchars($p['tel']) ?></td>
            <td><?= htmlspecialchars($p['direc']) ?></td>
            <td class="fw-bold">Q <?= number_format($p['total'],2) ?></td>
            <td><?= $badge ?></td>

            <!-- PRODUCTOS DIRECTOS -->
            <td>
              <?php if (!empty($items) && is_array($items)): ?>
                <ul class="list-unstyled mb-0">
                  <?php foreach ($items as $item): ?>
                    <li class="small">
                      <span class="badge bg-secondary"><?= $item['cantidad'] ?></span>
                      <?= htmlspecialchars($item['nombre']) ?>
                      <span class="text-muted">(Q <?= number_format($item['precio'],2) ?> c/u)</span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php else: ?>
                <span class="text-muted small">Sin productos</span>
              <?php endif; ?>
            </td>

            <td>
              <?php if($p['estado']==='pendiente'): ?>
                <button onclick="marcar(<?= $p['id_pedidos'] ?>)" class="btn btn-sm btn-success">Marcar entregado</button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<script>
/* ---------- MARCAR ENTREGADO ---------- */
function marcar(id){
  fetch('?done='+id)
    .then(r => r.json())
    .then(res => {
      if(res.ok){
        // 1. Actualizar badge
        const row = document.getElementById('row-'+id);
        const badge = row.querySelector('.badge-status');
        badge.className = 'badge badge-status bg-success';
        badge.textContent = 'Entregado';

        // 2. Eliminar botón solo si existe
        const btn = row.querySelector('button');
        if(btn) btn.remove();

        // 3. Actualizar contador de pendientes
        const pendientesEl = document.getElementById('pendientes-count');
        let actual = parseInt(pendientesEl.textContent, 10);
        if(actual > 0) pendientesEl.textContent = actual - 1;
      }
    });
}

/* ---------- TOGGLE DARK (persistente) ---------- */
document.getElementById('themeToggle').onclick=()=>{
  const h=document.documentElement;
  const newTheme=h.getAttribute('data-bs-theme')==='dark'?'light':'dark';
  h.setAttribute('data-bs-theme',newTheme);
  localStorage.setItem('theme',newTheme);
};
(()=>{ /* auto-activar tema guardado */
  const saved=localStorage.getItem('theme');
  if(saved==='dark') document.documentElement.setAttribute('data-bs-theme','dark');
})();
</script>
</body>
</html>