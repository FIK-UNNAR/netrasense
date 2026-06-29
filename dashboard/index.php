<?php
session_start();
if (isset($_SESSION['token'])) {
    header('Location: dashboard.php');
    exit;
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $ch = curl_init('http://localhost:8000/api/v1/auth/login');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode(['username' => $username, 'password' => $password]),
    ]);
    $res  = json_decode(curl_exec($ch), true);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 200 && $res['success']) {
        $_SESSION['token']    = $res['data']['token'];
        $_SESSION['username'] = $username;
        $_SESSION['role']     = $res['data']['role'];
        header('Location: dashboard.php');
        exit;
    } else {
        $error = $res['detail'] ?? 'Login gagal. Coba lagi.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NetraSense — Login</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-900 to-slate-800 flex items-center justify-center p-4">

<div class="w-full max-w-sm">
  <!-- Logo -->
  <div class="text-center mb-8">
    <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-emerald-500 mb-4">
      <svg class="w-9 h-9 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/>
      </svg>
    </div>
    <h1 class="text-2xl font-bold text-white">NetraSense</h1>
    <p class="text-slate-400 text-sm mt-1">IoT Sensor Dashboard</p>
  </div>

  <!-- Card -->
  <div class="bg-slate-800 border border-slate-700 rounded-2xl p-8 shadow-2xl">
    <h2 class="text-lg font-semibold text-white mb-6">Masuk ke Dashboard</h2>

    <?php if ($error): ?>
    <div class="bg-red-500/10 border border-red-500/30 text-red-400 text-sm rounded-lg p-3 mb-4">
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
      <div>
        <label class="block text-sm text-slate-400 mb-1.5">Username</label>
        <input type="text" name="username" required
          class="w-full bg-slate-900 border border-slate-700 text-white rounded-lg px-4 py-2.5
                 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent
                 placeholder:text-slate-600 text-sm"
          placeholder="admin">
      </div>
      <div>
        <label class="block text-sm text-slate-400 mb-1.5">Password</label>
        <input type="password" name="password" required
          class="w-full bg-slate-900 border border-slate-700 text-white rounded-lg px-4 py-2.5
                 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent
                 placeholder:text-slate-600 text-sm"
          placeholder="••••••••">
      </div>
      <button type="submit"
        class="w-full bg-emerald-500 hover:bg-emerald-400 text-white font-medium py-2.5 rounded-lg
               transition-colors text-sm mt-2">
        Masuk
      </button>
    </form>

    <p class="text-center text-slate-500 text-xs mt-6">
      <a href="api_docs.php" class="hover:text-slate-300 transition-colors">Lihat dokumentasi API publik →</a>
    </p>
  </div>
</div>

</body>
</html>