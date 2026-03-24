<?php // pages/faq.php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'FAQ — EduSkill Marketplace';
$role = 'public';
$faqs = [
  'Learners' => [
    ['How do I enrol in a course?','Browse courses, click "View Details", then click "Enrol Now". You must be logged in to enrol. Payment is processed securely and you will receive an official receipt.'],
    ['Can I get a refund?','Refund requests must be made within 24 hours of enrolment. Contact support with your receipt number.'],
    ['How do I get my certificate?','Certificates are issued upon course completion as determined by your training provider.'],
    ['Is my payment secure?','Yes. All payments are processed using 256-bit SSL encryption. We do not store your card details.'],
    ['How do I write a course review?','After completing a course, go to My Enrolments and click "Write Review" next to the completed course.'],
  ],
  'Training Providers' => [
    ['How long does registration approval take?','The Ministry Officer reviews applications within 3–5 working days. You will receive an email once a decision is made.'],
    ['What documents do I need to register?','You need your Company Registration Certificate (SSM) and optionally an accreditation document (MQA, HRDC, etc.).'],
    ['How do I list a course?','Once approved, log in to your Provider Dashboard and click "+ Add New Course". Fill in the details and set status to Active.'],
    ['When do I receive payment?','Payment reconciliation details are handled through the Ministry. Contact support for payout scheduling.'],
    ['Can I edit a course after publishing?','Yes. Go to My Courses, click Edit on any course, make changes and save.'],
  ],
  'Technical' => [
    ['What browsers are supported?','EduSkill works on Chrome, Firefox, Edge, and Safari. We recommend using the latest version.'],
    ['I forgot my password. What do I do?','Click "Forgot Password?" on the login page and enter your registered email. You will receive a reset link.'],
    ['Can I use EduSkill on mobile?','Yes, EduSkill is fully responsive and works on smartphones and tablets.'],
  ],
];
include '../includes/header.php';
?>

<!-- Hero -->
<div style="background:var(--black);padding:48px 0;text-align:center;">
  <div class="container">
    <div class="label-caps" style="color:var(--red);margin-bottom:8px;">Help Center</div>
    <h2 style="color:#fff;margin-bottom:20px;">Frequently Asked Questions</h2>
    <div style="display:flex;max-width:520px;margin:0 auto;gap:0;">
      <input type="text" id="faqSearch" class="form-control" placeholder="Search FAQs..." style="border-radius:6px 0 0 6px;border-right:none;">
      <button class="btn btn-primary" style="border-radius:0 6px 6px 0;">Search</button>
    </div>
  </div>
</div>

<div class="container" style="padding:48px 24px;">
  <!-- Category tabs -->
  <div class="tabs" style="margin-bottom:32px;">
    <button class="tab-btn active" data-tab="tab-all">All</button>
    <?php foreach(array_keys($faqs) as $cat): ?>
    <button class="tab-btn" data-tab="tab-<?=md5($cat)?>"><?=$cat?></button>
    <?php endforeach; ?>
  </div>

  <!-- All FAQs -->
  <div id="tab-all" class="tab-content active" style="max-width:760px;margin:0 auto;">
    <?php foreach($faqs as $cat=>$items): ?>
    <div style="margin-bottom:32px;">
      <div class="label-caps" style="color:var(--red);margin-bottom:16px;"><?=$cat?></div>
      <div class="accordion">
        <?php foreach($items as $faq): ?>
        <div class="accordion-item">
          <div class="accordion-header"><?=htmlspecialchars($faq[0])?><span class="accordion-icon"><i class="fas fa-chevron-down" style="font-size:10px"></i></span></div>
          <div class="accordion-body"><?=htmlspecialchars($faq[1])?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <?php foreach($faqs as $cat=>$items): ?>
  <div id="tab-<?=md5($cat)?>" class="tab-content" style="max-width:760px;margin:0 auto;">
    <div class="accordion">
      <?php foreach($items as $faq): ?>
      <div class="accordion-item">
        <div class="accordion-header"><?=htmlspecialchars($faq[0])?><span class="accordion-icon"><i class="fas fa-chevron-down" style="font-size:10px"></i></span></div>
        <div class="accordion-body"><?=htmlspecialchars($faq[1])?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>

  <!-- Contact CTA -->
  <div style="text-align:center;margin-top:48px;padding:32px;background:var(--black);border-radius:12px;">
    <h3 style="color:#fff;margin-bottom:8px;">Still Need Help?</h3>
    <p style="color:rgba(255,255,255,0.5);margin-bottom:20px;font-size:14px;">Can't find your answer? Our support team is happy to assist you.</p>
    <a href="about.php#contact" class="btn btn-primary">Contact Support <i class="fas fa-arrow-right"></i></a>
  </div>
</div>

<script>
document.getElementById('faqSearch').addEventListener('input', function() {
  const q = this.value.toLowerCase();
  document.querySelectorAll('.accordion-item').forEach(item => {
    item.style.display = item.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
});
</script>
<?php include '../includes/footer.php'; ?>
