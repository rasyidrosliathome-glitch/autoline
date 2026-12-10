<?php
$pageTitle = 'Autoline | Better Care for Every Journey';
$activePage = 'home';
require_once __DIR__ . '/includes/header.php';
?>
<section class="home-hero">
    <div class="hero-content">
        <div class="eyebrow"><span class="eyebrow-line"></span> YOUR WORKSHOP, CONNECTED</div>
        <h1>Better care for<br><span>every journey.</span></h1>
        <p class="hero-lead">From booking a service to tracking every repair update, Autoline makes taking care of your vehicle simple, clear and convenient.</p>
        <div class="hero-actions">
            <a class="button button-primary button-large" href="/autoline/auth/register.php">Book a service <span>↗</span></a>
            <a class="button button-glass button-large" href="/autoline/services.php">Explore services</a>
        </div>
        <div class="hero-proof"><span class="proof-check">✓</span> A simpler way to manage your vehicle care</div>
    </div>
    <div class="hero-visual">
        <div class="hero-image"></div>
        <div class="image-shade"></div>
        <div class="visual-tag tag-top"><span class="tag-dot"></span> WORKSHOP CARE, REIMAGINED</div>
        <div class="visual-card">
            <div class="visual-card-icon">⌁</div>
            <div><strong>Stay in the know</strong><small>Follow your service progress in one place.</small></div>
            <span class="card-arrow">↗</span>
        </div>
        <div class="visual-number">01 <span> / 04</span></div>
    </div>
</section>

<section class="trust-row">
    <p>ONE CONNECTED EXPERIENCE</p>
    <div><span>01</span> Easy booking</div>
    <div><span>02</span> Clear updates</div>
    <div><span>03</span> Service history</div>
    <div><span>04</span> Convenient payments</div>
</section>

<section class="section section-services" id="services">
    <div class="section-heading">
        <div><div class="eyebrow">WHAT WE DO</div><h2>Care that keeps<br>you moving.</h2></div>
        <p>From routine maintenance to essential repairs, find the service your vehicle needs with a smoother booking experience.</p>
    </div>
    <div class="service-grid">
        <article class="service-card"><div class="service-icon">◉</div><span class="service-index">01 / MAINTENANCE</span><h3>Oil & filter change</h3><p>Keep your engine running smoothly with routine oil and filter maintenance.</p><a href="/autoline/services.php">Discover service <span>↗</span></a></article>
        <article class="service-card"><div class="service-icon">◎</div><span class="service-index">02 / TYRES</span><h3>Tyre services</h3><p>Get support with tyre inspection, replacement and essential tyre care.</p><a href="/autoline/services.php">Discover service <span>↗</span></a></article>
        <article class="service-card"><div class="service-icon">⌘</div><span class="service-index">03 / INSPECTION</span><h3>Vehicle inspection</h3><p>Identify potential issues and understand what your vehicle needs next.</p><a href="/autoline/services.php">Discover service <span>↗</span></a></article>
    </div>
    <div class="center-action"><a class="button button-dark" href="/autoline/services.php">View all services <span>→</span></a></div>
</section>

<section class="journey-section">
    <div class="journey-photo"></div>
    <div class="journey-copy"><div class="eyebrow">A BETTER WORKSHOP JOURNEY</div><h2>Know what's happening<br>with your vehicle.</h2><p>Autoline brings your service details, repair updates and payment records together. No more guessing about what's next.</p><ul class="tick-list"><li>Book a service at your convenience</li><li>Receive updates as work progresses</li><li>Review additional repair quotations</li><li>Keep your service history accessible</li></ul><a class="button button-primary" href="/autoline/auth/register.php">Get started <span>↗</span></a></div>
</section>

<section class="bottom-cta"><div><div class="eyebrow">YOUR NEXT SERVICE STARTS HERE</div><h2>Ready for a smoother<br>workshop experience?</h2></div><a class="button button-primary button-large" href="/autoline/auth/register.php">Create your account <span>↗</span></a></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
