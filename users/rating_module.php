<?php
// rating_module.php
session_start();
include '../includes/db/config2.php'; // adjust path to DB config (must define $conn)

// get doctor_id from GET (sanitised)
if (isset($_GET['doctor_id'])) {
    $doctor_id = intval($_GET['doctor_id']);
} else {
    // if no id, stop and inform (you can change to redirect)
    echo "No doctor ID found.";
    exit;
}

// patient id from session (change key if you use different session key)
$patient_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

// Fetch average rating, total reviews and distribution
$sqlAvg = "SELECT 
            COUNT(*) AS total,
            IFNULL(ROUND(AVG(rating),1),0) AS avg_rating,
            SUM(CASE WHEN rating=5 THEN 1 ELSE 0 END) AS r5,
            SUM(CASE WHEN rating=4 THEN 1 ELSE 0 END) AS r4,
            SUM(CASE WHEN rating=3 THEN 1 ELSE 0 END) AS r3,
            SUM(CASE WHEN rating=2 THEN 1 ELSE 0 END) AS r2,
            SUM(CASE WHEN rating=1 THEN 1 ELSE 0 END) AS r1
           FROM ratings_reviews
           WHERE doctor_id = ?";
$stmt = $conn->prepare($sqlAvg);
$stmt->bind_param("i",$doctor_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$total = intval($res['total']);
$avg_rating = floatval($res['avg_rating']);
$dist = [
  5 => intval($res['r5']),
  4 => intval($res['r4']),
  3 => intval($res['r3']),
  2 => intval($res['r2']),
  1 => intval($res['r1']),
];

// Fetch latest reviews (limit 50)
$sqlReviews = "SELECT r.review_id, r.rating, r.review_text, r.created_at, COALESCE(p.first_name, '') AS patient_name
               FROM ratings_reviews r
               LEFT JOIN patients p ON p.patient_id = r.patient_id
               WHERE r.doctor_id = ? ORDER BY r.created_at DESC LIMIT 50";
$stmt2 = $conn->prepare($sqlReviews);
$stmt2->bind_param("i",$doctor_id);
$stmt2->execute();
$reviewsRes = $stmt2->get_result();

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Ratings & Reviews</title>
<style>
  /* Plain CSS - professional & minimal */
  :root{
    --accent:#0b7a5f; /* forest/teal green accent */
    --muted:#7a7a7a;
    --bg:#ffffff;
    --card:#fbfdff;
    --radius:12px;
    --shadow: 0 6px 20px rgba(11,122,95,0.08);
    --max-width:980px;
    font-family: Inter, Arial, Helvetica, sans-serif;
  }
  body{
    margin:0;
    background:linear-gradient(180deg,#f6fbf9 0%, #ffffff 100%);
    color:#111;
    
    justify-content:center;
  }
  .rating-wrap{
    width:100%;
    max-width:var(--max-width);
    display:grid;
    grid-template-columns:320px 1fr;
    gap:18px;
    align-items:start;
    margin-top:20px;
    margin:30px;
  }
  .card{
    background:var(--card);
    border-radius:var(--radius);
    box-shadow:var(--shadow);
    padding:18px;
  }
  .summary{
    text-align:center;
    padding:18px;
  }
  .avg{
    font-size:48px;
    font-weight:700;
    color:var(--accent);
    line-height:1;
  }
  .sub{
    color:var(--muted);
    margin-top:6px;
    font-size:14px;
  }
  .stars{
    margin-top:10px;
    display:flex;
    justify-content:center;
    gap:6px;
  }
  .star{
    width:28px;height:28px;display:inline-block;
    background:linear-gradient(180deg,#fff 0,#f1f1f1 100%);
    border-radius:6px;
    display:flex;align-items:center;justify-content:center;
    box-shadow:0 1px 0 rgba(0,0,0,0.04) inset;
    font-weight:700;color:var(--muted);
  }
  .write-btn{
    margin-top:14px;
    display:inline-block;
    padding:10px 14px;
    background:var(--accent);
    color:#fff;border-radius:10px;text-decoration:none;
    cursor:pointer;
  }

  /* distribution */
  .dist-row{display:flex;align-items:center;gap:10px;margin:8px 0}
  .bar{
    background:#e9f4ef;border-radius:10px;
    height:10px;flex:1;overflow:hidden;position:relative;
  }
  .bar > .fill{
    height:100%;background:var(--accent);width:0%;
  }
  .dist-label{width:36px;text-align:right;color:var(--muted);font-size:13px}

  /* reviews column */
  .reviews{display:flex;flex-direction:column;gap:12px}
  .review-item{padding:12px;border-radius:10px;border:1px solid #f0f0f0;background:#fff}
  .review-meta{display:flex;justify-content:space-between;align-items:center;font-size:13px;color:var(--muted)}
  .review-text{margin-top:8px;font-size:15px;color:#222}

  /* modal */
  .modal-backdrop{position:fixed;inset:0;background:rgba(0,0,0,0.35);display:none;align-items:center;justify-content:center;padding:24px;z-index:20}
  .modal{background:#fff;padding:18px;border-radius:12px;max-width:560px;width:100%;box-shadow:0 18px 40px rgba(0,0,0,0.12)}
  .modal h3{margin:0 0 8px 0}
  .star-inputs{display:flex;gap:8px;align-items:center}
  .star-input{
    font-size:28px;cursor:pointer;user-select:none;
    color:#bdbdbd; /* muted default */
    transition: color .12s ease, transform .08s ease;
  }
  .star-input:hover{ transform: translateY(-2px); color: var(--accent); }
  .star-input.active{ color: var(--accent); transform: scale(1.06);}
  textarea{width:100%;min-height:100px;padding:10px;border-radius:8px;border:1px solid #e6e6e6;font-size:14px;margin-top:10px}
  .modal-actions{display:flex;gap:8px;justify-content:flex-end;margin-top:12px}
  .btn{padding:10px 14px;border-radius:8px;border:0;cursor:pointer}
  .btn-secondary{background:#f3f6f4;border:1px solid #e9f1ee}
  .btn-primary{background:var(--accent);color:#fff}

  /* ensure the open state uses flex so modal is visible */
  .modal-backdrop.open { display:flex; }





  /* responsive */
  @media (max-width:880px){
    .rating-wrap{grid-template-columns:1fr; padding:0 8px;}
    .summary{display:flex;justify-content:space-between;align-items:center}
    .avg{font-size:34px}
  }
</style>
<link rel="stylesheet" href="../includes/styles/style.css">
</head>
<body>
        <header class="main-header">
        <div class="container header-content">
            <a href="/" class="logo">
                <img src="../includes/images/download.webp" alt="Hospital Logo">
                <span class="brand-name">HEALTH CONNECT</span>
            </a>
            
            <nav class="primary-nav">
                <ul>
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="specialties.php">Medical Specialties</a></li>
                    <li><a href="doctors.php">Find a Doctor</a></li>
                    <li><a href="user_booking.php">My Bookings</a></li>
                    <?php if(isset($_SESSION['user_id'])) : ?>
                <li><a href="user_prescriptions.php">Prescriptions</a></li>
                <?php endif; ?>
                    <li><a href="../location.php">Locations</a></li>
                    <li><a href="../about.php">About Us</a></li>
                </ul>
            </nav>

            <div class="auth-buttons">
                <?php if(isset($_SESSION['user_id'])) : ?>
               
                 <a href="../logout.php" class="btn btn-register" onclick="return confirm('Do you want to logout?');">Logout</a>
                    <?php else : ?>
                <a href="../login.php" class="btn btn-login">Login</a>
                <a href="../register.php" class="btn btn-register">Register</a>
                <?php endif; ?>
                </div>
        </div>
    </header>

    <div class="rating-wrap">
  <div class="card">
    <div class="summary">
      <div style="display:flex;flex-direction:column;align-items:center">
        <div class="avg"><?= htmlspecialchars($avg_rating) ?></div>
        <div class="sub"><?= $total ?> review<?= $total !== 1 ? 's' : '' ?></div>
        <div class="stars" aria-hidden="true">
          <?php
            $full = floor($avg_rating);
            $half = ($avg_rating - $full) >= 0.5;
            for($i=1;$i<=5;$i++){
              if($i <= $full) echo '<div class="star">★</div>';
              elseif($i== $full+1 && $half) echo '<div class="star">☆</div>';
              else echo '<div class="star" style="color:#ddd">★</div>';
            }
          ?>
        </div>
        <div class="write-btn" id="openModal">Write a review</div>
      </div>
    </div>

    <hr style="border:0;height:1px;background:#f0f4f2;margin:12px 0">

    <div>
      <?php for($r=5;$r>=1;$r--): 
         $count = $dist[$r];
         $pct = $total ? round(($count/$total)*100) : 0;
      ?>
        <div class="dist-row">
          <div style="width:40px;font-size:13px;color:var(--muted)"><?= $r ?>★</div>
          <div class="bar" data-pct="<?= $pct ?>">
            <div class="fill" style="width:<?= $pct ?>%"></div>
          </div>
          <div style="width:36px;text-align:right;color:var(--muted)"><?= $pct ?>%</div>
        </div>
      <?php endfor; ?>
    </div>
  </div>

  <div class="card">
    <h3 style="margin:0 0 12px 0">Latest reviews</h3>
    <div class="reviews" id="reviewsList">
      <?php while($row = $reviewsRes->fetch_assoc()): ?>
        <div class="review-item">
          <div class="review-meta">
            <div>
              <strong><?= htmlspecialchars($row['patient_name'] ?: 'Anonymous') ?></strong>
              <span style="margin-left:8px;color:var(--muted)"><?= date("M j, Y", strtotime($row['created_at'])) ?></span>
            </div>
            <div style="font-weight:700;color:var(--accent)"><?= intval($row['rating']) ?>★</div>
          </div>
          <div class="review-text"><?= nl2br(htmlspecialchars($row['review_text'])) ?></div>
        </div>
      <?php endwhile; ?>
      <?php if($total===0): ?>
        <div style="color:var(--muted);padding:18px;border-radius:10px;background:#fcfffb">No reviews yet — be the first to write one.</div>
      <?php endif; ?>
    </div>
  </div>
</div>


<!-- Modal for adding review -->
<div class="modal-backdrop" id="modal">
  <div class="modal" role="dialog" aria-modal="true">
    <h3>Write a review</h3>
    <div class="star-inputs" id="starInputs" title="Select rating">
      <span class="star-input" data-value="1">☆</span>
      <span class="star-input" data-value="2">☆</span>
      <span class="star-input" data-value="3">☆</span>
      <span class="star-input" data-value="4">☆</span>
      <span class="star-input" data-value="5">☆</span>
      <div style="margin-left:auto;color:var(--muted)" id="selectedRating">0/5</div>
    </div>
    <textarea id="reviewText" placeholder="Share your experience (optional)"></textarea>
    <div class="modal-actions">
      <button class="btn btn-secondary" id="cancelBtn">Cancel</button>
      <button class="btn btn-primary" id="submitBtn">Submit</button>
    </div>
  </div>
</div>

<script>
  // --- safe, robust DOM handling ---
  const openModalBtn = document.getElementById('openModal');
  const modal = document.getElementById('modal');
  const cancelBtn = document.getElementById('cancelBtn');
  const submitBtn = document.getElementById('submitBtn');
  const starInputs = Array.from(document.querySelectorAll('.star-input'));
  const selectedRating = document.getElementById('selectedRating');
  const reviewText = document.getElementById('reviewText');

  // values from PHP (safe JSON encoded)
  const doctorId = <?= json_encode($doctor_id) ?>;
  const patientId = <?= json_encode($patient_id) ?>;

  let rating = 0;

  // Open modal
  openModalBtn && openModalBtn.addEventListener('click', () => {
    modal.classList.add('open');            // uses CSS class .open to display
    // reset UI every time opened
    resetModal();
  });

  // Close modal
  cancelBtn && cancelBtn.addEventListener('click', () => {
    modal.classList.remove('open');
    resetModal();
  });

  // Close when clicking backdrop area (but not when clicking the modal content)
  modal.addEventListener('click', (e) => {
    if (e.target === modal) {
      modal.classList.remove('open');
      resetModal();
    }
  });

  // Star hover/click logic using CSS classes (no inline var(...) usage)
  function highlightStars(n, hover = false) {
    starInputs.forEach(si => {
      const v = parseInt(si.dataset.value, 10);
      if (v <= n) si.classList.add('active'); else si.classList.remove('active');
      if (hover && v <= n) si.style.transform = 'translateY(-2px) scale(1.03)';
      else si.style.transform = '';
    });
    selectedRating.textContent = (n > 0 ? n : 0) + '/5';
  }

  starInputs.forEach(si => {
    const val = parseInt(si.dataset.value, 10);
    si.addEventListener('mouseenter', () => highlightStars(val, true));
    si.addEventListener('mouseleave', () => highlightStars(rating, false));
    si.addEventListener('click', () => {
      rating = val;
      highlightStars(rating, false);
    });
  });

  function resetModal() {
    rating = 0;
    reviewText.value = '';
    highlightStars(0, false);
  }

  // Submit review via AJAX
  submitBtn.addEventListener('click', () => {
    if (rating <= 0) {
      alert('Please choose a rating (1-5).');
      return;
    }
    submitBtn.disabled = true;
    submitBtn.textContent = 'Submitting...';
  setTimeout(() => location.reload(), 800);
    const data = new FormData();
    data.append('doctor_id', doctorId);
    data.append('patient_id', patientId);
    data.append('rating', rating);
    data.append('review_text', reviewText.value);

    fetch('submit_review.php', { method: 'POST', body: data })
      .then(r => r.json())
      .then(res => {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Submit';
        if (res.success) {
          // prepend visually (template literal, safe-escaped on server ideally)
          const list = document.getElementById('reviewsList');
          const div = document.createElement('div');
          div.className = 'review-item';
          div.innerHTML = `
            <div class="review-meta">
              <div>
                <strong>${escapeHtml(res.patient_name || 'You')}</strong>
                <span style="margin-left:8px;color:var(--muted)">${escapeHtml(res.created_at)}</span>
              </div>
              <div style="font-weight:700;color:var(--accent)">${escapeHtml(String(res.rating))}★</div>
            </div>
            <div class="review-text">${escapeHtml(res.review_text)}</div>
          `;
          list.prepend(div);

          // close + reset
          modal.classList.remove('open');
          resetModal();

          // reload after a short delay so aggregated stats update from server
          setTimeout(() => location.reload(), 800);
        } else {
          alert(res.error || 'Failed to submit review.');
        }
      })
      
  });

  function escapeHtml(s) {
    if (!s) return '';
    return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  }

  // dev help message if stars not present
  if (starInputs.length === 0) console.warn('No star-input elements found. Check that HTML contains .star-input spans.');

</script>
</body>
</html>