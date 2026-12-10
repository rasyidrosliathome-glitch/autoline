<?php
$pageTitle = 'Our Services | Autoline';
$activePage = 'services';
require_once __DIR__ . '/includes/header.php';
$services = [
 ['01','Routine maintenance','Oil and filter changes, fluid checks and scheduled maintenance.','◉'],
 ['02','Tyre services','Tyre inspection, replacement and related tyre care.','◎'],
 ['03','Brake services','Brake inspection and replacement recommendations.','⊙'],
 ['04','Battery services','Battery health checks, testing and replacement.','ϟ'],
 ['05','Air conditioning','Air-conditioning inspection and servicing.','❄'],
 ['06','General inspection','General vehicle checks to help identify maintenance needs.','⌘'],
];
?>
<section class="signature-inner services-intro page-hero page-hero-light"><div class="eyebrow">OUR SERVICES</div><h1>Good care starts<br>with the <span>right service.</span></h1><p>Explore common vehicle maintenance and repair services. You can select the service you need when booking an appointment.</p></section>
<section class="section service-list-section">
    <div class="section-heading compact"><div><div class="eyebrow">HOW WE CAN HELP</div><h2>Services for your<br>everyday drive.</h2></div><p>Service availability, pricing and appointment slots can be confirmed with your selected workshop.</p></div>
    <div class="service-list">
    <?php foreach ($services as $service): ?>
        <article class="service-row"><div class="service-row-icon"><?= htmlspecialchars($service[3]) ?></div><div class="service-row-number"><?= htmlspecialchars($service[0]) ?></div><div class="service-row-copy"><h3><?= htmlspecialchars($service[1]) ?></h3><p><?= htmlspecialchars($service[2]) ?></p></div><span class="service-row-arrow">↗</span></article>
    <?php endforeach; ?>
    </div>
    <div class="service-note"><strong>Not sure what your vehicle needs?</strong><span>Book an inspection and let the workshop team help identify the next steps.</span><a href="/autoline/contact.php">Talk to our team ↗</a></div>
</section>
<section class="bottom-cta"><div><div class="eyebrow">BOOK WITH AUTOLINE</div><h2>Make your next service<br>a little simpler.</h2></div><a class="button button-primary button-large" href="/autoline/auth/register.php">Book a service <span>↗</span></a></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
