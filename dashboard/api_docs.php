<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NetraSense — API Docs</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-white min-h-screen">

<nav class="bg-slate-900 border-b border-slate-800 px-6 py-4 flex items-center justify-between">
  <span class="font-bold text-lg">NetraSense <span class="text-emerald-400">API Docs</span></span>
  <a href="index.php" class="text-sm text-slate-400 hover:text-white">Login →</a>
</nav>

<main class="max-w-4xl mx-auto px-6 py-10">

  <div class="mb-10">
    <h1 class="text-3xl font-bold mb-3">NetraSense API</h1>
    <p class="text-slate-400">API universal untuk pengiriman dan pembacaan data sensor IoT dari berbagai modul ESP.</p>
    <div class="flex gap-3 mt-4">
      <span class="bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 text-xs px-3 py-1 rounded-full">v1.0</span>
      <span class="bg-blue-500/10 text-blue-400 border border-blue-500/20 text-xs px-3 py-1 rounded-full">HTTPS</span>
      <span class="bg-purple-500/10 text-purple-400 border border-purple-500/20 text-xs px-3 py-1 rounded-full">REST</span>
    </div>
  </div>

  <!-- Base URL -->
  <section class="mb-8">
    <h2 class="text-lg font-semibold mb-3 text-slate-200">Base URL</h2>
    <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 font-mono text-emerald-400 text-sm">
      https://yourdomain.com/api/v1
    </div>
  </section>

  <!-- Autentikasi -->
  <section class="mb-8">
    <h2 class="text-lg font-semibold mb-3">Autentikasi</h2>
    <div class="space-y-4">
      <div class="bg-slate-900 border border-slate-800 rounded-xl p-5">
        <h3 class="font-medium text-slate-200 mb-2">Untuk ESP Device</h3>
        <p class="text-slate-400 text-sm mb-3">Sertakan API key di header setiap request.</p>
        <pre class="bg-slate-950 rounded-lg p-3 text-xs text-slate-300 overflow-x-auto">X-API-Key: nsk_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx</pre>
      </div>
      <div class="bg-slate-900 border border-slate-800 rounded-xl p-5">
        <h3 class="font-medium text-slate-200 mb-2">Untuk Dashboard / User</h3>
        <p class="text-slate-400 text-sm mb-3">Login dulu untuk mendapatkan JWT token, lalu sertakan di header.</p>
        <pre class="bg-slate-950 rounded-lg p-3 text-xs text-slate-300 overflow-x-auto">Authorization: Bearer eyJhbGciOiJIUzI1NiJ9...</pre>
      </div>
    </div>
  </section>

  <!-- Endpoint Cards -->
  <?php
  $endpoints = [
    ['method'=>'POST','path'=>'/auth/login','tag'=>'Auth','desc'=>'Login user dashboard, mendapatkan JWT token.',
     'body'=>'{"username":"admin","password":"pass"}',
     'resp'=>'{"success":true,"data":{"token":"eyJ...","role":"admin"}}'],

    ['method'=>'POST','path'=>'/sensor/{module_code}/data','tag'=>'Sensor','desc'=>'ESP mengirim data sensor. Ganti {module_code} dengan: dht, soil, gas, ph, ultrasonic, ldr.',
     'body'=>'{"device_id":"ESP-01","values":{"suhu":28.5,"kelembaban":72}}',
     'resp'=>'{"success":true,"message":"Data tersimpan"}'],

    ['method'=>'GET','path'=>'/sensor/{module_code}/data','tag'=>'Sensor','desc'=>'Baca data historis sebuah sensor. Parameter: esp_id, hours (default 24), limit (default 100).',
     'body'=>null,
     'resp'=>'{"success":true,"data":{"count":10,"records":[...]}}'],

    ['method'=>'GET','path'=>'/sensor/latest','tag'=>'Sensor','desc'=>'Ambil data terbaru semua device yang boleh diakses user yang login.',
     'body'=>null,
     'resp'=>'{"success":true,"data":[{"device_id":"ESP-01","values":{...},"received_at":"2025-01-01T12:00:00"}]}'],

    ['method'=>'GET','path'=>'/devices','tag'=>'Admin','desc'=>'List semua device terdaftar. Admin only.',
     'body'=>null,
     'resp'=>'{"success":true,"data":[{"device_id":"ESP-01","name":"Kebun","module_code":"dht",...}]}'],

    ['method'=>'POST','path'=>'/devices','tag'=>'Admin','desc'=>'Daftarkan ESP device baru. Admin only.',
     'body'=>'{"device_id":"ESP-02","name":"Gudang","module_code":"soil","description":"Sensor tanah gudang"}',
     'resp'=>'{"success":true,"message":"Device berhasil didaftarkan"}'],
  ];

  $method_colors = [
    'GET'  => 'bg-blue-500/10 text-blue-400 border-blue-500/30',
    'POST' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
    'DELETE'=> 'bg-red-500/10 text-red-400 border-red-500/30',
  ];
  $tag_colors = [
    'Auth'   => 'bg-purple-500/10 text-purple-400',
    'Sensor' => 'bg-emerald-500/10 text-emerald-400',
    'Admin'  => 'bg-amber-500/10 text-amber-400',
  ];
  ?>

  <section>
    <h2 class="text-lg font-semibold mb-4">Endpoints</h2>
    <div class="space-y-4">
      <?php foreach ($endpoints as $ep): ?>
      <div class="bg-slate-900 border border-slate-800 rounded-xl overflow-hidden">
        <div class="flex items-center gap-3 px-5 py-4 border-b border-slate-800">
          <span class="text-xs font-mono font-bold border px-2 py-0.5 rounded <?= $method_colors[$ep['method']] ?>">
            <?= $ep['method'] ?>
          </span>
          <code class="text-slate-200 text-sm font-mono"><?= htmlspecialchars($ep['path']) ?></code>
          <span class="ml-auto text-xs px-2 py-0.5 rounded <?= $tag_colors[$ep['tag']] ?>">
            <?= $ep['tag'] ?>
          </span>
        </div>
        <div class="px-5 py-4 space-y-3">
          <p class="text-slate-400 text-sm"><?= htmlspecialchars($ep['desc']) ?></p>
          <?php if ($ep['body']): ?>
          <div>
            <p class="text-xs text-slate-500 mb-1">Request Body</p>
            <pre class="bg-slate-950 rounded-lg p-3 text-xs text-slate-300 overflow-x-auto"><?= htmlspecialchars($ep['body']) ?></pre>
          </div>
          <?php endif; ?>
          <div>
            <p class="text-xs text-slate-500 mb-1">Response</p>
            <pre class="bg-slate-950 rounded-lg p-3 text-xs text-slate-300 overflow-x-auto"><?= htmlspecialchars($ep['resp']) ?></pre>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Modul yang didukung -->
  <section class="mt-10">
    <h2 class="text-lg font-semibold mb-4">Modul Sensor yang Didukung</h2>
    <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
      <?php
      $modules = [
        ['code'=>'dht',        'name'=>'DHT Temp & Humidity', 'fields'=>'suhu (°C), kelembaban (%)'],
        ['code'=>'soil',       'name'=>'Soil Moisture',       'fields'=>'kelembaban_tanah (%)'],
        ['code'=>'gas',        'name'=>'MQ Gas Sensor',       'fields'=>'ppm, gas_type'],
        ['code'=>'ph',         'name'=>'pH Meter',            'fields'=>'ph, voltage (V)'],
        ['code'=>'ultrasonic', 'name'=>'Ultrasonic Distance', 'fields'=>'jarak (cm)'],
        ['code'=>'ldr',        'name'=>'LDR Light Sensor',    'fields'=>'cahaya (lux)'],
      ];
      foreach ($modules as $m): ?>
      <div class="bg-slate-900 border border-slate-800 rounded-xl p-4">
        <code class="text-emerald-400 text-sm font-mono"><?= $m['code'] ?></code>
        <p class="text-slate-300 text-sm font-medium mt-1"><?= $m['name'] ?></p>
        <p class="text-slate-500 text-xs mt-1"><?= $m['fields'] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
    <p class="text-slate-500 text-sm mt-4">
      💡 Modul baru dapat ditambahkan admin melalui tabel <code class="text-slate-400">sensor_modules</code> di database, tanpa perubahan kode API.
    </p>
  </section>

</main>
</body>
</html>