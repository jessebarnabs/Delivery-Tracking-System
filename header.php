<?php
/**
 * TrackIt - shared header and navigation
 * Pages set $pageTitle and $active before including this file.
 */
$user      = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$active    = $active ?? '';
$flash     = flash_get();

function nav_class(string $key, string $active): string
{
    return $key === $active ? 'nav-link is-active' : 'nav-link';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <meta name="description" content="TrackIt - parcel tracking for small courier businesses.">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%23123a63'/><path d='M8 12l8-4 8 4v8l-8 4-8-4z' fill='none' stroke='%23f59e0b' stroke-width='2'/></svg>">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="wrap topbar-inner">
        <a class="brand" href="<?= $user ? ($user['role'] === 'dispatcher' ? 'dashboard.php' : 'rider.php') : 'index.php' ?>">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round">
                    <path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5z"/>
                    <path d="M3 7.5 12 12l9-4.5M12 12v9"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong><?= e(APP_NAME) ?></strong>
                <small>Courier tracking</small>
            </span>
        </a>

        <nav class="nav" aria-label="Main navigation">
            <?php if (!$user): ?>
                <a class="<?= nav_class('track', $active) ?>" href="index.php">Track a parcel</a>
                <a class="btn btn-primary btn-sm" href="login.php">Staff login</a>
            <?php elseif ($user['role'] === 'dispatcher'): ?>
                <a class="<?= nav_class('dashboard', $active) ?>" href="dashboard.php">Dispatcher</a>
                <a class="<?= nav_class('track', $active) ?>" href="index.php">Public tracker</a>
            <?php else: ?>
                <a class="<?= nav_class('rider', $active) ?>" href="rider.php">My deliveries</a>
                <a class="<?= nav_class('track', $active) ?>" href="index.php">Public tracker</a>
            <?php endif; ?>
        </nav>

        <?php if ($user): ?>
            <div class="account">
                <span class="user-chip">
                    <span class="avatar"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></span>
                    <span class="user-meta">
                        <strong><?= e($user['full_name']) ?></strong>
                        <small><?= e(ucfirst($user['role'])) ?></small>
                    </span>
                </span>
                <form method="post" action="logout.php" class="logout-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm">Sign out</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>

<main class="page">
<?php if ($flash): ?>
    <div class="wrap">
        <div class="alert alert-<?= e($flash['type']) ?>" role="status">
            <?= e($flash['message']) ?>
        </div>
    </div>
<?php endif; ?>
