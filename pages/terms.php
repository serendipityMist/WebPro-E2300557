<?php // pages/terms.php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Terms of Use'; $role = 'public';
include '../includes/header.php';
$sections = [
  ['Acceptance of Terms','By accessing and using the EduSkill Marketplace System (EMS), you accept and agree to be bound by these Terms of Use. If you do not agree, please do not use this platform.'],
  ['User Accounts','You are responsible for maintaining the confidentiality of your account credentials. You agree to notify us immediately of any unauthorized use of your account. EMS reserves the right to terminate accounts that violate these terms.'],
  ['Training Provider Obligations','Approved training providers must ensure all course information is accurate and up to date. Providers are responsible for delivering courses as described. Misleading course listings may result in account suspension.'],
  ['Learner Obligations','Learners must provide accurate registration information. Enrolled courses are for personal use only. Sharing or reselling course access is strictly prohibited.'],
  ['Payments and Refunds','All payments are processed securely. Refund requests must be submitted within 24 hours of enrolment. Refunds are subject to approval and will be processed within 7-14 working days.'],
  ['Intellectual Property','All content on EMS, including course materials, logos, and platform design, is the intellectual property of the Ministry of Human Resources Malaysia. Unauthorized reproduction is prohibited.'],
  ['Limitation of Liability','EMS is provided on an "as is" basis. The Ministry of Human Resources shall not be liable for any damages arising from use of this platform beyond what is required by applicable law.'],
  ['Governing Law','These terms are governed by the laws of Malaysia. Any disputes shall be subject to the exclusive jurisdiction of the courts of Malaysia.'],
  ['Changes to Terms','We reserve the right to modify these terms at any time. Continued use of EMS after changes constitutes acceptance of the new terms.'],
  ['Contact','For questions about these terms, contact us at legal@ems.gov.my'],
];
?>
<div style="background:var(--black);padding:40px 0;text-align:center;">
  <div class="container">
    <h2 style="color:#fff;">Terms of Use</h2>
    <p style="color:rgba(255,255,255,0.4);font-size:13px;margin-top:8px;">Last updated: <?=date('d F Y')?></p>
  </div>
</div>
<div class="container" style="padding:48px 24px;">
  <div style="display:grid;grid-template-columns:220px 1fr;gap:32px;align-items:start;">
    <!-- TOC -->
    <div class="card" style="position:sticky;top:80px;padding:16px;">
      <div class="label-caps" style="margin-bottom:12px;">Contents</div>
      <?php foreach($sections as $i=>$s): ?>
      <a href="#section-<?=$i?>" style="display:block;font-size:12px;padding:6px 8px;color:var(--text-2);text-decoration:none;border-radius:4px;transition:all 0.2s;" onmouseover="this.style.background='var(--bg)';this.style.color='var(--red)'" onmouseout="this.style.background='';this.style.color='var(--text-2)'"><?=$i+1?>. <?=$s[0]?></a>
      <?php endforeach; ?>
    </div>
    <!-- Content -->
    <div>
      <?php foreach($sections as $i=>$s): ?>
      <div id="section-<?=$i?>" style="margin-bottom:32px;padding-bottom:32px;border-bottom:1px solid var(--border);">
        <h4 style="border-left:3px solid var(--red);padding-left:12px;margin-bottom:12px;"><?=$i+1?>. <?=htmlspecialchars($s[0])?></h4>
        <p style="font-size:14px;color:var(--text-2);line-height:1.8;"><?=htmlspecialchars($s[1])?></p>
      </div>
      <?php endforeach; ?>
      <div style="text-align:center;padding:24px;background:var(--bg);border-radius:10px;">
        <p style="font-size:13px;color:var(--text-3);">Questions about these terms? <a href="contact.php">Contact us</a></p>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
