<?php
$pageTitle = 'Contact Us | Autoline';
$activePage = 'contact';
require_once __DIR__ . '/includes/header.php';
?>
<section class="signature-inner contact-intro page-hero page-hero-light"><div class="eyebrow">CONTACT US</div><h1>We're here to<br><span>help you move.</span></h1><p>Have a question about a service or need help with your workshop booking? Get in touch with the Autoline team.</p></section>
<section class="section contact-layout">
    <div class="contact-details"><div class="eyebrow">GET IN TOUCH</div><h2>Let's start<br>a conversation.</h2><p>Our workshop contact information can be updated here once your proposed workshop location and business details are confirmed.</p>
        <div class="contact-detail"><span>PHONE</span><strong>To be updated</strong></div>
        <div class="contact-detail"><span>EMAIL</span><strong>To be updated</strong></div>
        <div class="contact-detail"><span>WORKSHOP LOCATION</span><strong>To be updated</strong></div>
        <div class="map-placeholder"><span>⌖</span><strong>Workshop location</strong><small>Location map will be added here.</small></div>
    </div>
    <form class="contact-form" action="#" method="post" data-demo-form>
        <div class="eyebrow">SEND A MESSAGE</div><h2>How can we help?</h2>
        <label for="contact-name">Full name</label><input id="contact-name" name="name" type="text" placeholder="Enter your name" required>
        <label for="contact-email">Email address</label><input id="contact-email" name="email" type="email" placeholder="you@example.com" required>
        <label for="contact-subject">Subject</label><input id="contact-subject" name="subject" type="text" placeholder="What is this about?" required>
        <label for="contact-message">Message</label><textarea id="contact-message" name="message" rows="5" placeholder="Write your message..." required></textarea>
        <button class="button button-primary" type="submit">Send message <span>↗</span></button>
        <p class="form-note">Demo form only. Message submission will be connected in a later development phase.</p>
    </form>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
