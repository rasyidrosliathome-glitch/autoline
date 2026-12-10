<?php
$pageTitle = 'Join Our Team | Autoline';
$activePage = 'careers';
require_once __DIR__ . '/includes/header.php';
?>
<section class="signature-inner careers-intro page-hero page-hero-dark"><div class="eyebrow">CAREERS AT AUTOLINE</div><h1>Build your next<br>chapter <span>with us.</span></h1><p>Interested in working with a workshop team that values good service, teamwork and continuous improvement? Send us your details.</p></section>
<section class="section careers-layout ap-form-layout">
    <div class="careers-copy"><div class="eyebrow">GROW WITH US</div><h2>Your talent.<br>Your next journey.</h2><p>Build your skills alongside a team passionate about automotive care.</p><img class="ap-career-photo" src="https://images.unsplash.com/photo-1625047509248-ec889cbff17f?auto=format&amp;fit=crop&amp;w=1000&amp;q=85" alt="Automotive workshop"><div class="ap-benefits"><span>Technical training</span><span>Supportive team</span><span>Career development</span><span>Staff discounts</span></div><h3>Explore opportunities</h3><button type="button" class="ap-job" data-position="Mechanic"><strong>Automotive Technician</strong><small>Kajang · Full-time ↗</small></button><button type="button" class="ap-job" data-position="Inventory Assistant"><strong>Inventory Assistant</strong><small>Shah Alam · Full-time ↗</small></button><button type="button" class="ap-job" data-position="Workshop Assistant"><strong>Workshop Assistant</strong><small>Bangi · Full-time ↗</small></button><p class="ap-note">Illustrative vacancies and benefits for the demo.</p></div><form class="application-form" action="#" method="post" enctype="multipart/form-data" data-demo-form>
        <div class="eyebrow">TAKE THE FIRST STEP</div><h2>Start your journey.</h2><p class="form-subtitle">All fields marked with * are required.</p>
        <label for="app-name">Full name *</label><input id="app-name" name="full_name" type="text" placeholder="Your full name" required>
        <label for="app-email">Email address *</label><input id="app-email" name="email" type="email" placeholder="you@example.com" required>
        <label for="app-phone">Phone number *</label><input id="app-phone" name="phone" type="tel" placeholder="e.g. 0123456789" required>
        <label for="app-role">Position interested in *</label><select id="app-role" name="position" required><option value="">Select a position</option><option>Mechanic</option><option>Inventory Assistant</option><option>Customer Service</option><option>Workshop Assistant</option><option>Other</option></select>
        <label for="app-resume">Upload resume (PDF, DOC or DOCX) *</label><input class="ap-upload" id="app-resume" name="resume" type="file" accept=".pdf,.doc,.docx" required>
        <button class="button button-primary" type="submit">Submit application <span>↗</span></button>
        <p class="form-note">Demo form only. Secure resume upload and application processing will be implemented in a later phase.</p>
    </form>
</section>
<script>document.querySelectorAll('[data-position]').forEach(b=>b.addEventListener('click',()=>{document.getElementById('app-role').value=b.dataset.position;document.getElementById('app-name').focus();}));</script><?php require_once __DIR__ . '/includes/footer.php'; ?>
