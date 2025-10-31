<?php
// docente_dashboard.php - AMACCS v7 (placeholder)
$mis_solicitudes = [
    'aprobadas' => 6,
    'pendientes' => 2,
    'rechazadas' => 1
];
$productos_mas_solicitados = [
    ['producto'=>'Cuadernos','cantidad'=>12],
    ['producto'=>'Lapices','cantidad'=>8],
    ['producto'=>'USB 8GB','cantidad'=>3]
];
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Docente Dashboard - AMACCS v7</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="p-4">
  <div class="container">
    <h1>Docente — Mis estadísticas</h1>
    <div class="row my-4">
      <div class="col-md-6">
        <div class="card p-3">
          <h5>Mis solicitudes</h5>
          <canvas id="miPie"></canvas>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card p-3">
          <h5>Productos más solicitados</h5>
          <canvas id="miBar"></canvas>
        </div>
      </div>
    </div>
  </div>

<script>
const labels = <?= json_encode(array_keys($mis_solicitudes)) ?>;
const data = <?= json_encode(array_values($mis_solicitudes)) ?>;

new Chart(document.getElementById('miPie'), {
  type: 'doughnut',
  data: { labels: labels, datasets: [{ data: data }] }
});

const prodLabels = <?= json_encode(array_column($productos_mas_solicitados,'producto')) ?>;
const prodData = <?= json_encode(array_column($productos_mas_solicitados,'cantidad')) ?>;

new Chart(document.getElementById('miBar'), {
  type: 'bar',
  data: { labels: prodLabels, datasets: [{ label: 'Cantidad', data: prodData }] }
});
</script>
</body>
</html>
