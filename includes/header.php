<?php
$pageTitle = $pageTitle ?? 'Autoline | Workshop Management';
$activePage = $activePage ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Autoline connects customers and workshop teams for a smoother vehicle service experience.">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/autoline/assets/css/style.css">
<link rel="stylesheet" href="/autoline/assets/css/premium.css?v=2refined2">
<?php if (in_array($activePage, ["services","team","contact","careers"], true)): ?><link rel="stylesheet" href="/autoline/assets/css/public-polish.css?v=1"><?php endif; ?>
<link rel="stylesheet" href="/autoline/assets/css/autoline-dark.css?v=signature2"><link rel="stylesheet" href="/autoline/assets/css/v6-studio.css?v=1"><link rel="stylesheet" href="/autoline/assets/css/final-ui.css?v=805"></head>
<body class="public-v2 <?= $activePage === 'home' ? 'home-v2' : 'inner-v2' ?>">
<header class="site-header">
    <div class="nav-wrap">
        <a class="brand" href="/autoline/index.php" aria-label="Autoline home">
            <span class="brand-mark">A</span><span>AUTOLINE</span>
        </a>
        <button class="menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
        <nav class="main-nav" aria-label="Main navigation">
            <a class="<?= $activePage === 'home' ? 'active' : '' ?>" href="/autoline/index.php">Home</a>
            <a class="<?= $activePage === 'services' ? 'active' : '' ?>" href="/autoline/services.php">Services</a>
            <a class="<?= $activePage === 'about' ? 'active' : '' ?>" href="/autoline/about.php">About</a>
            <a class="<?= $activePage === 'team' ? 'active' : '' ?>" href="/autoline/team.php">Our Team</a>
            <a class="<?= $activePage === 'contact' ? 'active' : '' ?>" href="/autoline/contact.php">Contact</a>
            <a href="/autoline/careers.php">Careers</a>
            <a class="nav-login" href="/autoline/auth/login.php">Sign in</a>
            <a class="button button-primary nav-cta" href="/autoline/auth/register.php">Get started <span aria-hidden="true">↗</span></a>
        </nav>
    </div>
</header>
<main>
