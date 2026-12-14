<?php
require_once __DIR__.'/includes/recruitment.php';
$error=r82public('contact');
$pageTitle = 'Contact Us | Autoline';
$activePage = 'contact';
require_once __DIR__ . '/includes/header.php';
?>
<section class="signature-inner contact-intro page-hero page-hero-light"><div class="eyebrow">CONTACT US</div><h1>We're here to<br><span>help you move.</span></h1><p>Have a question about a service or need help with your workshop booking? Get in touch with the Autoline team.</p></section>
<section class="section contact-layout ap-form-layout">
    <div class="contact-details"><div class="eyebrow">GET IN TOUCH</div><h2>Let's start<br>a conversation.</h2><p>Our demo service desk is available Monday to Saturday, 9:00 AM to 6:00 PM. Closed on Sundays and public holidays.</p>
        <div class="contact-detail"><span>PHONE</span><strong>+60 3 XXXX XXXX (demo)</strong></div>
        <div class="contact-detail"><span>EMAIL</span><strong>hello@autoline.example</strong></div>
        <div class="contact-detail"><span>WORKSHOP LOCATION</span><strong>Kajang, Selangor</strong></div>
        <div class="ap-map"><iframe title="Map of Kajang, Selangor" src="https://maps.google.com/maps?q=Kajang%2C%20Selangor%2C%20Malaysia&amp;z=13&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe><div class="ap-copy"><h3>Visit us</h3><p>Explore our demonstration branch areas.</p><a class="ap-location" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&amp;query=Kajang%2C+Selangor%2C+Malaysia">Kajang <span>↗</span></a><a class="ap-location" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&amp;query=Shah+Alam%2C+Selangor%2C+Malaysia">Shah Alam <span>↗</span></a><a class="ap-location" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&amp;query=Bangi%2C+Selangor%2C+Malaysia">Bangi <span>↗</span></a><small>Area locations only; no verified workshop address.</small></div></div>
    </div>
    <form class="contact-form" action="contact.php" method="post">
        <?php p5token(); r82notice($error); ?><div class="eyebrow">SEND A MESSAGE</div><h2>How can we help?</h2><p class="form-subtitle">Tell us what you need and share your preferred contact details.</p>
        <label for="contact-name">Full name</label><input id="contact-name" name="name" type="text" placeholder="Enter your name" required>
        <label for="contact-email">Email address</label><input id="contact-email" name="email" type="email" placeholder="you@example.com" required>
        <label for="contact-subject">Subject</label><select id="contact-subject" name="subject" required><option value="">Choose a topic</option><option>Service enquiry</option><option>Appointment assistance</option><option>Feedback</option><option>General enquiry</option></select>
        <label for="contact-message">Message</label><textarea id="contact-message" name="message" rows="5" placeholder="Write your message..." required></textarea>
        <button class="button button-primary" type="submit">Send message <span>↗</span></button>
        <p class="form-note">Your details are stored for administrator review. Do not include sensitive personal information.</p>
    </form>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
