<?php
$currentUser = $currentUser ?? null;
$pageTitle = $pageTitle ?? 'Rent & Return';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> – Rent & Return</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&family=Fraunces:opsz,wght@9..144,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
  <header class="site-header">
    <div class="wrap">
      <a href="/" class="logo">
        <img src="/assets/images/logo.png" alt="Rent &amp; Return" style="height: 38px;">
      </a>
      <nav class="nav">
        <a href="/listings">Browse</a>
        <?php if ($currentUser): ?>
          <a href="/listings/create">List an item</a>
          <a href="/listings/my">My listings</a>
          <a href="/dashboard">Dashboard</a>
          <a href="/requests">My requests</a>
          <a href="/profile">Profile</a>
          <a href="/logout" class="btn btn-ghost btn-sm">Logout</a>
        <?php else: ?>
          <a href="/login">Log in</a>
          <a href="/signup" class="btn">Sign up</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>
  <main class="main">
    <?= $content ?? '' ?>
  </main>
  <footer style="text-align: center; padding: 32px 20px; color: var(--color-text-muted); font-size: 0.9rem;">
    <div class="wrap">Rent &amp; Return — share what you have.</div>
  </footer>
</body>
</html>
