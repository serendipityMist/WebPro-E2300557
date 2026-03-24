<?php // pages/privacy.php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Privacy Policy'; $role = 'public';
include '../includes/header.php';
$sections = [
  ['Information We Collect','We collect information you provide directly to us, such as your name, email address, phone number, and payment details when you register or enrol in courses. We also collect usage data to improve our platform.'],
  ['How We Use Your Information','We use your information to process enrolments and payments, send official receipts, notify you about course updates, improve our platform services, and comply with legal obligations under Malaysian law.'],
  ['Information Sharing','We do not sell your personal information. We share information only with approved training providers for course delivery purposes, payment processors for transaction handling, and government authorities when required by law.'],
  ['Data Security','We implement industry-standard security measures including SSL encryption, secure password hashing, and regular security audits to protect your personal information from unauthorized access.'],
  ['Cookies','We use cookies to maintain your session, remember your preferences (such as theme settings), and analyze platform usage. You can disable cookies in your browser settings, though some features may not function properly.'],
  ['Data Retention','We retain your account information for as long as your account is active. You may request deletion of your data by contacting our support team, subject to legal retention requirements.'],
  ['Your Rights','Under the Personal Data Protection Act 2010 (PDPA) of Malaysia, you have the right to access, correct, and delete your personal data. To exercise these rights, contact us at privacy@ems.gov.my.'],
  ['Third-Party Links','Our platform may contain links to third-party websites. We are not responsible for the privacy practices of these websites and encourage you to review their privacy policies.'],
  ['Changes to This Policy','We may update this Privacy Policy from time to time. We will notify you of significant changes by email or through a notice on our platform.'],
  ['Contact','For privacy-related enquiries, contact our Data Protection Officer at privacy@ems.gov.my or write to us at Ministry of Human Resources Malaysia, Putrajaya.'],
];
?>
<div style="background:var(--black);padding:40px 0;text-align:center;">
  <div class="container">
    <h2 style="color:#fff;">Privacy Policy</h2>
    <p style="color:rgba(255,255,255,0.4);font-size:13px;margin-top:8px;">Last updated: <?=date('d F Y')?> &nbsp;|&nbsp; Compliant with Malaysia PDPA 2010</p>
  </div>
</div>
<div class="container" style="padding:48px 24px;">
  <div style="display:grid;grid-template-columns:220px 1fr;gap:32px;align-items:start;">
    <div class="card" style="position:sticky;top:80px;padding:16px;">
      <div class="label-caps" style="margin-bottom:12px;">Contents</div>
      <?php foreach($sections as $i=>$s): ?>
      <a href="#ps-<?=$i?>" style="display:block;font-size:12px;padding:6px 8px;color:var(--text-2);text-decoration:none;border-radius:4px;transition:all 0.2s;" onmouseover="this.style.background='var(--bg)';this.style.color='var(--red)'" onmouseout="this.style.background='';this.style.color='var(--text-2)'"><?=$i+1?>. <?=$s[0]?></a>
      <?php endforeach; ?>
    </div>
    <div>
      <div class="alert alert-info mb-24"><i class="fas fa-shield-alt"></i><span>This Privacy Policy describes how the Ministry of Human Resources Malaysia collects, uses, and protects your personal data through the EduSkill Marketplace System.</span></div>
      <?php foreach($sections as $i=>$s): ?>
      <div id="ps-<?=$i?>" style="margin-bottom:32px;padding-bottom:32px;border-bottom:1px solid var(--border);">
        <h4 style="border-left:3px solid var(--red);padding-left:12px;margin-bottom:12px;"><?=$i+1?>. <?=htmlspecialchars($s[0])?></h4>
        <p style="font-size:14px;color:var(--text-2);line-height:1.8;"><?=htmlspecialchars($s[1])?></p>
      </div>
      <?php endforeach; ?>
      <div style="text-align:center;padding:24px;background:var(--bg);border-radius:10px;">
        <p style="font-size:13px;color:var(--text-3);">Privacy concerns? <a href="contact.php">Contact our Data Protection Officer</a></p>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
