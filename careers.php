<?php
$pageTitle = 'Join Our Team | Autoline';
$activePage = 'careers';
require_once __DIR__ . '/includes/header.php';
?>
<section class="signature-inner careers-intro page-hero page-hero-dark"><div class="eyebrow">CAREERS AT AUTOLINE</div><h1>Build your next<br>chapter <span>with us.</span></h1><p>Interested in working with a workshop team that values good service, teamwork and continuous improvement? Send us your details.</p></section>
<section class="section careers-layout">
    <div class="careers-copy"><div class="eyebrow">JOIN OUR TEAM</div><h2>Good people make<br>great service happen.</h2><p>Submit your details and resume. Our team can review your application and contact you when a suitable opportunity is available.</p><div class="career-highlight"><span>✳</span><div><strong>One application, a new opportunity.</strong><small>Share your experience and the role you're interested in.</small></div></div></div>
    <form class="application-form" action="#" method="post" enctype="multipart/form-data" data-demo-form>
        <h2>Job application</h2><p class="form-subtitle">All fields marked with * are required.</p>
        <label for="app-name">Full name *</label><input id="app-name" name="full_name" type="text" placeholder="Your full name" required>
        <label for="app-email">Email address *</label><input id="app-email" name="email" type="email" placeholder="you@example.com" required>
        <label for="app-phone">Phone number *</label><input id="app-phone" name="phone" type="tel" placeholder="e.g. 0123456789" required>
        <label for="app-role">Position interested in *</label><select id="app-role" name="position" required><option value="">Select a position</option><option>Mechanic</option><option>Inventory Assistant</option><option>Customer Service</option><option>Workshop Assistant</option><option>Other</option></select>
        <label for="app-resume">Upload resume (PDF, DOC or DOCX) *</label><input id="app-resume" name="resume" type="file" accept=".pdf,.doc,.docx" required>
        <button class="button button-primary" type="submit">Submit application <span>↗</span></button>
        <p class="form-note">Demo form only. Secure resume upload and application processing will be implemented in a later phase.</p>
    </form>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
