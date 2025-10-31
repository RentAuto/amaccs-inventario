<?php
// admin_dashboard.php - AMACCS v7 (placeholder)
// This file expects a session-based login system. It outputs JSON data inline for Chart.js.
// Replace the sample PHP arrays with real DB queries to fetch counts.
$solicitudes = [
    'aprobadas' => 24,
    'pendientes' => 8,
    'rechazadas' => 6
];
$stock_por_categoria = [
    ['categoria' => 'Papelería', 'stock' => 120],
    ['categoria' => 'Tecnología', 'stock' => 45],
    ['categoria' => 'Laboratorio', 'stock' => 30]
];
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Admin Dashboard - AMACCS v7</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <!-- Bootstrap 5 CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <!-- jsPDF for PDF export -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
</head>
<body class="p-4">
  <div class="container">
    <h1>Admin Dashboard — AMACCS v7</h1>
    <div class="row my-4">
      <div class="col-md-4">
        <div class="card p-3">
          <h5>Solicitudes</h5>
          <canvas id="solicitudesChart"></canvas>
          <div class="mt-2">
            <button id="exportPDF" class="btn btn-sm btn-primary">Exportar PDF</button>
            <button id="exportCSV" class="btn btn-sm btn-outline-secondary">Exportar CSV</button>
          </div>
        </div>
      </div>
      <div class="col-md-8">
        <div class="card p-3">
          <h5>Stock por categoría</h5>
          <canvas id="stockChart"></canvas>
        </div>
      </div>
    </div>
  </div>

<script>
const solicitudesData = <?= json_encode(array_values($solicitudes)) ?>;
const solicitudesLabels = <?= json_encode(array_keys($solicitudes)) ?>;

const stockData = <?= json_encode(array_column($stock_por_categoria, 'stock')) ?>;
const stockLabels = <?= json_encode(array_column($stock_por_categoria, 'categoria')) ?>;

new Chart(document.getElementById('solicitudesChart'), {
  type: 'doughnut',
  data: {
    labels: solicitudesLabels,
    datasets: [{ data: solicitudesData }]
  }
});

new Chart(document.getElementById('stockChart'), {
  type: 'bar',
  data: {
    labels: stockLabels,
    datasets: [{ label: 'Stock', data: stockData }]
  },
  options: { responsive: true }
});

// Export CSV
document.getElementById('exportCSV').addEventListener('click', () => {
  const rows = [
    ['Estado','Cantidad'],
    ...solicitudesLabels.map((l,i)=>[l, solicitudesData[i]])
  ];
  const csv = rows.map(r=>r.map(c=>`"${c}"`).join(',')).join('\n');
  const blob = new Blob([csv], {type: 'text/csv'});
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url; a.download = 'solicitudes.csv'; a.click();
  URL.revokeObjectURL(url);
});

// Export simple PDF using jsPDF
document.getElementById('exportPDF').addEventListener('click', async () => {
  const {{ jsPDF }} = window.jspdf;
  const doc = new jsPDF();
  doc.setFontSize(14);
  doc.text('Reporte de Solicitudes', 10, 20);
  solicitudesLabels.forEach((label, i) => {
    doc.text(`${label}: ${solicitudesData[i]}`, 10, 30 + (i*8));
  });
  doc.save('reporte_solicitudes.pdf');
});
</script>
</body>
</html>
