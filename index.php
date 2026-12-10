<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$dbStatus = 'Database connection not checked.';
$dbError = null;

try {
    $pdo = Database::connect();
    $dbStatus = 'Connected to the Autoline database successfully.';
} catch (PDOException $exception) {
    $dbStatus = 'Could not connect to the database.';
    $dbError = $exception->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Autoline | Workshop Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="index.php"><span class="brand-mark">A</span> AUTOLINE</a>
        <nav class="main-nav" aria-label="Main navigation">
            <a href="#services">Services</a>
            <a href="#about">About</a>
            <a href="#contact">Contact</a>
            <a class="button button-outline" href="auth/login.php">Sign in</a>
            <a class="button button-primary" href="auth/register.php">Create account</a>
        </nav>
    </header>

    <main>
        <section class="hero">
            <div class="hero-copy">
                <p class="eyebrow">SMARTER WORKSHOP MANAGEMENT</p>
                <h1>Your car deserves<br><span>better care.</span></h1>
                <p class="hero-description">
                    Book vehicle services, follow repair progress and stay informed.
                    Autoline brings your workshop experience together in one place.
                </p>
                <div class="hero-actions">
                    <a class="button button-primary" href="auth/register.php">Book a service <span aria-hidden="true">→</span></a>
                    <a class="text-link" href="#services">Explore our services</a>
                </div>
                <div class="hero-note"><span class="status-dot"></span> One platform. A smoother workshop experience.</div>
            </div>
            <div class="hero-art" role="img" aria-label="Abstract automotive workshop illustration">
                <div class="art-glow"></div>
                <div class="art-ring ring-one"></div>
                <div class="art-ring ring-two"></div>
                <div class="tool-symbol">⚙</div>
                <div class="art-label"><span>01</span> SERVICE WITH CONFIDENCE</div>
            </div>
        </section>

        <section class="feature-strip" id="services">
            <article><span class="feature-icon">01</span><h2>Easy booking</h2><p>Choose a service, date and workshop location.</p></article>
            <article><span class="feature-icon">02</span><h2>Repair updates</h2><p>Follow your vehicle's service progress.</p></article>
            <article><span class="feature-icon">03</span><h2>Clear records</h2><p>Keep service details and payment records together.</p></article>
        </section>

        <section class="about-section" id="about">
            <p class="eyebrow">ABOUT AUTOLINE</p>
            <h2>A connected experience for<br>customers and workshop teams.</h2>
            <p>Autoline is designed to connect customers, mechanics, inventory staff and administrators through one centralized workshop management system.</p>
        </section>
    </main>

    <footer id="contact">
        <div><a class="brand footer-brand" href="index.php"><span class="brand-mark">A</span> AUTOLINE</a><p>Workshop operations, connected.</p></div>
        <p>Contact details and workshop locations will be added in the next development phase.</p>
        <small>© <?= date('Y') ?> Autoline. Capstone project.</small>
    </footer>

    <div class="dev-status <?= $dbError ? 'is-error' : 'is-ok' ?>">
        <strong>Development check:</strong> <?= htmlspecialchars($dbStatus, ENT_QUOTES, 'UTF-8') ?>
        <?php if ($dbError && (($_ENV['APP_DEBUG'] ?? 'true') === 'true')): ?>
            <small><?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?></small>
        <?php endif; ?>
    </div>
</body>
</html>
