<?php
session_start();
require_once 'conexion.php';
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
if ($_SESSION['user']['role'] !== 'TEACHER') { die('Acceso denegado'); }

$mysqli = getConn();
$error=''; $success='';

// Crear solicitud
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_request'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    $note = trim($_POST['note']);

    if ($quantity <= 0) { 
        $error = 'La cantidad debe ser mayor que 0.'; 
    } else {
        $stmt = $mysqli->prepare('INSERT INTO requests (product_id,user_id,quantity,note) VALUES (?,?,?,?)');
        $uid = $_SESSION['user']['id'];
        $stmt->bind_param('iiis', $product_id, $uid, $quantity, $note);
        if ($stmt->execute()) { $success = '✅ Solicitud enviada correctamente.'; } 
        else { $error = 'Error al guardar: '.$mysqli->error; }
        $stmt->close();
    }
}

// Cargar productos
$products = $mysqli->query('SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id')->fetch_all(MYSQLI_ASSOC);

// Contadores
$uid = $_SESSION['user']['id'];
$total = $mysqli->query("SELECT COUNT(*) as c FROM requests WHERE user_id = $uid")->fetch_assoc()['c'];
$pend = $mysqli->query("SELECT COUNT(*) as c FROM requests WHERE user_id = $uid AND status = 'PENDIENTE'")->fetch_assoc()['c'];
$app  = $mysqli->query("SELECT COUNT(*) as c FROM requests WHERE user_id = $uid AND status = 'APROBADA'")->fetch_assoc()['c'];
$rej  = $mysqli->query("SELECT COUNT(*) as c FROM requests WHERE user_id = $uid AND status = 'RECHAZADA'")->fetch_assoc()['c'];

// Filtro
$filter = $_GET['filter'] ?? 'ALL';
$sql = 'SELECT r.*, p.name as product_name, c.name as category_name FROM requests r 
        JOIN products p ON r.product_id=p.id 
        LEFT JOIN categories c ON p.category_id=c.id
        WHERE r.user_id = ?';
if ($filter === 'PENDIENTE') $sql .= " AND r.status='PENDIENTE'";
if ($filter === 'APROBADA') $sql .= " AND r.status='APROBADA'";
if ($filter === 'RECHAZADA') $sql .= " AND r.status='RECHAZADA'";
$sql .= ' ORDER BY r.created_at DESC LIMIT 50';
$stmt = $mysqli->prepare($sql);
$stmt->bind_param('i', $uid);
$stmt->execute();
$res = $stmt->get_result();
$myreqs = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Función para badges
function badgeFor($s) {
    return match($s) {
        'PENDIENTE' => '<span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split"></i> Pendiente</span>',
        'APROBADA'  => '<span class="badge bg-success"><i class="bi bi-check-circle"></i> Aprobada</span>',
        'RECHAZADA' => '<span class="badge bg-danger"><i class="bi bi-x-circle"></i> Rechazada</span>',
        default => '<span class="badge bg-secondary">Desconocido</span>'
    };
}

// Estadísticas por categoría
$stats = $mysqli->query("
    SELECT c.name AS categoria, COUNT(r.id) AS total
    FROM requests r
    JOIN products p ON r.product_id=p.id
    LEFT JOIN categories c ON p.category_id=c.id
    WHERE r.user_id = $uid
    GROUP BY c.id
")->fetch_all(MYSQLI_ASSOC);
$chart_labels = json_encode(array_column($stats,'categoria'));
$chart_data   = json_encode(array_column($stats,'total'));
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Panel Docente - AMACCS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.5/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body { background-color:#f8f9fa; }
    .card-title i { margin-right:6px; }
  </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-dark bg-primary">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="#">AMACCS - Docente</a>
    <div class="d-flex align-items-center">
      <span class="text-white me-3"><i class="bi bi-person-circle"></i> <?=htmlspecialchars($_SESSION['user']['name'])?></span>
      <a href="logout.php" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-right"></i> Salir</a>
    </div>
  </div>
</nav>

<div class="container py-4">

  <?php if ($error): ?><div class="alert alert-danger"><?=$error?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert alert-success"><?=$success?></div><?php endif; ?>

  <!-- Tarjetas resumen -->
  <div class="row g-3 mb-4 text-center">
    <div class="col-md-3"><div class="card border-0 shadow-sm p-3 border-start border-primary border-4">
      <i class="bi bi-list-check fs-2 text-primary"></i>
      <h6>Total solicitudes</h6><h3><?=$total?></h3>
    </div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm p-3 border-start border-warning border-4">
      <i class="bi bi-hourglass-split fs-2 text-warning"></i>
      <h6>Pendientes</h6><h3><?=$pend?></h3>
    </div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm p-3 border-start border-success border-4">
      <i class="bi bi-check-circle fs-2 text-success"></i>
      <h6>Aprobadas</h6><h3><?=$app?></h3>
    </div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm p-3 border-start border-danger border-4">
      <i class="bi bi-x-circle fs-2 text-danger"></i>
      <h6>Rechazadas</h6><h3><?=$rej?></h3>
    </div></div>
  </div>

  <div class="row g-4">
    <!-- Formulario de solicitud -->
    <div class="col-md-5">
      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="card-title"><i class="bi bi-send"></i> Solicitar producto</h5>
          <form method="post" onsubmit="return validateForm();">
            <input type="hidden" name="create_request" value="1" />
            <div class="mb-3">
              <label class="form-label">Producto</label>
              <select class="form-select" name="product_id" required>
                <option value="" disabled selected>Seleccione un producto...</option>
                <?php foreach($products as $p): 
                  $status = ($p['stock'] <= 0) ? 'AGOTADO' : (($p['stock'] <= $p['min_stock']) ? 'BAJO' : 'OK');
                  $statusText = $status==='OK' ? '' : " - $status";
                ?>
                  <option value="<?=$p['id']?>" <?=$p['stock']<=0?'disabled':''?>>
                    <?=$p['name']?> (Stock <?=$p['stock']?>, <?=htmlspecialchars($p['category_name'])?>)<?=$statusText?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Cantidad</label>
              <input type="number" class="form-control" name="quantity" min="1" value="1" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Nota (opcional)</label>
              <textarea class="form-control" name="note" rows="2"></textarea>
            </div>
            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-arrow-up-circle"></i> Enviar solicitud</button>
          </form>
        </div>
      </div>

      <!-- Estado de inventario -->
      <div class="card shadow-sm mt-3">
        <div class="card-body">
          <h5 class="card-title"><i class="bi bi-box-seam"></i> Estado de inventario</h5>
          <ul class="list-group list-group-flush small">
            <?php foreach($products as $p): ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <?=htmlspecialchars($p['name'])?>
                <?php if ($p['stock'] <= 0): ?>
                  <span class="badge bg-danger">Agotado</span>
                <?php elseif ($p['stock'] <= $p['min_stock']): ?>
                  <span class="badge bg-warning text-dark">Bajo</span>
                <?php else: ?>
                  <span class="badge bg-success">Disponible</span>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>

    <!-- Solicitudes + gráfico -->
    <div class="col-md-7">
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="card-title mb-0"><i class="bi bi-clock-history"></i> Mis solicitudes recientes</h5>
            <form method="get">
              <select class="form-select form-select-sm" name="filter" onchange="this.form.submit()">
                <option value="ALL" <?=$filter==='ALL'?'selected':''?>>Todas</option>
                <option value="PENDIENTE" <?=$filter==='PENDIENTE'?'selected':''?>>Pendientes</option>
                <option value="APROBADA" <?=$filter==='APROBADA'?'selected':''?>>Aprobadas</option>
                <option value="RECHAZADA" <?=$filter==='RECHAZADA'?'selected':''?>>Rechazadas</option>
              </select>
            </form>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
              <thead class="table-light">
                <tr>
                  <th>ID</th><th>Producto</th><th>Categoría</th><th>Cant.</th><th>Estado</th><th>Nota</th><th>Fecha</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($myreqs as $r): ?>
                  <tr>
                    <td><?=$r['id']?></td>
                    <td><?=htmlspecialchars($r['product_name'])?></td>
                    <td><?=htmlspecialchars($r['category_name'])?></td>
                    <td><?=$r['quantity']?></td>
                    <td><?=badgeFor($r['status'])?></td>
                    <td><?=htmlspecialchars($r['note'])?></td>
                    <td><small><?=$r['created_at']?></small></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Gráfico -->
      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="card-title"><i class="bi bi-pie-chart"></i> Solicitudes por categoría</h5>
          <canvas id="chartRequests" height="150"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function validateForm() {
  const qty = document.querySelector('[name="quantity"]').value;
  if (qty <= 0) {
    alert('La cantidad debe ser mayor a 0');
    return false;
  }
  return true;
}

new Chart(document.getElementById('chartRequests'), {
  type: 'pie',
  data: {
    labels: <?=$chart_labels?>,
    datasets: [{
      data: <?=$chart_data?>,
      backgroundColor: ['#0d6efd','#ffc107','#198754','#dc3545','#6c757d'],
    }]
  },
  options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});
</script>

</body>
</html>
