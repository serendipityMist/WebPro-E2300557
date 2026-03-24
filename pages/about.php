<?php // pages/about.php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'About EduSkill'; $role = 'public';
$contactMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = clean($_POST['name']    ?? '');
    $email   = clean($_POST['email']   ?? '');
    $subject = clean($_POST['subject'] ?? '');
    $message = clean($_POST['message'] ?? '');
    if ($name && $email && $message) {
        // In production: send email
        $contactMsg = 'success';
    } else { $contactMsg = 'error'; }
}
include '../includes/header.php';
?>

<!-- Hero -->
<div style="background:var(--black);padding:64px 0;text-align:center;">
  <div class="container">
    <div class="label-caps" style="color:var(--red);margin-bottom:8px;">About Us</div>
    <h1 style="color:#fff;margin-bottom:16px;">About EduSkill Marketplace</h1>
    <p style="color:rgba(255,255,255,0.6);max-width:560px;margin:0 auto;font-size:15px;line-height:1.7;">A Ministry of Human Resources Malaysia initiative to democratise access to certified training and professional development.</p>
  </div>
</div>

<!-- Mission/Vision/Values -->
<section style="padding:64px 0;">
  <div class="container">
    <div class="grid-3">
      <?php foreach([
        ['<i class="fas fa-bullseye"></i>','Our Mission','To empower Malaysian professionals with accessible, certified, and government-verified training opportunities through a unified digital marketplace.'],
        ['<i class="fas fa-binoculars"></i>','Our Vision','To be the leading platform for professional upskilling in Malaysia, bridging learners with quality training providers nationwide.'],
        ['<i class="fas fa-gem"></i>','Our Values','Integrity, transparency, and excellence in everything we do — from provider verification to learner support.'],
      ] as $v): ?>
      <div class="card card-hover" style="text-align:center;padding:32px;">
        <div style="font-size:48px;margin-bottom:16px;"><?=$v[0]?></div>
        <h4 style="margin-bottom:10px;"><?=$v[1]?></h4>
        <p style="font-size:13px;color:var(--text-3);line-height:1.7;"><?=$v[2]?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Contact -->
<section id="contact" style="padding:64px 0;background:var(--bg);">
  <div class="container">
    <div style="text-align:center;margin-bottom:40px;">
      <div class="label-caps" style="color:var(--red);margin-bottom:8px;">Get In Touch</div>
      <h2>Contact Us</h2>
    </div>
    <div class="grid-2" style="gap:40px;">
      <!-- Contact Form -->
      <div class="card card-red-top">
        <h4 style="margin-bottom:20px;">Send Us a Message</h4>
        <?php if($contactMsg==='success'): ?>
        <div class="alert alert-success"><span><i class="fas fa-check"></i></span><span>Your message has been sent. We'll get back to you within 2 working days.</span></div>
        <?php elseif($contactMsg==='error'): ?>
        <div class="alert alert-danger"><span><i class="fas fa-exclamation-triangle"></i></span><span>Please fill in all required fields.</span></div>
        <?php endif; ?>
        <form method="POST">
          <div class="form-group">
            <label class="form-label">Full Name <span class="req">*</span></label>
            <input type="text" name="name" class="form-control" placeholder="Your full name" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address <span class="req">*</span></label>
            <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
          </div>
          <div class="form-group">
            <label class="form-label">Subject</label>
            <select name="subject" class="form-control">
              <option>General Enquiry</option>
              <option>Provider Registration</option>
              <option>Technical Support</option>
              <option>Payment Issue</option>
              <option>Other</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Message <span class="req">*</span></label>
            <textarea name="message" class="form-control" rows="5" placeholder="How can we help you?" required></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-full btn-lg">Send Message</button>
        </form>
      </div>
      <!-- Contact Info -->
      <div style="display:flex;flex-direction:column;gap:16px;">
        <?php foreach([
          ['<i class="fas fa-envelope"></i>','Email','support@ems.gov.my','mailto:support@ems.gov.my'],
          ['<i class="fas fa-phone"></i>','Phone','+603-8888 0000','tel:+60388880000'],
          ['<i class="fas fa-building"></i>','Address','Ministry of Human Resources Malaysia, Putrajaya','#'],
          ['<i class="fas fa-clock"></i>','Office Hours','Monday – Friday, 9:00 AM – 5:00 PM','#'],
        ] as $c): ?>
        <a href="<?=$c[3]?>" class="card" style="display:flex;gap:16px;align-items:flex-start;padding:20px;text-decoration:none;color:var(--text);">
          <div style="font-size:24px;flex-shrink:0;"><?=$c[0]?></div>
          <div>
            <div class="label-caps" style="margin-bottom:4px;"><?=$c[1]?></div>
            <div style="font-size:14px;font-weight:500;"><?=$c[2]?></div>
          </div>
        </a>
        <?php endforeach; ?>
        <div class="card" style="background:var(--black);padding:20px;">
          <div style="color:rgba(255,255,255,0.5);font-size:13px;margin-bottom:8px;"><i class="fas fa-landmark"></i> Official Government Platform</div>
          <p style="color:rgba(255,255,255,0.7);font-size:13px;line-height:1.6;">EduSkill is an official initiative of the Ministry of Human Resources Malaysia under the National Human Resources Development strategy.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
