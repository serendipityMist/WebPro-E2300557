<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Contact Us';
$role = 'public';
$msg = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = clean($_POST['name']    ?? '');
    $email   = clean($_POST['email']   ?? '');
    $subject = clean($_POST['subject'] ?? '');
    $message = clean($_POST['message'] ?? '');
    if (!$name || !$email || !$message) { $error = 'Please fill in all required fields.'; }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $error = 'Please enter a valid email address.'; }
    else { $msg = 'success'; }
}
include '../includes/header.php';
?>

<!-- Hero -->
<div style="background:var(--black);padding:48px 0;text-align:center;">
  <div class="container">
    <div class="label-caps" style="color:var(--red);margin-bottom:8px;">Get In Touch</div>
    <h2 style="color:#fff;margin-bottom:12px;">Contact Us</h2>
    <p style="color:rgba(255,255,255,0.5);font-size:14px;max-width:480px;margin:0 auto;">Have a question or need help? Our support team is ready to assist you on any working day.</p>
  </div>
</div>

<div class="container" style="padding:48px 24px;">
  <div class="grid-2" style="gap:40px;align-items:start;">

    <!-- Contact Form -->
    <div class="card card-red-top">
      <h4 style="margin-bottom:20px;">Send Us a Message</h4>

      <?php if($msg==='success'): ?>
      <div class="alert alert-success mb-16">
        <i class="fas fa-check-circle"></i>
        <span>Your message has been sent successfully. We will get back to you within 2 working days.</span>
      </div>
      <?php endif; ?>
      <?php if($error): ?>
      <div class="alert alert-danger mb-16">
        <i class="fas fa-exclamation-triangle"></i>
        <span><?=htmlspecialchars($error)?></span>
      </div>
      <?php endif; ?>

      <form method="POST">
        <div class="form-group">
          <label class="form-label">Full Name <span class="req">*</span></label>
          <input type="text" name="name" class="form-control" placeholder="Your full name" value="<?=htmlspecialchars($_POST['name']??'')?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Email Address <span class="req">*</span></label>
          <input type="email" name="email" class="form-control" placeholder="you@example.com" value="<?=htmlspecialchars($_POST['email']??'')?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Subject</label>
          <select name="subject" class="form-control">
            <option>General Enquiry</option>
            <option>Provider Registration Help</option>
            <option>Payment Issue</option>
            <option>Technical Support</option>
            <option>Account Problem</option>
            <option>Other</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Message <span class="req">*</span></label>
          <textarea name="message" class="form-control" rows="5" placeholder="How can we help you?" data-max-chars="1000" required><?=htmlspecialchars($_POST['message']??'')?></textarea>
          <div style="text-align:right;"><span class="char-counter text-sm text-muted">0/1000</span></div>
        </div>
        <button type="submit" class="btn btn-primary btn-full btn-lg">
          <i class="fas fa-paper-plane"></i> Send Message
        </button>
      </form>
    </div>

    <!-- Contact Info -->
    <div style="display:flex;flex-direction:column;gap:16px;">
      <?php foreach([
        ['fas fa-envelope','Email Support','support@ems.gov.my','mailto:support@ems.gov.my','Typical response within 2 working days'],
        ['fas fa-phone','Phone','03-8888 0000','tel:0388880000','Monday – Friday, 9:00 AM – 5:00 PM'],
        ['fas fa-map-marker-alt','Address','Ministry of Human Resources Malaysia, Putrajaya 62530','#','Federal Government Administrative Centre'],
        ['fas fa-clock','Office Hours','Monday – Friday','#','9:00 AM to 5:00 PM (closed on public holidays)'],
      ] as $c): ?>
      <a href="<?=$c[3]?>" class="card" style="display:flex;gap:16px;align-items:flex-start;padding:20px;text-decoration:none;color:var(--text);transition:transform 0.2s,box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
        <div style="width:44px;height:44px;background:rgba(31,163,74,0.14);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
          <i class="<?=$c[0]?>" style="color:var(--red);font-size:18px;"></i>
        </div>
        <div>
          <div class="label-caps" style="margin-bottom:4px;"><?=$c[1]?></div>
          <div style="font-size:14px;font-weight:600;"><?=$c[2]?></div>
          <div style="font-size:12px;color:var(--text-3);margin-top:2px;"><?=$c[4]?></div>
        </div>
      </a>
      <?php endforeach; ?>

      <!-- Ministry Banner -->
      <div class="card" style="background:var(--black);border:none;padding:20px;">
        <div style="display:flex;gap:12px;align-items:center;margin-bottom:8px;">
          <i class="fas fa-landmark" style="color:var(--red);font-size:20px;"></i>
          <span style="color:#fff;font-weight:600;font-size:13px;">Official Government Platform</span>
        </div>
        <p style="color:rgba(255,255,255,0.5);font-size:12px;line-height:1.6;">EduSkill is an official initiative of the Ministry of Human Resources Malaysia. All provider registrations are verified by ministry officers.</p>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
