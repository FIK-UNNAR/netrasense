<?php
session_start();
if (!isset($_SESSION['token'])) { header('Location: index.php'); exit; }

$token    = $_SESSION['token'];
$username = $_SESSION['username'];
$role     = $_SESSION['role'];
$api_base = 'http://localhost:8000/api/v1';

// Ambil data latest semua device yang diizinkan
function apiGet(string $url, string $token): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ["Authorization: Bearer $token"],
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    return json_decode($res, true) ?? [];
}

$latest = apiGet("$api_base/sensor/latest", $token);
$devices_data = $latest['data'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NetraSense Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-slate-950 text-white min-h-screen">

<!-- Navbar -->
<nav class="bg-slate-900 border-b border-slate-800 px-6 py-4 flex items-center justify-between">
  <div class="flex items-center gap-3">
    <div class="w-8 h-8 bg-emerald-500 rounded-lg flex items-center justify-center">
      <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/>
      </svg>
    </div>
    <span class="font-bold text-lg">NetraSense</span>
    <span class="text-slate-500 text-sm hidden md:inline">/ Dashboard</span>
  </div>
  <div class="flex items-center gap-4">
    <?php if ($role === 'admin'): ?>
    <a href="admin.php" class="text-sm text-slate-400 hover:text-white transition-colors">Admin</a>
    <?php endif; ?>
    <span class="text-slate-400 text-sm"><?= htmlspecialchars($username) ?></span>
    <a href="logout.php"
       class="text-sm bg-slate-800 hover:bg-slate-700 px-3 py-1.5 rounded-lg transition-colors">
      Keluar
    </a>
  </div>
</nav>

<!-- Main -->
<main class="p-6 max-w-7xl mx-auto">

  <!-- Header -->
  <div class="flex items-center justify-between mb-6">
    <div>
      <h1 class="text-xl font-bold">Sensor Overview</h1>
      <p class="text-slate-400 text-sm mt-0.5">Data terbaru dari semua device aktif</p>
    </div>
    <button onclick="location.reload()"
      class="flex items-center gap-2 bg-slate-800 hover:bg-slate-700 px-4 py-2 rounded-lg text-sm transition-colors">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
      </svg>
      Refresh
    </button>
  </div>

  <!-- Device Cards -->
  <?php if (empty($devices_data)): ?>
  <div class="text-center py-20 text-slate-500">
    <p class="text-lg">Belum ada device yang bisa diakses</p>
    <p class="text-sm mt-2">Minta admin untuk memberikan akses device ke akun Anda</p>
  </div>
  <?php else: ?>
  <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 mb-8">
    <?php foreach ($devices_data as $dev):
      $values = $dev['values'] ?? [];
      $ts     = $dev['received_at'] ?? null;
      $online = $ts && (strtotime($ts) > time() - 300); // online jika data < 5 menit
    ?>
    <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 hover:border-slate-700 transition-colors">
      <div class="flex items-start justify-between mb-4">
        <div>
          <h3 class="font-semibold text-white"><?= htmlspecialchars($dev['name']) ?></h3>
          <p class="text-slate-500 text-xs mt-0.5"><?= htmlspecialchars($dev['device_id']) ?></p>
        </div>
        <div class="flex items-center gap-1.5">
          <div class="w-2 h-2 rounded-full <?= $online ? 'bg-emerald-400 animate-pulse' : 'bg-slate-600' ?>"></div>
          <span class="text-xs <?= $online ? 'text-emerald-400' : 'text-slate-500' ?>">
            <?= $online ? 'Online' : 'Offline' ?>
          </span>
        </div>
      </div>

      <!-- Nilai sensor -->
      <div class="space-y-2">
        <?php if (empty($values)): ?>
          <p class="text-slate-600 text-sm">Belum ada data</p>
        <?php else:
          foreach ($values as $key => $val): ?>
          <div class="flex items-center justify-between bg-slate-800/50 rounded-lg px-3 py-2">
            <span class="text-slate-400 text-sm capitalize"><?= htmlspecialchars(str_replace('_',' ',$key)) ?></span>
            <span class="text-white font-mono font-medium text-sm">
              <?= is_numeric($val) ? number_format((float)$val, 1) : htmlspecialchars($val) ?>
            </span>
          </div>
          <?php endforeach; endif; ?>
      </div>

      <!-- Timestamp & tombol detail -->
      <div class="flex items-center justify-between mt-4 pt-3 border-t border-slate-800">
        <span class="text-slate-600 text-xs">
          <?= $ts ? date('d/m H:i', strtotime($ts)) : 'Tidak ada data' ?>
        </span>
        <button
          onclick="loadChart('<?= htmlspecialchars($dev['device_id']) ?>', '<?= htmlspecialchars($dev['module_code']) ?>')"
          class="text-xs text-emerald-400 hover:text-emerald-300 transition-colors">
          Lihat grafik →
        </button>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Chart Area -->
  <div id="chart-section" class="hidden bg-slate-900 border border-slate-800 rounded-xl p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="font-semibold" id="chart-title">Grafik Sensor</h2>
      <div class="flex items-center gap-2">
        <select id="hours-select" onchange="refreshChart()"
          class="bg-slate-800 border border-slate-700 text-slate-300 text-sm rounded-lg px-3 py-1.5">
          <option value="6">6 jam</option>
          <option value="24" selected>24 jam</option>
          <option value="48">48 jam</option>
          <option value="168">7 hari</option>
        </select>
        <button onclick="document.getElementById('chart-section').classList.add('hidden')"
          class="text-slate-500 hover:text-white text-sm">✕</button>
      </div>
    </div>
    <canvas id="sensor-chart" height="80"></canvas>
  </div>
  <?php endif; ?>

</main>

<script>
let currentDevice = null, currentModule = null, chart = null;

async function loadChart(deviceId, moduleCode) {
  currentDevice = deviceId;
  currentModule = moduleCode;
  await refreshChart();
}

async function refreshChart() {
  if (!currentDevice) return;
  const hours = document.getElementById('hours-select').value;
  const res = await fetch(
    `/api_proxy.php?module=${currentModule}&esp_id=${currentDevice}&hours=${hours}`
  );
  const json = await res.json();
  if (!json.success) return;

  const records = json.data.records.reverse();
  const labels  = records.map(r => new Date(r.received_at).toLocaleTimeString('id-ID'));

  // Ambil semua field numerik
  const fields = records.length > 0
    ? Object.keys(records[0].values).filter(k => typeof records[0].values[k] === 'number')
    : [];

  const colors = ['#10b981','#3b82f6','#f59e0b','#ef4444','#8b5cf6'];
  const datasets = fields.map((field, i) => ({
    label: field.replace(/_/g,' '),
    data:  records.map(r => r.values[field]),
    borderColor: colors[i % colors.length],
    backgroundColor: colors[i % colors.length] + '20',
    fill: true,
    tension: 0.4,
    pointRadius: 2,
  }));

  document.getElementById('chart-title').textContent =
    `${currentDevice} — ${currentModule.toUpperCase()}`;
  document.getElementById('chart-section').classList.remove('hidden');

  if (chart) chart.destroy();
  chart = new Chart(document.getElementById('sensor-chart'), {
    type: 'line',
    data: { labels, datasets },
    options: {
      responsive: true,
      plugins: { legend: { labels: { color: '#94a3b8' } } },
      scales: {
        x: { ticks: { color: '#475569', maxTicksLimit: 12 }, grid: { color: '#1e293b' } },
        y: { ticks: { color: '#475569' },                    grid: { color: '#1e293b' } }
      }
    }
  });
}
</script>

</body>
</html>