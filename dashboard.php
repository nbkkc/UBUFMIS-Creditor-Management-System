<?php
$page_icon = '&#9881;';
$page_title = 'แดชบอร์ด';
require_once 'includes/header.php';
$conn=db_connect();

$rw = role_where();
$where_clause = " WHERE 1=1 " . $rw['sql'];

$sql = "SELECT 
            COUNT(*) AS TOTAL,
            NVL(SUM(CASE WHEN ACTIVE_YN='Y' THEN 1 ELSE 0 END),0) AS APP,
            NVL(SUM(CASE WHEN ACTIVE_YN='N' THEN 1 ELSE 0 END),0) AS PEND,
            NVL(SUM(CASE WHEN JURISTIC_YN='Y' THEN 1 ELSE 0 END),0) AS JUR,
            NVL(SUM(CASE WHEN JURISTIC_YN IN ('N','X') THEN 1 ELSE 0 END),0) AS PER
        FROM AP_REQUEST_MEMBER m LEFT JOIN SU_USER u ON m.CR_BY = u.USER_ID " . $where_clause;
$stm = oci_parse($conn,$sql);
if(!empty($rw['binds'])){ foreach($rw['binds'] as $k=>$v){ oci_bind_by_name($stm,$k,$rw['binds'][$k],-1); } }
oci_execute($stm,OCI_DEFAULT);
$r = oci_fetch_assoc($stm); oci_free_statement($stm); oci_close($conn);

$total = (int)$r['TOTAL'];
$app   = (int)$r['APP'];
$pend  = (int)$r['PEND'];
$jur   = (int)$r['JUR'];
$per   = (int)$r['PER'];
?>

<div class="db-title-row">
  <div class="db-title">
    <h4 class="fw-bold">แดชบอร์ด</h4>
    <p>ยินดีต้อนรับ, <?php echo safe_str($_SESSION['user_name']); ?></p>
  </div>
  <?php if(get_role()==='ADMIN_FULL'||get_role()==='OFFICER'): ?>
  <a href="vendor_form.php" class="btn btn-primary fw-bold px-4 py-2 shadow-sm rounded-pill">+ บันทึกเจ้าหนี้ใหม่</a>
  <?php endif;?>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl">
    <div class="stat-card grad-blue"><div class="st-icon seq-1">&#128101;</div><div class="st-title">เจ้าหนี้ทั้งหมด</div><div class="st-val"><?php echo number_format($total);?></div><div class="st-sub">&#128200; รายการในระบบ</div></div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="stat-card grad-green"><div class="st-icon seq-2">&#10004;</div><div class="st-title">อนุมัติแล้ว</div><div class="st-val"><?php echo number_format($app);?></div><div class="st-sub">ACTIVE_YN = Y</div></div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="stat-card grad-orange"><div class="st-icon seq-3">&#8987;</div><div class="st-title">รออนุมัติ</div><div class="st-val"><?php echo number_format($pend);?></div><div class="st-sub">ACTIVE_YN = N</div></div>
  </div>
  <div class="col-6 col-md-6 col-xl">
    <div class="stat-card grad-pink"><div class="st-icon seq-4">&#127970;</div><div class="st-title">นิติบุคคล</div><div class="st-val"><?php echo number_format($jur);?></div><div class="st-sub">JURISTIC_YN = Y</div></div>
  </div>
  <div class="col-6 col-md-6 col-xl">
    <div class="stat-card grad-cyan"><div class="st-icon seq-5">&#128100;</div><div class="st-title">บุคคลธรรมดา/อื่นๆ</div><div class="st-val"><?php echo number_format($per);?></div><div class="st-sub">JURISTIC_YN = N/X</div></div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="card-modern h-100">
      <h5>&#128221; การดำเนินการด่วน</h5>
      <a href="vendor_list.php" class="qa-item qa-item-orange anim-pulse">
        <div><div class="qa-title"><span class="anim-ring">&#128276;</span> รายการรออนุมัติ</div><div class="small text-muted mt-1"><?php echo number_format($pend);?> รายการที่ต้องตรวจสอบ</div></div>
        <div class="text-warning fw-bold fs-4">&#8594;</div>
      </a>
      <a href="vendor_list.php" class="qa-item qa-item-blue">
        <div><div class="qa-title">&#128101; ดูทะเบียนเจ้าหนี้ทั้งหมด</div><div class="small text-muted mt-1"><?php echo number_format($total);?> รายการ</div></div>
        <div class="text-primary fw-bold fs-4">&#8594;</div>
      </a>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card-modern h-100">
      <h5>📊 สรุปข้อมูลในระบบ (Lighting Graph)</h5>
      <div class="combined-graph-container mt-4 p-3 border rounded shadow-sm bg-dark" style="height: 250px; position: relative; overflow: hidden;">
        <svg class="combined-graph-canvas" width="100%" height="100%" viewBox="0 0 1000 250" preserveAspectRatio="none">
          <path d="M50 200 L 50 200, 150 160, 300 100, 450 120, 600 80, 750 50, 900 80, 950 80 L 950 200 Z" fill="#3b82f6" fill-opacity="0.15"></path>
          <path d="M50 160 L 50 160, 150 120, 300 60, 450 40, 600 40, 750 100, 900 100 L 900 200 Z" fill="#f59e0b" fill-opacity="0.15"></path>
          <g class="axis-lines" stroke="#334155" stroke-width="1">
            <line x1="50" y1="200" x2="950" y2="200"></line> <line x1="50" y1="160" x2="950" y2="160"></line>
            <line x1="50" y1="120" x2="950" y2="120"></line> <line x1="50" y1="80" x2="950" y2="80"></line>
            <line x1="50" y1="40" x2="950" y2="40"></line>
          </g>
          <path class="electric-path blue" d="M50 200 L 50 200, 150 160, 300 100, 450 120, 600 80, 750 50, 900 80, 950 80" stroke="#3b82f6" stroke-width="2" fill="none"></path>
          <path class="electric-current active blue" d="M50 200 L 50 200, 150 160, 300 100, 450 120, 600 80, 750 50, 900 80, 950 80" stroke="#60a5fa" stroke-width="6" stroke-linecap="round" fill="none" stroke-dasharray="10 1000" stroke-opacity="0"></path>
          
          <path class="electric-path orange" d="M50 160 L 50 160, 150 120, 300 60, 450 40, 600 40, 750 100, 900 100" stroke="#f59e0b" stroke-width="2" fill="none"></path>
          <path class="electric-current active orange" d="M50 160 L 50 160, 150 120, 300 60, 450 40, 600 40, 750 100, 900 100" stroke="#fbbf24" stroke-width="6" stroke-linecap="round" fill="none" stroke-dasharray="10 1200" stroke-opacity="0"></path>
          
          <g class="data-points" font-size="12" font-weight="bold" text-anchor="middle" fill="#fff">
            <circle cx="50" cy="200" r="4" fill="#3b82f6"></circle> <circle cx="150" cy="160" r="4" fill="#3b82f6"></circle> 
            <circle cx="300" cy="100" r="4" fill="#3b82f6"></circle> <circle cx="950" cy="80" r="4" fill="#3b82f6"></circle>
            <circle cx="50" cy="160" r="4" fill="#f59e0b"></circle> <circle cx="150" cy="120" r="4" fill="#f59e0b"></circle> 
            <circle cx="300" cy="60" r="4" fill="#f59e0b"></circle> <circle cx="900" cy="100" r="4" fill="#f59e0b"></circle> 
          </g>
          <g class="axis-labels" font-size="11" fill="#94a3b8">
            <text x="50" y="220" text-anchor="middle">ม.ค. 26</text> <text x="300" y="220" text-anchor="middle">มี.ค. 26</text>
            <text x="600" y="220" text-anchor="middle">มิ.ย. 26</text> <text x="900" y="220" text-anchor="middle">ปัจจุบัน</text>
          </g>
          <g class="data-labels" font-size="14" font-weight="bold">
            <text x="940" y="70" fill="#60a5fa" text-anchor="end"><?php echo number_format($pend);?> รออนุมัติ</text>
            <text x="890" y="90" fill="#fbbf24" text-anchor="end"><?php echo number_format($total);?> ทั้งหมด</text>
          </g>
        </svg>
      </div>
    </div>
  </div>
</div>
<?php require_once 'includes/footer.php'; ?>