<?php // includes/footer.php ?>
<footer style="background:var(--black);color:#fff;padding:48px 0 24px;margin-top:auto;">
  <div class="container">
    <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:40px;margin-bottom:40px;">
      <div>
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
          <img src="<?=APP_URL?>/assets/img/brand-logo.png" alt="EduSkill" class="brand-logo-img">
          <span style="font-size:18px;font-weight:700;display:none;">EduSkill<span style="color:var(--red);">MS</span></span>
        </div>
        <p style="font-size:13px;color:rgba(255,255,255,0.5);line-height:1.7;max-width:280px;">
          A Ministry of Human Resources initiative — empowering Malaysians through verified short courses and professional training.
        </p>
      </div>
      <div>
        <div class="label-caps" style="color:rgba(255,255,255,0.4);margin-bottom:16px;">Quick Links</div>
        <div style="display:flex;flex-direction:column;gap:10px;">
          <a href="<?=APP_URL?>/index.php" style="color:rgba(255,255,255,0.6);font-size:13px;text-decoration:none;">Home</a>
          <a href="<?=APP_URL?>/pages/courses.php" style="color:rgba(255,255,255,0.6);font-size:13px;text-decoration:none;">Browse Courses</a>
          <a href="<?=APP_URL?>/pages/about.php" style="color:rgba(255,255,255,0.6);font-size:13px;text-decoration:none;">About EMS</a>
          <a href="<?=APP_URL?>/pages/faq.php" style="color:rgba(255,255,255,0.6);font-size:13px;text-decoration:none;">FAQ</a>
          <a href="<?=APP_URL?>/pages/contact.php" style="color:rgba(255,255,255,0.6);font-size:13px;text-decoration:none;">Contact</a>
        </div>
      </div>
      <div>
        <div class="label-caps" style="color:rgba(255,255,255,0.4);margin-bottom:16px;">For Providers</div>
        <div style="display:flex;flex-direction:column;gap:10px;">
          <a href="<?=APP_URL?>/auth/register_provider.php" style="color:rgba(255,255,255,0.6);font-size:13px;text-decoration:none;">Register Organisation</a>
          <a href="<?=APP_URL?>/auth/login_provider.php" style="color:rgba(255,255,255,0.6);font-size:13px;text-decoration:none;">Provider Login</a>
          <a href="<?=APP_URL?>/pages/terms.php" style="color:rgba(255,255,255,0.6);font-size:13px;text-decoration:none;">Terms of Use</a>
        </div>
      </div>
      <div>
        <div class="label-caps" style="color:rgba(255,255,255,0.4);margin-bottom:16px;">Contact</div>
        <div style="display:flex;flex-direction:column;gap:10px;font-size:13px;color:rgba(255,255,255,0.6);">
          <span><i class="fas fa-envelope"></i> support@ems.gov.my</span>
          <span><i class="fas fa-phone"></i> 03-8888 0000</span>
          <span><i class="fas fa-clock"></i> Mon–Fri, 9am–5pm</span>
        </div>
      </div>
    </div>
    <div style="border-top:1px solid rgba(255,255,255,0.1);padding-top:20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
      <p style="font-size:12px;color:rgba(255,255,255,0.35);">© <?=date('Y')?> Ministry of Human Resources Malaysia. All rights reserved.</p>
      <div style="display:flex;gap:20px;">
        <a href="<?=APP_URL?>/pages/privacy.php" style="font-size:12px;color:rgba(255,255,255,0.4);text-decoration:none;">Privacy Policy</a>
        <a href="<?=APP_URL?>/pages/terms.php" style="font-size:12px;color:rgba(255,255,255,0.4);text-decoration:none;">Terms of Use</a>
      </div>
    </div>
  </div>
</footer>
<script src="<?=APP_URL?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body>
</html>
