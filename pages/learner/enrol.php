<?php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('learner');
$user   = Auth::user();
$courseId = (int)($_GET['course_id'] ?? 0);
$receiptNo = clean($_GET['receipt'] ?? '');
$printReceipt = ($_GET['print'] ?? '') === '1';

$course = null;
$receipt = null;
$step    = $receiptNo ? 'success' : 'payment';
$error   = '';

// When viewing a previously paid receipt (from "My Receipts"),
// load the enrolment + course/provider details.
if ($receiptNo) {
  $enrolment = DB::row(
    "SELECT e.*, c.title as course_title, p.org_name as provider_name
     FROM enrolments e
     JOIN courses c ON c.id=e.course_id
     JOIN providers p ON p.id=c.provider_id
     WHERE e.learner_id=? AND e.status='paid' AND e.receipt_no=?
     ORDER BY e.enrolled_at DESC
     LIMIT 1",
    [$user['id'], $receiptNo]
  );

  if (!$enrolment) {
    header("Location: ".APP_URL."/pages/learner/enrolments.php?msg=receipt_not_found");
    exit;
  }

  $courseId = (int)($enrolment['course_id'] ?? 0);
  $receipt = [
    'receipt_no' => $enrolment['receipt_no'],
    'txn_id'     => $enrolment['transaction_id'],
    'date'       => date('d M Y H:i', strtotime($enrolment['enrolled_at'] ?? 'now')),
    'course'     => $enrolment['course_title'],
    'provider'   => $enrolment['provider_name'],
    'amount'     => $enrolment['amount_paid'],
    'method'     => $enrolment['payment_method'],
  ];
}

// Normal "enrol & pay" flow requires an active course.
if (!$receiptNo) {
  $course = DB::row(
    "SELECT c.*,p.org_name as provider_name,p.id as pid
     FROM courses c
     JOIN providers p ON p.id=c.provider_id
     WHERE c.id=? AND c.status='active'",
    [$courseId]
  );
  if (!$course) {
    header("Location: ".APP_URL."/pages/courses.php");
    exit;
  }
}

// Already enrolled? (payment flow only)
if ($step === 'payment') {
  if (DB::row("SELECT id FROM enrolments WHERE learner_id=? AND course_id=?", [$user['id'], $courseId])) {
    header("Location: ".APP_URL."/pages/learner/enrolments.php?msg=already_enrolled");
    exit;
  }
}

if ($step === 'payment' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cardName  = clean($_POST['card_name']  ?? '');
    $cardNo    = clean($_POST['card_no']    ?? '');
    $expiry    = clean($_POST['expiry']     ?? '');
    $cvv       = $_POST['cvv'] ?? '';

    if (!$cardName || strlen(preg_replace('/\s/','',$cardNo)) < 16 || !$expiry || strlen($cvv) < 3) {
        $error = 'Please fill in all payment details correctly.';
    } else {
        // Simulate payment success
        $receiptNo = generateReceiptNo();
        $txnId     = strtoupper(bin2hex(random_bytes(6)));
        DB::insert("INSERT INTO enrolments (learner_id,course_id,provider_id,receipt_no,amount_paid,payment_method,transaction_id,status) VALUES (?,?,?,?,?,'card',?,'paid')",
            [$user['id'], $courseId, $course['pid'], $receiptNo, $course['price'], $txnId]);
        DB::execute("UPDATE courses SET total_enrolled=total_enrolled+1 WHERE id=?", [$courseId]);
        // Notification
        DB::insert( "INSERT INTO notifications (user_id,type,title,message) VALUES (?,'enrolment','Enrolment Confirmed',?)", 
        [$user['id'], "You have successfully enrolled in ".$course['title']]
          );
        $receipt = ['receipt_no'=>$receiptNo,'txn_id'=>$txnId,'date'=>date('d M Y H:i'),'course'=>$course['title'],'provider'=>$course['provider_name'],'amount'=>$course['price'],'method'=>'Credit/Debit Card'];
        $step = 'success';
    }
}
$pageTitle = 'Enrol in Course';
$role = 'learner';
include '../../includes/header.php';
?>

<div class="container-sm" style="padding:32px 24px;">
  <div class="breadcrumb">
    <a href="<?=APP_URL?>/pages/courses.php">Courses</a><span class="sep">›</span>
    <a href="<?=APP_URL?>/pages/course_detail.php?id=<?=$courseId?>"><?=htmlspecialchars(($course['title'] ?? ($receipt['course'] ?? ''))) ?></a><span class="sep">›</span>
    <span class="current"><?=$step==='success'?'Receipt':'Payment'?></span>
  </div>

  <?php if($step === 'payment'): ?>
  <!-- Payment Form -->
  <div style="display:grid;grid-template-columns:1fr 300px;gap:24px;align-items:start;">
    <div class="card card-red-top">
      <h3 style="margin-bottom:4px;"><i class="fas fa-credit-card" style="color:var(--red)"></i> Pay with Credit Card</h3>
      <p style="font-size:13px;color:var(--text-3);margin-bottom:20px;">256-bit SSL encrypted. Your card details are never stored.</p>

      <!-- Credit Card Preview -->
      <div style="background:linear-gradient(135deg, rgba(31,163,74,0.18) 0%, rgba(0,0,0,0.25) 55%, rgba(31,163,74,0.10) 100%);border:1px solid rgba(255,255,255,0.12);border-radius:12px;padding:16px 16px 14px;margin-bottom:20px;position:relative;overflow:hidden;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
          <div style="display:flex;gap:10px;align-items:center;">
            <div style="width:34px;height:34px;border-radius:12px;background:rgba(31,163,74,0.18);display:flex;align-items:center;justify-content:center;color:var(--red);">
              <i class="fas fa-lock"></i>
            </div>
            <div>
              <div style="font-size:11px;color:var(--text-3);font-weight:700;letter-spacing:0.4px;text-transform:uppercase;">Secure Payment</div>
              <div style="font-size:13px;color:#fff;font-weight:800;margin-top:2px;">Official Receipt Included</div>
            </div>
          </div>
          <div id="ccPreviewBrand" style="font-size:22px;color:#fff;opacity:0.9;">
            <i class="fas fa-credit-card"></i>
          </div>
        </div>
        <div id="ccPreviewNumber" style="font-family:monospace;font-size:16px;font-weight:800;color:#fff;letter-spacing:0.5px;margin-bottom:14px;">•••• •••• •••• ••••</div>
        <div style="display:flex;justify-content:space-between;gap:16px;">
          <div style="flex:1;">
            <div style="font-size:11px;color:var(--text-3);font-weight:700;margin-bottom:6px;">Cardholder</div>
            <div id="ccPreviewName" style="font-size:13px;color:#fff;font-weight:800;">YOUR NAME</div>
          </div>
          <div style="width:120px;">
            <div style="font-size:11px;color:var(--text-3);font-weight:700;margin-bottom:6px;">Expiry</div>
            <div id="ccPreviewExpiry" style="font-family:monospace;font-size:13px;color:#fff;font-weight:800;">MM/YY</div>
          </div>
        </div>
      </div>

      <!-- Order Summary -->
      <div style="background:var(--bg);border-radius:8px;padding:16px;margin-bottom:24px;">
        <div class="label-caps" style="margin-bottom:12px;">Order Summary</div>
        <div style="display:flex;gap:14px;align-items:center;">
          <div style="width:64px;height:48px;background:var(--black);border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;"><i class="fas fa-book-open"></i></div>
          <div style="flex:1;">
            <div style="font-weight:600;font-size:13px;"><?=htmlspecialchars($course['title'])?></div>
            <div style="font-size:12px;color:var(--text-3);"><?=htmlspecialchars($course['provider_name'])?> · <span class="badge badge-<?=$course['mode']?>" style="font-size:10px;"><?=ucfirst($course['mode'])?></span></div>
          </div>
          <div style="font-size:18px;font-weight:800;color:var(--red);"><?=formatCurrency($course['price'])?></div>
        </div>
        <div class="divider"></div>
        <div style="display:flex;justify-content:space-between;font-size:14px;">
          <span>Total</span>
          <span style="font-weight:800;font-size:18px;color:var(--red);"><?=formatCurrency($course['price'])?></span>
        </div>
      </div>

      <?php if($error): ?>
      <div class="alert alert-danger mb-16"><span><i class="fas fa-exclamation-triangle"></i></span><span><?=htmlspecialchars($error)?></span></div>
      <?php endif; ?>

      <!-- Card Form -->
      <form method="POST" id="payForm" novalidate>
        <div class="form-group">
          <label class="form-label">Cardholder Name <span class="req">*</span></label>
          <input type="text" name="card_name" id="cardNameInput" class="form-control" placeholder="As printed on card" value="<?=htmlspecialchars($_POST['card_name']??'')?>" required autocomplete="cc-name">
          <div class="form-error">Cardholder name is required.</div>
        </div>
        <div class="form-group">
          <label class="form-label">Card Number <span class="req">*</span></label>
          <div class="input-icon-wrap">
            <input type="text" name="card_no" id="cardNo" class="form-control" placeholder="0000 0000 0000 0000" maxlength="19" required inputmode="numeric" autocomplete="cc-number">
            <span class="icon-right" id="cardIcon" style="font-size:20px;cursor:default;"><i class="fas fa-credit-card"></i></span>
          </div>
          <div class="form-error">Enter a valid 16-digit card number.</div>
        </div>
        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Expiry Date <span class="req">*</span></label>
            <input type="text" name="expiry" id="expiry" class="form-control" placeholder="MM/YY" maxlength="5" required inputmode="numeric" autocomplete="cc-exp">
            <div class="form-error">Enter expiry date.</div>
          </div>
          <div class="form-group">
            <label class="form-label">CVV <span class="req">*</span>
              <span title="3-digit code on back of your card" style="cursor:help;color:var(--text-3);margin-left:6px;"><i class="fas fa-circle-info"></i></span>
            </label>
            <input type="password" name="cvv" id="cvvInput" class="form-control" placeholder="***" maxlength="4" required inputmode="numeric" autocomplete="cc-csc">
            <div class="form-error">Enter CVV.</div>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:8px;">
          Pay <?=formatCurrency($course['price'])?>
        </button>
        <p style="text-align:center;font-size:11px;color:var(--text-3);margin-top:10px;">
          <i class="fas fa-lock"></i> By paying you agree to our <a href="<?=APP_URL?>/pages/terms.php">Terms of Use</a>
        </p>
      </form>
    </div>

    <!-- Right summary card -->
    <div class="card card-red-top" style="position:sticky;top:80px;">
      <h5 style="margin-bottom:12px;">Your Order</h5>
      <div style="font-size:13px;font-weight:600;margin-bottom:4px;"><?=htmlspecialchars($course['title'])?></div>
      <div style="font-size:12px;color:var(--text-3);margin-bottom:12px;"><?=htmlspecialchars($course['provider_name'])?></div>
      <div class="divider"></div>
      <?php foreach([['Mode',ucfirst($course['mode'])],['Duration',$course['duration']??'—'],['Subtotal',formatCurrency($course['price'])],['Total',formatCurrency($course['price'])]] as $r): ?>
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;">
        <span style="color:var(--text-3);"><?=$r[0]?></span>
        <span style="font-weight:<?=$r[0]==='Total'?'700':'400'?>;color:<?=$r[0]==='Total'?'var(--red)':'var(--text)'?>;"><?=$r[1]?></span>
      </div>
      <?php endforeach; ?>
      <div class="divider"></div>
      <div style="font-size:11px;color:var(--text-3);text-align:center;line-height:1.6;">
        <i class="fas fa-lock"></i> SSL Secured · <i class="fas fa-check"></i> Official Receipt · <i class="fas fa-landmark"></i> Government Verified
      </div>
    </div>
  </div>

  <?php else: ?>
  <!-- Receipt / Success -->
  <div style="text-align:center;margin-bottom:32px;">
    <div style="width:72px;height:72px;background:var(--success-bg);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:32px;margin:0 auto 16px;"><i class="fas fa-check"></i></div>
    <h2 style="color:var(--success);">Enrolment Successful!</h2>
    <p style="font-size:14px;color:var(--text-3);margin-top:8px;">Your receipt has been generated. Keep it for your records.</p>
  </div>

  <style>
    @media print {
      @page { margin: 10mm; }
      body * { visibility: hidden; }
      #receiptArea, #receiptArea * { visibility: visible; }
      #receiptArea { position: absolute; left: 0; top: 0; width: 100%; max-width: none; margin: 0; border-radius: 0; }
      #receiptArea { background: #fff !important; color: #111 !important; box-shadow: none !important; }
      #receiptArea .badge { color: #fff !important; }
      #receiptArea .no-print { display: none !important; visibility: hidden !important; }
      .no-print { display: none !important; }
    }
  </style>

  <div id="receiptArea" class="card card-red-top" style="max-width:600px;margin:0 auto;">
    <!-- Receipt Header -->
    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:16px;border-bottom:2px solid var(--red);margin-bottom:20px;">
      <div>
        <div class="navbar-name" style="font-size:18px;">Edu<span>Skill</span> MS</div>
        <div style="font-size:11px;color:var(--text-3);">Ministry of Human Resources Malaysia</div>
      </div>
      <div style="text-align:right;">
        <div class="badge badge-success" style="font-size:12px;">OFFICIAL RECEIPT</div>
      </div>
    </div>

    <?php foreach([
      ['Receipt No.',  $receipt['receipt_no']],
      ['Date & Time',  $receipt['date']],
      ['Learner',      htmlspecialchars($user['name'])],
      ['Email',        htmlspecialchars($user['email'])],
      ['Course',       htmlspecialchars($receipt['course'])],
      ['Provider',     htmlspecialchars($receipt['provider'])],
      ['Payment Method',$receipt['method']],
      ['Transaction ID',$receipt['txn_id']],
    ] as $r): ?>
    <div style="display:flex;padding:10px 0;border-bottom:1px solid var(--border);font-size:13px;gap:16px;">
      <span style="font-weight:600;width:160px;flex-shrink:0;color:var(--text-2);"><?=$r[0]?></span>
      <span><?=$r[1]?></span>
    </div>
    <?php endforeach; ?>

    <div style="display:flex;padding:14px 0;font-size:16px;font-weight:800;background:var(--red-light);border-radius:6px;padding:12px 16px;margin-top:12px;justify-content:space-between;">
      <span>Amount Paid</span>
      <span style="color:var(--red);"><?=formatCurrency($receipt['amount'])?></span>
    </div>

    <div style="display:flex;gap:12px;margin-top:24px;flex-wrap:wrap;">
      <a href="<?=APP_URL?>/pages/learner/enrolments.php" class="btn btn-primary btn-lg no-print" style="flex:1;">Go to My Courses</a>
      <button type="button" onclick="window.print()" class="btn btn-dark btn-lg no-print" style="flex:1;"><i class="fas fa-print"></i> Print Receipt</button>
    </div>
  </div>
  <?php if($step === 'success' && $printReceipt): ?>
  <script>
    // Opened with ?print=1 from dashboard: auto-print the receipt view.
    window.addEventListener('load', () => window.print());
  </script>
  <?php endif; ?>
  <?php endif; ?>
</div>

<script>
// Card number formatting
document.getElementById('cardNo')?.addEventListener('input', function() {
  let val = this.value.replace(/\D/g,'').slice(0,16);
  this.value = val.match(/.{1,4}/g)?.join(' ') || val;
  const digits = val;
  const last4 = digits.length >= 4 ? digits.slice(-4) : '';
  const preview = document.getElementById('ccPreviewNumber');
  if (preview) {
    preview.textContent = last4 ? ('•••• •••• •••• ' + last4) : '•••• •••• •••• ••••';
  }
  const icon = document.getElementById('cardIcon');
  if (icon) icon.innerHTML = val.startsWith('4')
    ? '<i class="fas fa-credit-card"></i>'
    : (val.startsWith('5')
      ? '<i class="fas fa-credit-card"></i>'
      : '<i class="fas fa-credit-card"></i>');
  const brandPreview = document.getElementById('ccPreviewBrand');
  if (brandPreview && icon) brandPreview.innerHTML = icon.innerHTML;
});
// Expiry formatting
document.getElementById('expiry')?.addEventListener('input', function() {
  let val = this.value.replace(/\D/g,'').slice(0,4);
  if (val.length >= 2) val = val.slice(0,2) + '/' + val.slice(2);
  this.value = val;
  const expPreview = document.getElementById('ccPreviewExpiry');
  if (expPreview) expPreview.textContent = val || 'MM/YY';
});
// Cardholder name preview
document.getElementById('cardNameInput')?.addEventListener('input', function() {
  const el = document.getElementById('ccPreviewName');
  if (!el) return;
  const v = (this.value || '').trim();
  el.textContent = v ? v.toUpperCase().slice(0,26) : 'YOUR NAME';
});
// Initialize previews (for validation errors / re-render)
document.getElementById('cardNameInput')?.dispatchEvent(new Event('input'));
document.getElementById('expiry')?.dispatchEvent(new Event('input'));
document.getElementById('cardNo')?.dispatchEvent(new Event('input'));
document.getElementById('payForm')?.addEventListener('submit', function(e) {
  let ok = true;
  this.querySelectorAll('[required]').forEach(f => {
    if (!f.value.trim()) {
      f.classList.add('error');
      f.closest('.form-group')?.querySelector('.form-error')?.classList.add('show');
      ok = false;
    }
  });
  if (!ok) e.preventDefault();
});
</script>
<?php include '../../includes/footer.php'; ?>
