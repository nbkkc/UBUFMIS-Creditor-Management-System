<?php
/**
 * UBUFMIS Generator v20 (Rollback) — Standard DataTables & Lighting Chart
 * PHP 5.6/5.7 | Oracle OCI8 | Bootstrap 5 + SweetAlert2
 */
define('BASE', __DIR__);
$results = array();

function ensure_dir($p){ if(!is_dir($p)) mkdir($p,0755,true); }
function wf($rel,$content){
    global $results;
    $abs = BASE.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$rel);
    ensure_dir(dirname($abs));
    $ok = (file_put_contents($abs,$content) !== false);
    $results[$rel] = $ok;
}

// ============================================================
// config.php
// ============================================================
wf('config.php', <<<'EOT'
<?php
session_start();
define('SYSTEM_NAME',  'UBUFMIS');
define('SYSTEM_TITLE', 'ระบบทะเบียนเจ้าหนี้ มหาวิทยาลัยอุบลราชธานี');
define('UPLOAD_DIR',   __DIR__ . '/uploads/');

$GLOBALS['db_host']    = '192.168.15.30';
$GLOBALS['db_port']    = '1521';
$GLOBALS['db_sid']     = 'ubondb';
$GLOBALS['db_user']    = 'ubon';
$GLOBALS['db_pass']    = 'ubony2011';
$GLOBALS['db_charset'] = 'AL32UTF8';
$GLOBALS['db_tns']     = '(DESCRIPTION=(ADDRESS_LIST=(ADDRESS=(PROTOCOL=TCP)'
                       . '(HOST=192.168.15.30)(PORT=1521)))(CONNECT_DATA=(SID=ubondb)))';

function db_connect(){
    $conn = @oci_pconnect($GLOBALS['db_user'],$GLOBALS['db_pass'],$GLOBALS['db_tns'],$GLOBALS['db_charset']);
    if(!$conn){
        $e = oci_error();
        if(ob_get_level()) ob_clean();
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code(500);
        echo json_encode(array('status'=>'error','message'=>'DB Error: '.htmlentities($e['message'],ENT_QUOTES,'UTF-8')));
        exit;
    }
    return $conn;
}

define('ROLE_ADMIN_FULL',    'ADMIN_FULL');
define('ROLE_ADMIN_LIMITED', 'ADMIN_LIMITED');
define('ROLE_OFFICER',       'OFFICER');

function get_role(){ return isset($_SESSION['role'])?$_SESSION['role']:ROLE_OFFICER; }

function resolve_role($user_id){
    $u = strtoupper(trim($user_id));
    if($u==='STAFF' || $u==='ADMIN') return ROLE_ADMIN_FULL;
    if($u==='POTJPUNT') return ROLE_ADMIN_LIMITED;
    return ROLE_OFFICER;
}

function can_approve($cr_div_code){
    $role = get_role();
    if($role===ROLE_ADMIN_FULL) return true;
    if($role===ROLE_ADMIN_LIMITED){
        $d = trim((string)$cr_div_code);
        if(strpos($d, '10') === 0) return false;
        return true;
    }
    return false;
}

function can_edit($active_yn, $cr_by, $cr_div_code = ''){
    $role = get_role();
    if($role===ROLE_ADMIN_FULL) return true;
    if($role===ROLE_ADMIN_LIMITED){
        $my_uid = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : '';
        if($cr_by === $my_uid) return true;
        $d = trim((string)$cr_div_code);
        if(strpos($d, '10') === 0) return false;
        return true;
    }
    $my_div = isset($_SESSION['div_code']) ? $_SESSION['div_code'] : '';
    $my_uid = isset($_SESSION['user_id'])  ? $_SESSION['user_id'] : '';
    return ($active_yn === 'N' && ($cr_by === $my_uid || $cr_div_code === $my_div));
}

function role_where(){
    $role = get_role();
    if($role===ROLE_ADMIN_FULL || $role===ROLE_ADMIN_LIMITED){ 
        return array('sql'=>'','binds'=>array());
    }
    $div = isset($_SESSION['div_code'])?$_SESSION['div_code']:'';
    return array('sql'=>" AND u.DIV_CODE = :role_div",'binds'=>array(':role_div'=>$div));
}

function check_login(){ if(empty($_SESSION['user_id'])){ header('Location: index.php'); exit; } }
function safe_str($s){ return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); }
EOT
);

// ============================================================
// logout.php
// ============================================================
wf('logout.php', <<<'EOT'
<?php session_start(); session_destroy(); header('Location: index.php'); exit;
EOT
);

// ============================================================
// index.php
// ============================================================
wf('index.php', <<<'EOT'
<?php
require_once 'config.php';
if(!empty($_SESSION['user_id'])){ header('Location: dashboard.php'); exit; }
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $uid  = trim(isset($_POST['user_id'])       ?$_POST['user_id']       :'');
    $upwd = trim(isset($_POST['user_password']) ?$_POST['user_password'] :'');
    if($uid!==''&&$upwd!==''){
        $su = addslashes($uid); $sp = addslashes($upwd);
        $conn = db_connect();
        $sql = "SELECT USER_ID, USER_NAME, DIV_CODE FROM SU_USER WHERE USER_ID='".$su."' AND USER_PASSWORD='".$sp."'";
        $stm = oci_parse($conn,$sql);
        $exec = $stm ? oci_execute($stm,OCI_DEFAULT) : false;
        if(!$exec){ $e=oci_error($stm?$stm:$conn); $error='Error: '.$e['message']; }
        else{
            $row = oci_fetch_assoc($stm);
            if($row){
                $_SESSION['user_id']   = $row['USER_ID'];
                $_SESSION['user_name'] = $row['USER_NAME'];
                $_SESSION['div_code']  = isset($row['DIV_CODE']) ? $row['DIV_CODE'] : '';
                $_SESSION['role']      = resolve_role($row['USER_ID']);
                oci_free_statement($stm); oci_close($conn);
                header('Location: dashboard.php'); exit;
            } else { $error='รหัสผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'; }
        }
        if($stm) oci_free_statement($stm); oci_close($conn);
    } else { $error='กรุณากรอกรหัสผู้ใช้และรหัสผ่าน'; }
}
?><!DOCTYPE html>
<html lang="th"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>เข้าสู่ระบบ - UBUFMIS</title>
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head><body class="login-body">
<div class="login-card">
  <div class="text-center mb-4">
    <div class="login-logo">&#127970;</div>
    <h4 class="fw-bold text-primary mb-0 mt-2">UBUFMIS</h4>
    <small class="text-muted">ระบบทะเบียนเจ้าหนี้</small>
  </div>
  <?php if($error!==''): ?>
  <div class="alert alert-danger py-2 text-center small"><?php echo safe_str($error); ?></div>
  <?php endif; ?>
  <form method="POST" autocomplete="off">
    <div class="mb-3">
      <label class="form-label fw-bold">รหัสผู้ใช้งาน</label>
      <input type="text" name="user_id" class="form-control" required autofocus>
    </div>
    <div class="mb-4">
      <label class="form-label fw-bold">รหัสผ่าน</label>
      <input type="password" name="user_password" class="form-control" required>
    </div>
    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">เข้าสู่ระบบ</button>
  </form>
</div>
</body></html>
EOT
);

// ============================================================
// includes/header.php
// ============================================================
wf('includes/header.php', <<<'EOT'
<?php require_once __DIR__.'/../config.php'; check_login(); ?>
<!DOCTYPE html><html lang="th"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo safe_str(isset($page_title)?$page_title:'UBUFMIS'); ?> - UBUFMIS</title>
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/vendor/select2/select2.min.css" rel="stylesheet">
<link href="assets/vendor/datatables/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="assets/vendor/datatables/buttons.bootstrap5.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head><body>
<div id="preloader"><div class="spinner-border text-primary" role="status"></div></div>
<div class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-logo">&#127970;</div>
    <div class="d-flex flex-column">
      <span class="brand-name">UBUFMIS</span>
      <span class="brand-sub">Creditor System</span>
    </div>
    <button class="btn-close-sidebar d-lg-none ms-auto" id="closeSidebar">&times;</button>
  </div>
  <nav class="sidebar-nav">
    <?php
    $cur = basename($_SERVER['PHP_SELF']);
    $nav = array(
      array('dashboard.php',   '&#9881; แดชบอร์ด'),
      array('vendor_list.php', '&#128101; ทะเบียนเจ้าหนี้'),
      array('vendor_form.php', '&#128196; บันทึกเจ้าหนี้ใหม่'),
      array('report.php',      '&#128202; รายงาน'),
    );
    foreach($nav as $n){
      $act=($cur===$n[0] || ($cur==='vendor_form.php' && $n[0]==='vendor_form.php'))?' active':'';
      echo '<a href="'.$n[0].'" class="nav-link'.$act.'">'.$n[1].'</a>';
    }
    ?>
  </nav>
  
  <div class="sidebar-footer">
    <div class="user-profile">
      <div class="avatar"><?php echo mb_substr($_SESSION['user_name']?$_SESSION['user_name']:$_SESSION['user_id'],0,1,'UTF-8'); ?></div>
      <div class="user-info">
        <div class="user-name"><?php echo safe_str($_SESSION['user_name']); ?></div>
        <div class="user-role"><span class="badge-role"><?php echo safe_str(get_role()); ?></span></div>
      </div>
      <a href="logout.php" class="btn-logout" title="ออกจากระบบ">&#10140;</a>
    </div>
  </div>
</div>

<div class="main-wrapper" id="mainWrapper">
<nav class="topbar">
  <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle">&#9776;</button>
  <span class="topbar-title fw-bold text-dark ms-2 d-flex align-items-center gap-2" style="font-size: 1.15rem;">
    <?php echo isset($page_icon)?$page_icon:''; ?> <?php echo safe_str(isset($page_title)?$page_title:''); ?>
  </span>
  <div class="ms-auto d-flex align-items-center gap-3">
    <span class="badge bg-primary px-3 py-1 rounded-pill" style="font-size:0.75rem;"><?php echo safe_str(get_role()); ?></span>
    <div class="top-avatar"><?php echo mb_substr($_SESSION['user_name']?$_SESSION['user_name']:$_SESSION['user_id'],0,1,'UTF-8'); ?></div>
    <span class="fw-bold text-secondary small d-none d-md-block"><?php echo safe_str($_SESSION['user_name']); ?></span>
  </div>
</nav>
<div class="content-area">
EOT
);

// ============================================================
// includes/footer.php
// ============================================================
wf('includes/footer.php', <<<'EOT'
</div>
<footer class="app-footer text-center py-3 text-muted small mt-auto border-top">
  UBUFMIS Creditor Management System &copy; 2026 มหาวิทยาลัยอุบลราชธานี
</footer>
</div>
<script src="assets/vendor/jquery/jquery.min.js"></script>
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="assets/vendor/select2/select2.full.min.js"></script>
<script src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<script src="assets/vendor/datatables/jszip.min.js"></script>
<script src="assets/vendor/datatables/jquery.dataTables.min.js"></script>
<script src="assets/vendor/datatables/dataTables.bootstrap5.min.js"></script>
<script src="assets/vendor/datatables/dataTables.buttons.min.js"></script>
<script src="assets/vendor/datatables/buttons.bootstrap5.min.js"></script>
<script src="assets/vendor/datatables/buttons.html5.min.js"></script>
<script src="assets/vendor/datatables/buttons.print.min.js"></script>
<script src="assets/js/main.js"></script>
<?php if(!empty($page_script)) echo $page_script; ?>
</body></html>
EOT
);

// ============================================================
// assets/css/style.css
// ============================================================
wf('assets/css/style.css', <<<'EOT'
*{font-family:'Sarabun',sans-serif;box-sizing:border-box}
:root{--sw:260px; --th:70px; --bg-main:#f1f5f9; --sidebar-bg:#0f172a;}
body{background:var(--bg-main);margin:0; color:#334155; min-height:100vh;}
#preloader{position:fixed;inset:0;background:#fff;display:flex;align-items:center;justify-content:center;z-index:9999;transition:opacity .4s}
#preloader.hide{opacity:0;pointer-events:none}

.login-body{background:linear-gradient(135deg,#0a192f,#2563eb,#312e81);min-height:100vh;display:flex;align-items:center;justify-content:center}
.login-card{background:#fff;border-radius:20px;padding:2.5rem 2.8rem;max-width:400px;width:100%;box-shadow:0 25px 60px rgba(0,0,0,.35)}

.login-logo{width:72px;height:72px;background:linear-gradient(135deg,#8b5cf6,#6366f1);border-radius:12px;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;color:#fff;font-weight:700;font-size:2.2rem;box-shadow:0 4px 10px rgba(0,0,0,0.15);}
.brand-logo{width:42px;height:42px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;color:#fff;}

.sidebar{position:fixed;top:0;left:0;width:var(--sw);height:100vh;background:var(--sidebar-bg);color:#cbd5e1;z-index:1040;display:flex;flex-direction:column;transition:transform .3s}
.sidebar-brand{display:flex;align-items:center;gap:.85rem;padding:1.5rem 1.25rem;border-bottom:1px solid rgba(255,255,255,.05)}
.brand-name{font-size:1.1rem;font-weight:700;color:#fff;line-height:1.2;}
.brand-sub{font-size:.75rem;color:#94a3b8;}
.btn-close-sidebar{background:none;border:none;color:#fff;font-size:1.5rem;padding:0;}

.sidebar-nav{padding:1.5rem 0;flex:1;overflow-y:auto;}
.nav-link{display:flex;align-items:center;gap:.85rem;padding:.75rem 1.25rem;margin:.25rem 1rem;color:#cbd5e1;text-decoration:none;font-size:.95rem;font-weight:500;border-radius:8px;transition:all .2s;}
.nav-link:hover{background:rgba(255,255,255,.05);color:#fff;}
.nav-link.active{background:#1e293b;color:#818cf8; border-left: 4px solid #6366f1;}

.sidebar-footer{padding:1rem;border-top:1px solid rgba(255,255,255,.05);background:rgba(0,0,0,.2);}
.user-profile{display:flex;align-items:center;gap:.75rem;}
.avatar{width:38px;height:38px;background:#8b5cf6;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:1rem;}
.user-info{flex:1;overflow:hidden;}
.user-name{font-size:.85rem;font-weight:600;color:#f8fafc;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.badge-role{font-size:.65rem;background:rgba(239,68,68,.2);color:#fca5a5;padding:2px 6px;border-radius:4px;border:1px solid rgba(239,68,68,.3);}
.btn-logout{color:#94a3b8;text-decoration:none;padding:.5rem;border-radius:8px;transition:background .2s;}
.btn-logout:hover{background:rgba(239,68,68,.2);color:#fca5a5;}

.main-wrapper{margin-left:var(--sw);display:flex;flex-direction:column;min-height:100vh;transition:margin .3s;}
.main-wrapper.full{margin-left:0;}
.topbar{position:sticky;top:0;z-index:100;background:#fff;height:var(--th);display:flex;align-items:center;padding:0 2rem;box-shadow:0 1px 4px rgba(0,0,0,.05);}
.top-avatar{width:32px;height:32px;background:#8b5cf6;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:600;font-size:.85rem;}
.content-area{padding:2rem;flex:1;}

@keyframes pulse-ring { 0% { box-shadow: 0 0 0 0 rgba(245,158,11,0.5); } 70% { box-shadow: 0 0 0 10px rgba(245,158,11,0); } 100% { box-shadow: 0 0 0 0 rgba(245,158,11,0); } }
@keyframes ring-bell { 0% { transform: rotate(0); } 10% { transform: rotate(15deg); } 20% { transform: rotate(-15deg); } 30% { transform: rotate(10deg); } 40% { transform: rotate(-10deg); } 50% { transform: rotate(0); } 100% { transform: rotate(0); } }
@keyframes spin-seq { 0% { transform: rotateY(0deg) scale(1); } 5% { transform: rotateY(180deg) scale(1.1); } 10% { transform: rotateY(360deg) scale(1); } 100% { transform: rotateY(360deg) scale(1); } }

@keyframes tracing-fade-blue { 0% { stroke-opacity: 0; } 10% { stroke-opacity: 1; stroke-dashoffset: 1000; animation-timing-function: ease-in; } 40% { stroke-dashoffset: 0; } 50% { stroke-opacity: 1; } 60% { stroke-opacity: 0; } 100% { stroke-opacity: 0; } }
@keyframes tracing-fade-orange { 0% { stroke-opacity: 0; } 10% { stroke-opacity: 0; } 50% { stroke-opacity: 0; } 60% { stroke-opacity: 1; stroke-dashoffset: 1200; animation-timing-function: ease-in; } 90% { stroke-dashoffset: 0; } 95% { stroke-opacity: 1; } 100% { stroke-opacity: 0; } }

.electric-current.active.blue { animation: tracing-fade-blue 10s infinite; }
.electric-current.active.orange { animation: tracing-fade-orange 10s infinite; }
.anim-pulse { animation: pulse-ring 2s infinite; border-radius: 8px; }
.anim-ring { display: inline-block; animation: ring-bell 2s infinite; transform-origin: top center; }
.st-icon.seq-1 { animation: spin-seq 10s infinite; animation-delay: 0s; }
.st-icon.seq-2 { animation: spin-seq 10s infinite; animation-delay: 2s; }
.st-icon.seq-3 { animation: spin-seq 10s infinite; animation-delay: 4s; }
.st-icon.seq-4 { animation: spin-seq 10s infinite; animation-delay: 6s; }
.st-icon.seq-5 { animation: spin-seq 10s infinite; animation-delay: 8s; }

.db-title-row{display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;}
.db-title h4{font-weight:700;color:#1e293b;margin:0;font-size:1.5rem;}
.db-title p{color:#64748b;margin:0;font-size:.95rem;}

.stat-card{border-radius:16px;border:none;color:#fff;padding:1.5rem;display:flex;flex-direction:column;justify-content:space-between;box-shadow:0 10px 20px -5px rgba(0,0,0,0.1);min-height:150px;position:relative;overflow:hidden;transition: transform 0.3s;}
.stat-card:hover{transform: translateY(-5px);}
.stat-card::after{content:'';position:absolute;bottom:-20px;right:-20px;width:120px;height:120px;background:rgba(255,255,255,0.1);border-radius:50%;}
.grad-blue{background:linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);}
.grad-green{background:linear-gradient(135deg, #059669 0%, #10b981 100%);}
.grad-orange{background:linear-gradient(135deg, #ea580c 0%, #f59e0b 100%);}
.grad-pink{background:linear-gradient(135deg, #db2777 0%, #d946ef 100%);}
.grad-cyan{background:linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%);}

.stat-card .st-title{font-size:1.05rem;font-weight:600;opacity:0.95;}
.stat-card .st-val{font-size:3rem;font-weight:700;line-height:1.1;margin:.2rem 0;}
.stat-card .st-sub{font-size:.8rem;opacity:0.8;display:flex;align-items:center;gap:5px;}
.stat-card .st-icon{position:absolute;top:1.5rem;right:1.5rem;width:45px;height:45px;background:rgba(255,255,255,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.3rem;}

.card-modern{background:#fff;border-radius:16px;border:none;box-shadow:0 4px 15px rgba(0,0,0,.03);padding:1.5rem;}
.card-modern h5{font-weight:700;color:#334155;margin-bottom:1.5rem;font-size:1.1rem;display:flex;align-items:center;gap:8px;}
.qa-item{display:flex;justify-content:space-between;align-items:center;padding:1.2rem;border-radius:12px;text-decoration:none;margin-bottom:1rem;transition:transform .2s;}
.qa-item:hover{transform:translateY(-2px);}
.qa-item-orange{background:#fffbeb;border:1px solid #fde68a;}
.qa-item-orange .qa-title{color:#d97706;font-weight:600;}
.qa-item-blue{background:#eff6ff;border:1px solid #bfdbfe;}
.qa-item-blue .qa-title{color:#1d4ed8;font-weight:600;}

/* Form Container Soft Colors */
.form-container { background: #fff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,.03); padding: 1.5rem; margin-bottom: 1.5rem; border: 1px solid #e2e8f0; }
.form-container.bg-soft-blue { background: #f5f7ff; border-color: #dbeafe; }
.form-container.bg-soft-indigo { background: #f3f5ff; border-color: #e0e7ff; }
.form-container.bg-soft-green { background: #f0fdf4; border-color: #d1fae5; }
.form-container.bg-soft-orange { background: #fffbeb; border-color: #fef3c7; }
.section-header { color: #fff; font-weight: 600; padding: 0.8rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; display:flex; align-items:center; gap: 8px; font-size: 1.05rem; }
.form-label { font-weight: 600; color: #334155; font-size: 0.95rem; margin-bottom: 0.4rem; }
.form-control { border-radius: 6px; border: 1px solid #cbd5e1; padding: 0.6rem 1rem; font-size: 0.95rem; color: #475569; background: #fff; }
.form-control:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15); }
.text-danger { color: #ef4444 !important; }

/* Table Updates */
.table-gradient thead th { background: #f8fafc; color: #64748b; border-bottom: 1px solid #e2e8f0; border-top: none; font-weight: 600; font-size: 0.85rem; padding: 14px 10px; white-space: nowrap; }
.table-gradient tbody td { vertical-align: middle; padding: 12px 10px; font-size: 0.9rem; color: #334155; border-bottom: 1px solid #f1f5f9; }
.table-gradient tbody tr:hover { background: #f8fafc; }
.sw-wrap{display:flex;align-items:center;gap:6px;white-space:nowrap}
.sw-lbl{font-size:.75rem;font-weight:600;min-width:72px}
.sw-lbl.approved{color:#10b981}.sw-lbl.pending{color:#f59e0b}.sw-lbl.noright{color:#94a3b8}

/* Paging UI Update */
.dataTables_wrapper .dataTables_paginate .paginate_button { padding: 0.4em 0.8em; margin-left: 2px; border-radius: 6px; border: 1px solid #e2e8f0; background: #fff; color: #475569 !important; }
.dataTables_wrapper .dataTables_paginate .paginate_button.current, .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover { background: #2563eb !important; color: #fff !important; border-color: #2563eb; }
.dataTables_wrapper .dataTables_paginate .paginate_button:hover { background: #f1f5f9; color: #1e293b !important; border-color: #cbd5e1; }

/* File Drop Zone */
.drop-zone{border:2px dashed #3b82f6;border-radius:12px;padding:1.5rem;text-align:center;cursor:pointer;transition:all .2s;background:#eff6ff;color:#1d4ed8}
.drop-zone.drag-over{background:#dbeafe;border-color:#1d4ed8}
.drop-zone .dz-icon{font-size:2rem;margin-bottom:.5rem}
.file-preview{display:flex;align-items:center;gap:.5rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:.5rem .75rem;margin-top:.5rem}

.ta-dropdown{position:absolute;z-index:999;display:none;max-height:200px;overflow-y:auto;width:calc(100% - 1rem);background:#fff;border:1px solid #cbd5e1;border-radius:0 0 8px 8px;box-shadow:0 10px 25px rgba(0,0,0,0.1);margin-top:-2px;}
.ta-item{padding:10px 12px;font-size:0.9rem;cursor:pointer;border-bottom:1px solid #f8fafc;color:#334155}
.ta-item:hover{background:#eff6ff;color:#1d4ed8;font-weight:500;}
.btn-primary { background: #2563eb; border-color: #2563eb; }
.btn-primary:hover { background: #1d4ed8; border-color: #1d4ed8; }

@media(max-width:991.98px){
  .sidebar{transform:translateX(-100%);box-shadow:5px 0 25px rgba(0,0,0,0.2);}
  .sidebar.open{transform:translateX(0)}
  .main-wrapper{margin-left:0}
  .content-area{padding:1rem;}
}
EOT
);

// ============================================================
// assets/js/main.js
// ============================================================
wf('assets/js/main.js', <<<'EOT'
$(function(){
  setTimeout(function(){ $('#preloader').addClass('hide'); }, 300);
  $('#sidebarToggle').on('click', function(){ 
      $('#sidebar').toggleClass('open'); 
      $('#mainWrapper').toggleClass('full');
  });
  $('#closeSidebar').on('click', function(){ 
      $('#sidebar').removeClass('open'); 
      $('#mainWrapper').removeClass('full');
  });
  if($.fn.select2) $('.select2').select2({width:'100%',language:'th'});
  $('[data-bs-toggle="tooltip"]').each(function(){ new bootstrap.Tooltip(this); });
});
EOT
);

// ============================================================
// dashboard.php
// ============================================================
wf('dashboard.php', <<<'EOT'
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
EOT
);

// ============================================================
// vendor_form.php
// ============================================================
wf('vendor_form.php', <<<'EOT'
<?php
$page_icon = '&#8801;';
$page_title='บันทึกเจ้าหนี้';
require_once 'includes/header.php';
$edit_code=trim(isset($_GET['edit'])?$_GET['edit']:'');
$is_edit=!empty($edit_code);
$row=array(); $extra_accounts=array();

if($is_edit){
    $conn=db_connect();
    $stm=oci_parse($conn,'SELECT m.*, u.DIV_CODE AS CR_DIV_CODE FROM AP_REQUEST_MEMBER m LEFT JOIN SU_USER u ON m.CR_BY = u.USER_ID WHERE m.AP_CODE=:c');
    oci_bind_by_name($stm,':c',$edit_code,15); oci_execute($stm,OCI_DEFAULT);
    $tmp=oci_fetch_assoc($stm); 
    if($tmp) {
        $row=$tmp;
        if(!can_edit($row['ACTIVE_YN'], $row['CR_BY'], $row['CR_DIV_CODE'])){
            echo "<script>alert('คุณไม่มีสิทธิ์แก้ไขข้อมูลเจ้าหนี้รายนี้'); window.location='vendor_list.php';</script>";
            exit;
        }
    } 
    oci_free_statement($stm);

    $stm2=oci_parse($conn,'SELECT * FROM AP_REQUEST_MEMBER_ACCOUNT WHERE AP_CODE=:c ORDER BY ROWID');
    oci_bind_by_name($stm2,':c',$edit_code,15); oci_execute($stm2,OCI_DEFAULT);
    while($a=oci_fetch_assoc($stm2)) $extra_accounts[]=$a;
    oci_free_statement($stm2); oci_close($conn);
}
function fv($row,$k){ $v=isset($row[$k])?(string)$row[$k]:''; return htmlspecialchars($v,ENT_QUOTES,'UTF-8'); }
?>
<form id="vendorForm" novalidate enctype="multipart/form-data">
<input type="hidden" name="ap_code" value="<?php echo fv($row,'AP_CODE');?>">

<div class="form-container bg-soft-indigo">
  <div class="section-header" style="background:#3730a3;">&#128269; 1. ข้อมูลหลัก (Real-time Search)</div>
  <div class="row g-4">
    <div class="col-lg-3 col-md-6">
      <label class="form-label">รหัสเจ้าหนี้ <span class="text-danger">*</span></label>
      <input type="text" name="ap_code_manual" id="apCodeInput" class="form-control" placeholder="ปล่อยว่างเพื่อ Auto Generate" value="<?php echo fv($row,'AP_CODE');?>" <?php echo $is_edit?'readonly':'';?>>
      <div id="apCodeFeedback" class="small mt-1"></div>
    </div>
    <div class="col-lg-3 col-md-6">
      <label class="form-label">เลขประจำตัวผู้เสียภาษี <span class="text-danger">*</span></label>
      <input type="text" name="tax_id" id="taxIdInput" class="form-control" maxlength="13" value="<?php echo fv($row,'TAX_ID');?>" required>
      <div id="taxFeedback" class="small mt-1"></div>
    </div>
    <div class="col-lg-3 col-md-6 position-relative">
      <label class="form-label">คำนำหน้า <span class="text-danger">*</span></label>
      <input type="text" id="srPrename" class="form-control ta-input" placeholder="พิมพ์ค้นหา..." autocomplete="off">
      <input type="hidden" name="prename_code" id="valPrename" value="<?php echo fv($row,'PRENAME_CODE');?>">
      <div class="ta-dropdown" id="ddPrename"></div>
    </div>
    <div class="col-lg-3 col-md-6">
      <label class="form-label">ชื่อ / ชื่อนิติบุคคล <span class="text-danger">*</span></label>
      <input type="text" name="first_name" id="firstNameInput" class="form-control" value="<?php echo fv($row,'FIRST_NAME');?>" required>
    </div>

    <div class="col-lg-3 col-md-4 position-relative">
      <label class="form-label">ประเภทเจ้าหนี้ <span class="text-danger">*</span></label>
      <input type="text" id="srJuristic" class="form-control ta-input" placeholder="พิมพ์ค้นหา..." autocomplete="off">
      <input type="hidden" name="juristic_type" id="valJuristic" value="<?php echo fv($row,'JURISTIC_YN');?>">
      <div class="ta-dropdown" id="ddJuristic"></div>
    </div>
    <div class="col-lg-3 col-md-4 position-relative">
      <label class="form-label">กลุ่มเจ้าหนี้</label>
      <input type="text" id="srGroup" class="form-control ta-input" placeholder="พิมพ์ค้นหา..." autocomplete="off">
      <input type="hidden" name="ap_group" id="valGroup" value="<?php echo fv($row,'AP_GROUP')?:'3';?>">
      <div class="ta-dropdown" id="ddGroup"></div>
    </div>
    <div class="col-lg-6 col-md-4 position-relative">
      <label class="form-label">ประเภทการจ่าย</label>
      <input type="text" id="srPayment" class="form-control ta-input" placeholder="พิมพ์ค้นหา..." autocomplete="off">
      <input type="hidden" name="payment_type" id="valPayment" value="<?php echo fv($row,'PAY_TYPE');?>">
      <div class="ta-dropdown" id="ddPayment"></div>
    </div>
  </div>
</div>

<div class="form-container bg-soft-blue">
  <div class="section-header" style="background:#2563eb;">&#127968; 2. ข้อมูลบัญชีธนาคาร</div>
  <p class="text-muted small mb-1">กดปุ่ม "เพิ่มบัญชีธนาคาร" เพื่อเพิ่มข้อมูลบัญชีธนาคาร (ไม่บังคับ)</p>
  <p class="text-info small fw-bold mb-3">&#9432; บัญชีที่ 1 จะถูกนำไปเป็นบัญชีตั้งต้นเงินงบประมาณและรายได้โดยอัตโนมัติ</p>
  
  <div id="accContainer">
    <?php foreach($extra_accounts as $idx=>$ac): ?>
    <div class="account-row border rounded p-3 mb-3 bg-white position-relative shadow-sm">
      <button type="button" class="btn btn-sm btn-danger position-absolute remove-acc" style="top:8px;right:8px">&times;</button>
      <div class="row g-3">
        <div class="col-12"><span class="badge bg-primary fs-6 acc-badge px-3 py-2 rounded">บัญชีที่ <?php echo $idx+1;?></span></div>
        <div class="col-lg-3 col-md-6 position-relative">
          <label class="form-label small">ธนาคาร <span class="text-danger">*</span></label>
          <input type="text" class="form-control bank-search ta-input req-acc-field" autocomplete="off" placeholder="คลิกเพื่อค้นหา...">
          <input type="hidden" name="acc_bank_code[]" class="bank-code-val" value="<?php echo fv($ac,'BANK_CODE');?>">
          <div class="ta-dropdown bank-dropdown"></div>
        </div>
        <div class="col-lg-3 col-md-6 position-relative">
          <label class="form-label small">สาขา <span class="text-danger">*</span></label>
          <input type="text" class="form-control branch-search ta-input req-acc-field" autocomplete="off" placeholder="เลือกธนาคารก่อน...">
          <input type="hidden" name="acc_branch_code[]" class="branch-code-val" value="<?php echo fv($ac,'BRANCH_CODE');?>">
          <div class="ta-dropdown branch-dropdown"></div>
        </div>
        <div class="col-lg-3 col-md-6">
          <label class="form-label small">เลขที่บัญชี <span class="text-danger">*</span></label>
          <input type="text" name="acc_no[]" class="form-control req-acc-field" value="<?php echo fv($ac,'ACCOUNT_NUMBER');?>">
        </div>
        <div class="col-lg-3 col-md-6">
          <label class="form-label small">ชื่อบัญชี <span class="text-danger">*</span></label>
          <input type="text" name="acc_name[]" class="form-control req-acc-field" value="<?php echo fv($ac,'ACCOUNT_NAME');?>">
        </div>
      </div>
    </div>
    <?php endforeach;?>
  </div>
  <button type="button" class="btn btn-outline-primary px-3 bg-white fw-bold shadow-sm" id="addAccBtn">+ เพิ่มบัญชีธนาคาร</button>
</div>

<div class="form-container bg-soft-blue">
  <div class="section-header" style="background:#2563eb;">&#128222; 3. ข้อมูลรายละเอียด</div>
  <div class="row g-4">
    <div class="col-lg-12 col-md-12" id="lastNameWrap">
      <label class="form-label">นามสกุล <span class="text-muted fw-normal">(เฉพาะบุคคลธรรมดา)</span></label>
      <input type="text" name="last_name" class="form-control" value="<?php echo fv($row,'LAST_NAME');?>">
    </div>
    <div class="col-lg-3 col-md-6">
      <label class="form-label">ผู้ติดต่อ</label>
      <input type="text" name="contact_person" class="form-control" value="<?php echo fv($row,'CONTACT_PERSON');?>">
    </div>
    <div class="col-lg-3 col-md-6">
      <label class="form-label">โทรศัพท์</label>
      <input type="text" name="telephone" class="form-control" value="<?php echo fv($row,'TELEPHONE');?>">
    </div>
    <div class="col-lg-3 col-md-6">
      <label class="form-label">อีเมล</label>
      <input type="email" name="ap_mail" class="form-control" value="<?php echo fv($row,'AP_MAIL');?>">
    </div>
    <div class="col-lg-3 col-md-6">
      <label class="form-label">โทรสาร</label>
      <input type="text" name="fax" class="form-control" value="<?php echo fv($row,'FAX');?>">
    </div>
    <div class="col-12">
      <label class="form-label">ที่อยู่</label>
      <textarea name="addr" class="form-control" rows="2"><?php echo fv($row,'ADDR');?></textarea>
    </div>
    <div class="col-12">
      <label class="form-label">หมายเหตุ</label>
      <textarea name="remark" class="form-control" rows="2"><?php echo fv($row,'REMARK');?></textarea>
    </div>
  </div>
</div>

<div class="form-container bg-soft-green" id="juridicSec" style="display:none">
  <div class="section-header" style="background:#059669;">&#127970; 4. ข้อมูลนิติบุคคล</div>
  <div class="row g-4">
    <div class="col-lg-4 col-md-6">
      <label class="form-label">เลขทะเบียนพาณิชย์</label>
      <input type="text" name="bizregis_cert" class="form-control" value="<?php echo fv($row,'BIZREGIS_CERT');?>">
    </div>
    <div class="col-lg-4 col-md-6">
      <label class="form-label">วันที่จดทะเบียน</label>
      <input type="date" name="bizregis_date" class="form-control" value="<?php echo fv($row,'BIZREGIS_DATE');?>">
    </div>
    <div class="col-lg-4 col-md-12">
      <label class="form-label">สถานที่จดทะเบียน</label>
      <input type="text" name="bizregis_place" class="form-control" value="<?php echo fv($row,'BIZREGIS_PLACE');?>">
    </div>
    <div class="col-lg-4 col-md-6">
      <label class="form-label">ผู้มีอำนาจลงนาม</label>
      <input type="text" name="authority" class="form-control" value="<?php echo fv($row,'AUTHORITY');?>">
    </div>
    <div class="col-lg-4 col-md-6">
      <label class="form-label">ผู้รับมอบอำนาจ</label>
      <input type="text" name="proxy" class="form-control" value="<?php echo fv($row,'PROXY');?>">
    </div>
    <div class="col-lg-4 col-md-12">
      <label class="form-label">ชื่อผู้รับเงิน</label>
      <input type="text" name="pay_name" class="form-control" value="<?php echo fv($row,'PAY_NAME');?>">
    </div>
  </div>
</div>

<div class="form-container bg-soft-orange">
  <div class="section-header" style="background:#d97706;">&#128196; 5. ไฟล์แนบ (เฉพาะรูปภาพและเอกสาร)</div>
  <div class="row g-4 mb-2">
    <div class="col-md-6">
      <label class="form-label">&#128196; ไฟล์เอกสารจดทะเบียน</label>
      <?php if(!empty($row['FILE1_NAME'])): ?>
      <div class="file-preview mt-2 p-2 border rounded bg-white shadow-sm d-flex align-items-center mb-3">
        <span style="font-size:1.8rem; margin-right:12px; line-height:1;">&#128196;</span>
        <div class="flex-grow-1 overflow-hidden"><div class="fp-name text-truncate fw-bold text-primary mb-0" style="font-size:0.85rem;"><a href="uploads/<?php echo safe_str($row['FILE1_NAME']);?>" target="_blank"><?php echo safe_str($row['FILE1_NAME']);?></a></div></div>
      </div>
      <?php endif;?>
      <div class="drop-zone bg-white" id="dz1">
        <div class="dz-icon">&#128196;</div>
        <div class="fw-bold small">ลากไฟล์มาวางที่นี่ หรือคลิกเลือกไฟล์</div>
        <div class="text-muted mt-1" style="font-size:.78rem">รองรับ PDF, DOC, DOCX, JPG, PNG</div>
        <input type="file" name="file1" id="file1Input" class="d-none" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
      </div>
      <div id="file1Preview"></div>
    </div>
    <div class="col-md-6">
      <label class="form-label">&#127968; ไฟล์หน้าสมุดบัญชี</label>
      <?php if(!empty($row['FILE2_NAME'])): ?>
      <div class="file-preview mt-2 p-2 border rounded bg-white shadow-sm d-flex align-items-center mb-3">
        <span style="font-size:1.8rem; margin-right:12px; line-height:1;">&#128196;</span>
        <div class="flex-grow-1 overflow-hidden"><div class="fp-name text-truncate fw-bold text-primary mb-0" style="font-size:0.85rem;"><a href="uploads/<?php echo safe_str($row['FILE2_NAME']);?>" target="_blank"><?php echo safe_str($row['FILE2_NAME']);?></a></div></div>
      </div>
      <?php endif;?>
      <div class="drop-zone bg-white" id="dz2">
        <div class="dz-icon">&#127968;</div>
        <div class="fw-bold small">ลากไฟล์มาวางที่นี่ หรือคลิกเลือกไฟล์</div>
        <div class="text-muted mt-1" style="font-size:.78rem">รองรับ PDF, DOC, DOCX, JPG, PNG</div>
        <input type="file" name="file2" id="file2Input" class="d-none" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
      </div>
      <div id="file2Preview"></div>
    </div>
  </div>
</div>

<div class="d-flex justify-content-end gap-3 mb-5">
  <a href="vendor_list.php" class="btn btn-light border px-4 py-2 text-secondary fw-bold shadow-sm">ยกเลิก</a>
  <button type="submit" class="btn btn-primary px-5 py-2 fw-bold shadow-sm">&#128190; บันทึกข้อมูล</button>
</div>
</form>

<?php
ob_start();
?>
<script>
$(function(){
  var isEdit = <?php echo $is_edit ? 'true' : 'false'; ?>;
  var myApCode = "<?php echo addslashes($edit_code); ?>";

  var taTimers = {};
  function setupTypeahead(inputId, hiddenId, ddId, actionType, staticData){
    var inp = $("#"+inputId), hid = $("#"+hiddenId), dd = $("#"+ddId);
    if(hid.val()){
      if(staticData){
        var found = staticData.filter(function(x){ return x.code === hid.val(); });
        if(found.length > 0) inp.val(found[0].code + " : " + found[0].name);
      } else {
        $.getJSON("api_vendor.php?action=get_name&type="+actionType+"&code="+encodeURIComponent(hid.val()), function(d){
          if(d.name) inp.val(hid.val() + " : " + d.name);
        });
      }
    }
    function executeSearch(){
      var q = inp.val().trim();
      if(q === "") { hid.val(""); triggerChange(actionType); }
      if(staticData){
        var res = staticData.filter(function(x){ return q==="" || x.name.indexOf(q)>-1 || x.code.indexOf(q)>-1; });
        renderTA(dd, inp, hid, actionType, res);
      } else {
        var url = "api_vendor.php?action="+actionType+"&q="+encodeURIComponent(q);
        if(actionType === "branches"){
          var bk = $("#valBank").val();
          if(!bk){ dd.empty().show().append("<div class=\"ta-item text-muted text-center\">กรุณาเลือกธนาคารก่อน</div>"); return; }
          url += "&bank_code="+encodeURIComponent(bk);
        }
        $.getJSON(url, function(d){ renderTA(dd, inp, hid, actionType, d); });
      }
    }
    inp.on("input", function(){ clearTimeout(taTimers[inputId]); taTimers[inputId] = setTimeout(executeSearch, 300); });
    inp.on("focus click", function(){ if(dd.is(":hidden")){ clearTimeout(taTimers[inputId]); executeSearch(); } });
  }
  function renderTA(dd, inp, hid, actionType, data){
    dd.empty().show();
    if(!data || data.length === 0){ dd.append("<div class=\"ta-item text-muted text-center\">ไม่พบข้อมูล</div>"); return; }
    $.each(data, function(i, v){
      var item = $("<div class=\"ta-item\"><b>"+v.code+"</b> : "+v.name+"</div>");
      item.on("mousedown", function(e){ e.preventDefault(); inp.val(v.code + " : " + v.name); hid.val(v.code); dd.hide(); triggerChange(actionType); });
      dd.append(item);
    });
  }
  function triggerChange(actionType){
    if(actionType === "juristics"){
      var v = $("#valJuristic").val();
      $("#lastNameWrap").toggle(v === "N");
      $("#juridicSec").toggle(v === "Y");
    }
  }
  $(document).on("blur", ".ta-input", function(){ var dd = $(this).siblings(".ta-dropdown"); setTimeout(function(){ dd.hide(); }, 150); });

  var arrJuristic = [ {code:"Y", name:"นิติบุคคล"}, {code:"N", name:"บุคคลธรรมดา"}, {code:"X", name:"อื่นๆ"} ];
  var arrGroup = [ {code:"1", name:"ผู้ประกอบการ"}, {code:"2", name:"หน่วยงานภายใน"}, {code:"3", name:"หน่วยงานภายนอก"}, {code:"4", name:"บุคลากร"}, {code:"5", name:"นักศึกษา"} ];

  setupTypeahead("srPrename", "valPrename", "ddPrename", "prenames");
  setupTypeahead("srPayment", "valPayment", "ddPayment", "payment_types");
  setupTypeahead("srJuristic", "valJuristic", "ddJuristic", "juristics", arrJuristic);
  setupTypeahead("srGroup", "valGroup", "ddGroup", "groups", arrGroup);
  triggerChange("juristics");

  function reindexAccounts(){ $("#accContainer .account-row").each(function(index){ $(this).find(".acc-badge").text("บัญชีที่ " + (index + 1)); }); }
  function initDynamicTA(row){
    var inpBank = row.find(".bank-search"), hidBank = row.find(".bank-code-val"), ddBank = row.find(".bank-dropdown");
    var inpBranch = row.find(".branch-search"), hidBranch = row.find(".branch-code-val"), ddBranch = row.find(".branch-dropdown");
    if(hidBank.val()){ $.getJSON("api_vendor.php?action=get_name&type=banks&code="+encodeURIComponent(hidBank.val()), function(d){ if(d.name) inpBank.val(hidBank.val()+" : "+d.name); }); }
    if(hidBranch.val()){ $.getJSON("api_vendor.php?action=get_name&type=branches&code="+encodeURIComponent(hidBranch.val()), function(d){ if(d.name) inpBranch.val(hidBranch.val()+" : "+d.name); }); }

    var dynTimer;
    inpBank.on("input focus click", function(e){
      if((e.type==="click" || e.type==="focus") && ddBank.is(":visible")) return;
      clearTimeout(dynTimer); var q=inpBank.val().trim();
      if(q==="") { hidBank.val(""); inpBranch.val(""); hidBranch.val(""); }
      dynTimer=setTimeout(function(){ $.getJSON("api_vendor.php?action=banks&q="+encodeURIComponent(q), function(d){ renderTA(ddBank, inpBank, hidBank, "dyn_bank", d); }); }, e.type==="input" ? 300 : 50);
    });

    inpBranch.on("input focus click", function(e){
      if((e.type==="click" || e.type==="focus") && ddBranch.is(":visible")) return;
      clearTimeout(dynTimer); var q=inpBranch.val().trim();
      if(q==="") hidBranch.val("");
      var bk = hidBank.val();
      if(!bk){ ddBranch.empty().show().append("<div class=\"ta-item text-muted text-center\">กรุณาเลือกธนาคารก่อน</div>"); return; }
      dynTimer=setTimeout(function(){ $.getJSON("api_vendor.php?action=branches&bank_code="+encodeURIComponent(bk)+"&q="+encodeURIComponent(q), function(d){ renderTA(ddBranch, inpBranch, hidBranch, "dyn_branch", d); }); }, e.type==="input" ? 300 : 50);
    });
  }

  $("#accContainer .account-row").each(function(){ initDynamicTA($(this)); });
  $("#addAccBtn").on("click", function(){
    var row = $("<div class=\"account-row border rounded p-3 mb-3 bg-white position-relative shadow-sm\">"
      +"<button type=\"button\" class=\"btn btn-sm btn-danger position-absolute remove-acc\" style=\"top:8px;right:8px\">&times;</button>"
      +"<div class=\"row g-3\">"
      +"<div class=\"col-12\"><span class=\"badge bg-primary fs-6 acc-badge px-3 py-2 rounded\">บัญชีใหม่</span></div>"
      +"<div class=\"col-lg-3 col-md-6 position-relative\"><label class=\"form-label small\">ธนาคาร <span class=\"text-danger\">*</span></label>"
      +"<input type=\"text\" class=\"form-control bank-search ta-input req-acc-field\" autocomplete=\"off\" placeholder=\"คลิกเพื่อค้นหา...\">"
      +"<input type=\"hidden\" name=\"acc_bank_code[]\" class=\"bank-code-val\">"
      +"<div class=\"ta-dropdown bank-dropdown\"></div></div>"
      +"<div class=\"col-lg-3 col-md-6 position-relative\"><label class=\"form-label small\">สาขา <span class=\"text-danger\">*</span></label>"
      +"<input type=\"text\" class=\"form-control branch-search ta-input req-acc-field\" autocomplete=\"off\" placeholder=\"เลือกธนาคารก่อน...\">"
      +"<input type=\"hidden\" name=\"acc_branch_code[]\" class=\"branch-code-val\">"
      +"<div class=\"ta-dropdown branch-dropdown\"></div></div>"
      +"<div class=\"col-lg-3 col-md-6\"><label class=\"form-label small\">เลขที่บัญชี <span class=\"text-danger\">*</span></label><input type=\"text\" name=\"acc_no[]\" class=\"form-control req-acc-field\"></div>"
      +"<div class=\"col-lg-3 col-md-6\"><label class=\"form-label small\">ชื่อบัญชี <span class=\"text-danger\">*</span></label><input type=\"text\" name=\"acc_name[]\" class=\"form-control req-acc-field\"></div>"
      +"</div></div>");
    $("#accContainer").append(row);
    initDynamicTA(row);
    reindexAccounts();
  });
  $(document).on("click", ".remove-acc", function(){ $(this).closest(".account-row").remove(); reindexAccounts(); });

  var apTimer, taxTimer;
  $("#apCodeInput").on("input", function(){
    if(isEdit) return;
    clearTimeout(apTimer); var v = $(this).val().trim(); var fb = $("#apCodeFeedback");
    if(!v){ fb.html(""); return; }
    apTimer = setTimeout(function(){
      $.getJSON("api_vendor.php?action=check_apcode&ap_code="+encodeURIComponent(v), function(d){
        if(d.exists){ fb.html("<span class=\"text-danger fw-bold\">&#9888; รหัสนี้ถูกใช้แล้ว กรุณาเปลี่ยน</span>"); Swal.fire({icon:"error",title:"รหัสซ้ำ!",text:"รหัสเจ้าหนี้ '"+v+"' มีในระบบแล้ว",confirmButtonText:"ตกลง"});
        } else { fb.html("<span class=\"text-success fw-bold\">&#10003; ใช้งานได้</span>"); }
      });
    }, 600);
  });

  $("#taxIdInput").on("input", function(){
    clearTimeout(taxTimer); var v = $(this).val().trim(); var fb = $("#taxFeedback");
    if(v.length < 5){ fb.html(""); return; }
    taxTimer = setTimeout(function(){
      $.getJSON("api_vendor.php?action=check_tax&tax_id="+encodeURIComponent(v)+"&ap_code="+myApCode, function(d){
        if(d.exists){ fb.html("<span class=\"text-warning fw-bold\">&#9888; มีข้อมูลแล้ว ("+d.name+") - อนุญาตให้ซ้ำได้</span>"); Swal.fire({ toast: true, position: "top-end", showConfirmButton: false, timer: 3500, icon: "info", title: "พบเลขผู้เสียภาษีนี้ในระบบแล้ว", text: "ชื่อ: "+d.name });
        } else { fb.html("<span class=\"text-success fw-bold\">&#10003; ยังไม่มีในระบบ</span>"); }
      });
    }, 800);
  });

  function setupDZ(dzId,inputId,previewId){
    var dz=$("#"+dzId), inp=$("#"+inputId), prev=$("#"+previewId);
    dz.on("click",function(){ inp.trigger("click"); });
    dz.on("dragover",function(e){ e.preventDefault(); dz.addClass("drag-over"); });
    dz.on("dragleave drop",function(){ dz.removeClass("drag-over"); });
    dz.on("drop",function(e){ e.preventDefault(); var f=e.originalEvent.dataTransfer.files; if(f.length){ inp[0].files = f; showPreview(f[0],prev,dz,inp); } });
    inp.on("change",function(){ if(this.files.length) showPreview(this.files[0],prev,dz,inp); });
    $(document).on("paste",function(e){
      var items=(e.originalEvent.clipboardData||window.clipboardData).items;
      for(var i=0;i<items.length;i++){
        if(items[i].type.indexOf("image")!==-1){
          var blob=items[i].getAsFile(); var dt=new DataTransfer(); dt.items.add(blob); inp[0].files=dt.files; showPreview(blob,prev,dz,inp);
        }
      }
    });
  }
  function showPreview(file,prev,dz,inp){
    if(!file) return; 
    var ext = file.name.split('.').pop().toLowerCase();
    var allowed = ['pdf','doc','docx','jpg','jpeg','png'];
    if(allowed.indexOf(ext) === -1){
        Swal.fire({icon:'error', title:'ไฟล์ไม่รองรับ', text:'อนุญาตเฉพาะไฟล์รูปภาพ (JPG, PNG) และไฟล์เอกสาร (PDF, DOC) เท่านั้น'});
        inp.val(''); return;
    }
    var reader=new FileReader();
    reader.onload=function(e){
      var isImg = ['jpg','jpeg','png'].indexOf(ext) !== -1;
      var icon = isImg ? '&#128444;&#65039;' : '&#128196;';
      var html="<div class=\"file-preview mt-2 p-2 border rounded bg-white shadow-sm d-flex align-items-center\">";
      if(isImg) { html+="<img src=\""+e.target.result+"\" style=\"height:40px; width:40px; object-fit:cover; border-radius:6px; margin-right:12px; border:1px solid #e2e8f0;\">"; } 
      else { html+="<span style=\"font-size:1.8rem; margin-right:12px; line-height:1;\">"+icon+"</span>"; }
      html+="<div class=\"flex-grow-1 overflow-hidden\"><div class=\"fp-name text-truncate fw-bold text-primary mb-0\" style=\"font-size:0.85rem;\">"+file.name+"</div><div class=\"text-muted\" style=\"font-size:0.7rem;\">"+Math.round(file.size/1024)+" KB</div></div>";
      html+="<button type=\"button\" class=\"btn btn-sm btn-light text-danger ms-2\" onclick=\"$(this).closest(\'.file-preview\').remove(); $('#"+inp.attr('id')+"').val('');\">&times;</button></div>";
      prev.html(html); dz.find(".fw-bold.small").text(file.name);
    }; 
    reader.readAsDataURL(file);
  }
  setupDZ("dz1","file1Input","file1Preview"); setupDZ("dz2","file2Input","file2Preview");

  $("#vendorForm").on("submit",function(e){
    e.preventDefault();
    if(!$("#firstNameInput").val().trim()){ Swal.fire({icon:"warning",title:"ข้อมูลไม่ครบถ้วน",text:"กรุณากรอก ชื่อ / ชื่อนิติบุคคล"}); return; }
    if(!$("#valPrename").val()){ Swal.fire({icon:"warning",title:"ข้อมูลไม่ครบถ้วน",text:"กรุณาค้นหาและเลือก คำนำหน้า"}); return; }
    if(!$("#valJuristic").val()){ Swal.fire({icon:"warning",title:"ข้อมูลไม่ครบถ้วน",text:"กรุณาค้นหาและเลือก ประเภทเจ้าหนี้"}); return; }

    var accValid = true;
    if($("#accContainer .account-row").length > 0){
        $("#accContainer .account-row").each(function(){
            var bk = $(this).find(".bank-code-val").val(), br = $(this).find(".branch-code-val").val();
            var ano = $(this).find("input[name='acc_no[]']").val().trim(), anm = $(this).find("input[name='acc_name[]']").val().trim();
            if(!bk || !br || !ano || !anm) { accValid = false; }
        });
    }
    if(!accValid){ Swal.fire({icon:"warning", title:"ข้อมูลบัญชีไม่ครบถ้วน", text:"กรุณากรอกข้อมูล ธนาคาร สาขา เลขที่บัญชี และชื่อบัญชี ให้ครบทุกรายการ หรือกดลบ (X) บัญชีที่ไม่ได้ใช้งานออก"}); return; }

    var textWarn = "ยืนยันการบันทึกข้อมูล?";
    if($("#accContainer .account-row").length > 0){ textWarn = "บัญชีที่ 1 จะถูกนำไปเป็นบัญชีตั้งต้น (งบประมาณและรายได้) โดยอัตโนมัติ"; }

    Swal.fire({
      title: "บันทึกข้อมูล", text: textWarn, icon: "question", showCancelButton: true,
      confirmButtonText: "&#128190; บันทึก", cancelButtonText: "ยกเลิก", confirmButtonColor: "#2563eb"
    }).then(function(res){
      if(!res.isConfirmed) return;
      var fd = new FormData(document.getElementById("vendorForm"));
      $.ajax({
        url:"api_vendor.php?action=save", type:"POST", data:fd, processData:false, contentType:false, dataType:"json",
        success:function(d){
          if(d.success){ Swal.fire({icon:"success",title:"บันทึกสำเร็จ",html:"รหัสเจ้าหนี้: <b>"+d.ap_code+"</b>",timer:2000,showConfirmButton:false}).then(function(){ window.location="vendor_list.php"; });
          } else { Swal.fire({icon:"error",title:"พบข้อผิดพลาด",text:d.message}); }
        }, error:function(){ Swal.fire({icon:"error",title:"Connection Error"}); }
      });
    });
  });
});
</script>
<?php
$page_script = ob_get_clean();
require_once 'includes/footer.php';
EOT
);

// ============================================================
// vendor_list.php
// ============================================================
wf('vendor_list.php', <<<'EOT'
<?php
$page_icon = '&#8801;';
$page_title='ทะเบียนเจ้าหนี้';
require_once 'includes/header.php';
$role=get_role();
$role_js=json_encode($role);
$uid_js=json_encode(isset($_SESSION['user_id'])?$_SESSION['user_id']:'');
?>
<div class="card-modern shadow-sm border-0">
  <div class="card-body p-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4 pb-3 border-bottom">
      <h5 class="fw-bold mb-0 text-primary d-flex align-items-center gap-2">
        <span style="font-size:1.4rem; color:#3b48c2;">&#128101;</span> <span style="color:#3b48c2;">ทะเบียนเจ้าหนี้</span>
      </h5>
      <div class="d-flex gap-2 align-items-center flex-wrap">
        <div class="btn-group" role="group">
          <input type="radio" class="btn-check" name="stTab" id="st_all" value="" checked>
          <label class="btn btn-sm btn-primary px-3" for="st_all">ทั้งหมด</label>
          <input type="radio" class="btn-check" name="stTab" id="st_pend" value="N">
          <label class="btn btn-sm btn-outline-warning px-3" for="st_pend">รออนุมัติ</label>
          <input type="radio" class="btn-check" name="stTab" id="st_app" value="Y">
          <label class="btn btn-sm btn-outline-success px-3" for="st_app">อนุมัติแล้ว</label>
        </div>
      </div>
    </div>

    <div class="row g-3 mb-4 align-items-end bg-light p-3 rounded border border-light">
      <div class="col-md-3 col-sm-6">
        <label class="form-label small mb-1 fw-bold text-secondary">วันที่เริ่มต้น</label>
        <input type="date" id="dateFrom" class="form-control">
      </div>
      <div class="col-md-3 col-sm-6">
        <label class="form-label small mb-1 fw-bold text-secondary">ถึงวันที่</label>
        <input type="date" id="dateTo" class="form-control">
      </div>
      <div class="col-md-4 col-sm-12">
        <button id="btnDateFilter" class="btn btn-primary px-4 fw-bold shadow-sm" style="background:#2563eb; border-color:#2563eb;">&#128269; กรองข้อมูล</button>
        <button id="btnDateClear" class="btn btn-white bg-white border px-4 fw-bold ms-2 text-dark">ล้าง</button>
      </div>
    </div>

    <div class="table-responsive">
      <table id="vendorTable" class="table table-hover w-100 align-middle table-gradient">
        <thead><tr>
          <th>รหัส</th>
          <th>วันที่สร้าง</th>
          <th>คำนำหน้า</th>
          <th>ชื่อ</th>
          <th>โทรศัพท์</th>
          <th>ประเภท</th>
          <th>เลขผู้เสียภาษี</th>
          <th>บัญชีธนาคาร (หลัก)</th>
          <th>สถานะ</th>
          <th class="text-center">จัดการ</th>
        </tr></thead>
      </table>
    </div>
  </div>
</div>

<div class="modal fade detail-modal" id="detailModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header bg-primary text-white border-0">
        <h5 class="modal-title fw-bold">&#128196; รายละเอียดข้อมูลเจ้าหนี้</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body bg-light" id="modalBody">
        <div class="text-center py-5"><div class="spinner-border text-primary" style="width:3rem;height:3rem;"></div></div>
      </div>
      <div class="modal-footer bg-white border-0">
        <button type="button" class="btn btn-light border px-4 fw-bold" data-bs-dismiss="modal">ปิด</button>
        <button type="button" class="btn btn-primary px-4 fw-bold shadow-sm" id="modalEditBtn">&#9998; แก้ไขข้อมูล</button>
      </div>
    </div>
  </div>
</div>

<?php
ob_start();
?>
<script>
$(function(){
  var role=<?php echo $role_js; ?>, myUid=<?php echo $uid_js; ?>;

  function getFileIcon(filename) {
      if(!filename) return '';
      var ext = filename.split('.').pop().toLowerCase();
      if(['pdf','doc','docx'].indexOf(ext) !== -1) return '&#128196;';
      if(['jpg','jpeg','png','gif'].indexOf(ext) !== -1) return '&#128444;&#65039;';
      return '&#128193;';
  }

  var tbl=$("#vendorTable").DataTable({
    processing:true, serverSide:true, scrollX:true,
    ajax:{
      url:"api_vendor_list.php?action=list", type:"POST",
      data:function(d){
        d.status=$("input[name=stTab]:checked").val();
        d.date_from=$("#dateFrom").val();
        d.date_to=$("#dateTo").val();
      },
      error: function (xhr, error, code) {
        console.error("DataTables Error: ", xhr.responseText);
      }
    },
    columns:[
      {data:"AP_CODE",width:"90px"},
      {data:"CR_DATE",width:"100px"},
      {data:"PRENAME", render: function(v){ return v?v:"-"; }},
      {data:"FIRST_NAME", render: function(v){ return v?v:"-"; }},
      {data:"TELEPHONE", render: function(v){ return v?v:"-"; }},
      {data:"JURISTIC_YN",width:"90px",render:function(v){
        if(v==="Y") return "<span class=\"badge bg-primary px-2 py-1\">นิติบุคคล</span>";
        if(v==="N") return "<span class=\"badge bg-secondary px-2 py-1\">บุคคลธรรมดา</span>";
        return "<span class=\"badge bg-light text-dark border px-2 py-1\">อื่นๆ</span>";
      }},
      {data:"TAX_ID", render: function(v){ return v?v:"-"; }},
      {data:"ACCOUNT_INFO",render:function(v){
        if(!v) return "<span class=\"text-muted\">-</span>";
        var s=v.length>22?v.substring(0,22)+"…":v;
        return "<span data-bs-toggle=\"tooltip\" title=\""+v+"\">"+s+"</span>";
      }},
      {data:"ACTIVE_YN",width:"110px",orderable:false,render:function(v,t,r){
        var canApp=false;
        if(role==="ADMIN_FULL"){ 
            canApp=true; 
        } else if(role==="ADMIN_LIMITED"){ 
            var d=String(r.CR_DIV_CODE||""); 
            var isOwn = (r.CR_BY === myUid);
            if(v === 'N' && (isOwn || d.indexOf("10") !== 0)) {
                canApp = true;
            }
        } 
        
        var isOn=(v==="Y"), dis=canApp?"":" disabled";
        var lbCls=!canApp?"noright":(isOn?"approved":"pending");
        var lbTxt=isOn?"อนุมัติแล้ว":"รออนุมัติ";
        
        return "<div class=\"sw-wrap\"><div class=\"form-check form-switch mb-0\">"
          +"<input class=\"form-check-input sw toggle-act\" type=\"checkbox\" data-id=\""+r.AP_CODE+"\" data-div=\""+(r.CR_DIV_CODE||"")+"\""+(isOn?" checked":"")+dis+"></div>"
          +"<label class=\"sw-lbl "+lbCls+"\" id=\"lbl_"+r.AP_CODE+"\">"+lbTxt+"</label></div>";
      }},
      {data:null,orderable:false,width:"90px",className:"text-center",render:function(v,t,r){
        var canEdit=false;
        if(role==="ADMIN_FULL"){ 
            canEdit=true; 
        } else if(role==="ADMIN_LIMITED"){ 
            var d=String(r.CR_DIV_CODE||""); 
            var isOwn = (r.CR_BY === myUid);
            if(isOwn || d.indexOf("10") !== 0) canEdit=true;
        } else if(role==="OFFICER"){
            if(r.ACTIVE_YN==="N" && r.CR_BY===myUid) canEdit=true;
        }
        
        var b="";
        if(canEdit) b+="<a href=\"vendor_form.php?edit="+r.AP_CODE+"\" class=\"btn btn-sm btn-light border text-primary me-1\" title=\"แก้ไข\">&#9998;</a>";
        b+="<button class=\"btn btn-sm btn-light border text-info btn-view\" data-id=\""+r.AP_CODE+"\" title=\"ดูข้อมูลรายละเอียด\">&#128269;</button>";
        return b;
      }}
    ],
    dom:"<\"d-flex justify-content-between align-items-center mb-3\"Bf><\"table-responsive\"t><\"d-flex justify-content-between align-items-center mt-3\"ip>",
    buttons:[{extend:"excel", className:"btn btn-success px-4 fw-bold shadow-sm", text:"Export Excel"}],
    language:{
      url:"//cdn.datatables.net/plug-ins/1.13.7/i18n/th.json",
      emptyTable: "ไม่พบข้อมูล กรุณาตรวจสอบเงื่อนไขการค้นหา"
    }, 
    order:[[1,"desc"]], pageLength:25
  });

  $("input[name=stTab]").on("change",function(){ 
      $("label[for^='st_']").removeClass("btn-primary").addClass("btn-outline-" + ($(this).attr("id")==="st_all"?"primary":($(this).attr("id")==="st_pend"?"warning":"success")));
      if($(this).attr("id")==="st_all") $("label[for='st_all']").removeClass("btn-outline-primary").addClass("btn-primary");
      tbl.ajax.reload(); 
  });
  $("#btnDateFilter").on("click",function(){ tbl.ajax.reload(); });
  $("#btnDateClear").on("click",function(){ $("#dateFrom,#dateTo").val(""); tbl.ajax.reload(); });

  $(document).on("change",".toggle-act",function(){
    var me=$(this), apCode=me.data("id");
    var nv=me.is(":checked")?"Y":"N", ov=nv==="Y"?"N":"Y";
    Swal.fire({
      title:nv==="Y"?"ยืนยันการอนุมัติ?":"ยืนยันการยกเลิกอนุมัติ?",
      html:"รหัสเจ้าหนี้: <b>"+apCode+"</b>",icon:"question",
      showCancelButton:true, confirmButtonText:nv==="Y"?"&#10003; ยืนยัน":"&#9711; ยกเลิก",
      cancelButtonText:"ปิด", confirmButtonColor:nv==="Y"?"#10b981":"#f59e0b"
    }).then(function(res){
      if(!res.isConfirmed){ me.prop("checked",ov==="Y"); return; }
      $.post("api_vendor.php?action=toggle_approve",{ap_code:apCode,active_yn:nv,cr_div_code:me.data("div")},function(d){
        if(d.success){
          var lbl=$("#lbl_"+apCode), cls=nv==="Y"?"approved":"pending", txt=nv==="Y"?"อนุมัติแล้ว":"รออนุมัติ";
          lbl.removeClass("approved pending noright").addClass(cls).html(txt);
          
          if(role === 'ADMIN_LIMITED' && nv === 'Y') {
              me.prop("disabled", true);
              lbl.removeClass("approved pending").addClass("noright");
          }
          
          Swal.fire({icon:"success",title:nv==="Y"?"อนุมัติสำเร็จ!":"ยกเลิกอนุมัติแล้ว",timer:1500,showConfirmButton:false});
        } else {
          me.prop("checked",ov==="Y"); Swal.fire({icon:"error",title:"ไม่มีสิทธิ์",text:d.message});
        }
      },"json");
    });
  });

  var currentEditId="";
  $(document).on("click",".btn-view",function(){
    var id=$(this).data("id"); currentEditId=id;
    $("#modalBody").html("<div class=\"text-center py-5\"><div class=\"spinner-border text-primary\" style=\"width:3rem;height:3rem;\"></div></div>");
    $("#detailModal").modal("show");

    $.getJSON("api_vendor_list.php?action=detail&ap_code="+encodeURIComponent(id),function(r){
      if(r.error){ $("#modalBody").html("<div class=\"alert alert-danger\">"+r.error+"</div>"); return; }
      
      function col(lbl,val){ var v = val ? val : '<span class=\"text-muted\">-</span>'; return "<div class=\"col-md-6 mb-3\"><div class=\"text-muted small fw-bold mb-1\">"+lbl+"</div><div class=\"text-dark\">"+v+"</div></div>"; }
      function col12(lbl,val){ var v = val ? val : '<span class=\"text-muted\">-</span>'; return "<div class=\"col-12 mb-3\"><div class=\"text-muted small fw-bold mb-1\">"+lbl+"</div><div class=\"text-dark\">"+v+"</div></div>"; }
      function col3(lbl,val){ var v = val ? val : '<span class=\"text-muted\">-</span>'; return "<div class=\"col-md-3 mb-3\"><div class=\"text-muted small fw-bold mb-1\">"+lbl+"</div><div class=\"text-dark\">"+v+"</div></div>"; }

      var jType = r.JURISTIC_YN === 'Y' ? 'นิติบุคคล' : (r.JURISTIC_YN === 'N' ? 'บุคคลธรรมดา' : 'อื่นๆ');
      var grpMap = {'1':'ผู้ประกอบการ','2':'หน่วยงานภายใน','3':'หน่วยงานภายนอก','4':'บุคลากร','5':'นักศึกษา'};
      var groupName = grpMap[r.AP_GROUP] || r.AP_GROUP;
      var fullName = (r.PRENAME?r.PRENAME+" ":"") + (r.FIRST_NAME?r.FIRST_NAME:"") + " " + (r.LAST_NAME?r.LAST_NAME:"");

      var h = "<div class=\"container-fluid px-0\">";
      
      h += "<div class=\"card shadow-sm border-0 mb-4 rounded-3\"><div class=\"card-body p-4\">";
      h += "<h6 class=\"text-primary fw-bold mb-4 border-bottom pb-2\" style=\"color:#3730a3 !important;\">&#128269; ข้อมูลหลัก (Main Info)</h6><div class=\"row\">";
      h += col("รหัสเจ้าหนี้", r.AP_CODE);
      h += col("เลขประจำตัวผู้เสียภาษี", r.TAX_ID);
      h += col("ชื่อ / ชื่อนิติบุคคล", fullName);
      h += col("ประเภทเจ้าหนี้", jType);
      h += col("กลุ่มเจ้าหนี้", r.AP_GROUP ? r.AP_GROUP + ' : ' + groupName : '-');
      h += col("ประเภทการจ่าย", r.PAY_TYPE);
      h += "</div></div></div>";

      h += "<div class=\"card shadow-sm border-0 mb-4 rounded-3\"><div class=\"card-body p-4\">";
      h += "<h6 class=\"text-primary fw-bold mb-4 border-bottom pb-2\" style=\"color:#2563eb !important;\">&#128222; ข้อมูลรายละเอียดและการติดต่อ</h6><div class=\"row\">";
      h += col3("ผู้ติดต่อ", r.CONTACT_PERSON);
      h += col3("โทรศัพท์", r.TELEPHONE);
      h += col3("อีเมล", r.AP_MAIL);
      h += col3("โทรสาร", r.FAX);
      h += col12("ที่อยู่", r.ADDR);
      h += col12("หมายเหตุ", r.REMARK);
      h += "</div></div></div>";

      if(r.JURISTIC_YN === 'Y'){
        h += "<div class=\"card shadow-sm border-0 mb-4 rounded-3\"><div class=\"card-body p-4\">";
        h += "<h6 class=\"text-success fw-bold mb-4 border-bottom pb-2\" style=\"color:#059669 !important;\">&#127970; ข้อมูลนิติบุคคล</h6><div class=\"row\">";
        h += col("เลขทะเบียนพาณิชย์", r.BIZREGIS_CERT);
        h += col("วันที่จดทะเบียน", r.BIZREGIS_DATE_FMT);
        h += col12("สถานที่จดทะเบียน", r.BIZREGIS_PLACE);
        h += col("ผู้มีอำนาจลงนาม", r.AUTHORITY);
        h += col("ผู้รับมอบอำนาจ", r.PROXY);
        h += col12("ชื่อผู้รับเงิน", r.PAY_NAME);
        h += "</div></div></div>";
      }

      h += "<div class=\"card shadow-sm border-0 mb-4 rounded-3\"><div class=\"card-body p-4\">";
      h += "<h6 class=\"text-warning fw-bold mb-4 border-bottom pb-2\" style=\"color:#d97706 !important;\">&#127968; ข้อมูลบัญชีธนาคารตั้งต้น (อัตโนมัติ)</h6><div class=\"row\">";
      h += col("ธนาคาร", r.BANK_NAME_AP ? r.BANK_CODE_AP + " : " + r.BANK_NAME_AP : "-");
      h += col("สาขา", r.BRANCH_CODE_AP);
      h += col("เลขที่บัญชี", r.ACCOUNT_NO_AP);
      h += col("ชื่อบัญชี", r.ACCOUNT_NAME_AP);
      h += "</div></div></div>";

      if(r.FILE1_NAME || r.FILE2_NAME){
        h += "<div class=\"card shadow-sm border-0 mb-4 rounded-3\"><div class=\"card-body p-4\">";
        h += "<h6 class=\"text-info fw-bold mb-4 border-bottom pb-2\" style=\"color:#0284c7 !important;\">&#128196; ไฟล์แนบเอกสาร</h6><div class=\"row\">";
        
        if(r.FILE1_NAME){
            var icon1 = getFileIcon(r.FILE1_NAME);
            var link1 = "<a href=\"uploads/"+r.FILE1_NAME+"\" target=\"_blank\" class=\"text-decoration-none fw-bold d-flex align-items-center gap-2\" style=\"font-size:1.1rem;\"><span style=\"font-size:1.4rem;\">"+icon1+"</span> <span class=\"text-primary text-decoration-underline\" style=\"font-size:0.9rem;\">"+r.FILE1_NAME+"</span></a>";
            h += col12("เอกสารจดทะเบียน", link1);
        }
        if(r.FILE2_NAME){
            var icon2 = getFileIcon(r.FILE2_NAME);
            var link2 = "<a href=\"uploads/"+r.FILE2_NAME+"\" target=\"_blank\" class=\"text-decoration-none fw-bold d-flex align-items-center gap-2\" style=\"font-size:1.1rem;\"><span style=\"font-size:1.4rem;\">"+icon2+"</span> <span class=\"text-primary text-decoration-underline\" style=\"font-size:0.9rem;\">"+r.FILE2_NAME+"</span></a>";
            h += col12("หน้าสมุดบัญชี", link2);
        }
        h += "</div></div></div>";
      }
      
      var crName = r.CR_USER_NAME ? r.CR_USER_NAME + " ("+r.CR_BY+")" : (r.CR_BY||"-");
      var crDiv = (r.CR_DIV_CODE||"-") + (r.CR_DIV_NAME ? " : "+r.CR_DIV_NAME : "");
      h += "<div class=\"d-flex justify-content-end mt-2 mb-1\">";
      h += "<div class=\"bg-white px-4 py-2 rounded-3 shadow-sm border\" style=\"min-width: 300px;\">";
      h += "<div class=\"mb-1 small text-muted\">&#128100; ผู้สร้างรายการ: <span class=\"text-primary fw-bold\">" + crName + "</span></div>";
      h += "<div class=\"mb-1 small text-muted\">&#127970; หน่วยงาน: <span class=\"text-success fw-bold\">" + crDiv + "</span></div>";
      h += "<div class=\"small text-muted\">&#128197; วันที่สร้าง: <span class=\"text-dark fw-bold\">" + (r.CR_DATE_FMT||"-") + "</span></div>";
      h += "</div></div>";

      h += "</div>";
      $("#modalBody").html(h);
    });
  });
  $("#modalEditBtn").on("click",function(){ if(currentEditId) window.location="vendor_form.php?edit="+currentEditId; });
});
</script>
<?php
$page_script = ob_get_clean();
require_once 'includes/footer.php';
EOT
);

// ============================================================
// api_vendor.php
// ============================================================
wf('api_vendor.php', <<<'EOT'
<?php
require_once 'config.php';
check_login();
header('Content-Type: application/json; charset=UTF-8');
error_reporting(0);
if(ob_get_level()) ob_clean();

$action=isset($_GET['action'])?$_GET['action']:(isset($_POST['action'])?$_POST['action']:'');
$conn=db_connect();

switch($action){
  case 'get_name': 
    $type = trim(isset($_GET['type'])?$_GET['type']:'');
    $code = trim(isset($_GET['code'])?$_GET['code']:'');
    $sql = "";
    if($type==='prenames') $sql="SELECT PRENAME AS N FROM DB_PRENAME WHERE PREN_CODE=:c";
    if($type==='banks')    $sql="SELECT BANK_NAME AS N FROM DB_BANK WHERE BANK_CODE=:c";
    if($type==='branches') $sql="SELECT BRANCH_NAME AS N FROM DB_BRANCH WHERE BRANCH_CODE=:c";
    if($type==='payment_types') $sql="SELECT PAY_DESC AS N FROM FN_PAYMENT_TYPE WHERE PAY_TYPE=:c";
    if($sql!==""){
      $stm=oci_parse($conn,$sql); oci_bind_by_name($stm,':c',$code,-1); oci_execute($stm,OCI_DEFAULT);
      $r=oci_fetch_assoc($stm); oci_free_statement($stm); echo json_encode(array('name'=>$r?$r['N']:''));
    } else { echo json_encode(array('name'=>'')); }
    break;

  case 'prenames':
    $q=trim(isset($_GET['q'])?$_GET['q']:'');
    $sql="SELECT * FROM (SELECT PREN_CODE,PRENAME FROM DB_PRENAME WHERE UPPER(PRENAME) LIKE UPPER(:q) OR UPPER(PREN_CODE) LIKE UPPER(:q) ORDER BY PREN_CODE) WHERE ROWNUM <= 30";
    $stm=oci_parse($conn,$sql); $w='%'.$q.'%'; oci_bind_by_name($stm,':q',$w,-1); oci_execute($stm,OCI_DEFAULT);
    $out=array(); while($r=oci_fetch_assoc($stm)) $out[]=array('code'=>$r['PREN_CODE'],'name'=>$r['PRENAME']);
    echo json_encode($out); break;

  case 'banks':
    $q=trim(isset($_GET['q'])?$_GET['q']:'');
    $sql="SELECT * FROM (SELECT BANK_CODE,BANK_NAME FROM DB_BANK WHERE UPPER(BANK_NAME) LIKE UPPER(:q) OR UPPER(BANK_CODE) LIKE UPPER(:q) ORDER BY BANK_NAME) WHERE ROWNUM <= 30";
    $stm=oci_parse($conn,$sql); $w='%'.$q.'%'; oci_bind_by_name($stm,':q',$w,-1); oci_execute($stm,OCI_DEFAULT);
    $out=array(); while($r=oci_fetch_assoc($stm)) $out[]=array('code'=>$r['BANK_CODE'],'name'=>$r['BANK_NAME']);
    echo json_encode($out); break;

  case 'branches':
    $bk=trim(isset($_GET['bank_code'])?$_GET['bank_code']:'');
    $q=trim(isset($_GET['q'])?$_GET['q']:'');
    if(!$bk){ echo json_encode(array()); break; }
    $sql="SELECT * FROM (SELECT BRANCH_CODE,BRANCH_NAME FROM DB_BRANCH WHERE BANK_CODE=:bk AND (UPPER(BRANCH_NAME) LIKE UPPER(:q) OR UPPER(BRANCH_CODE) LIKE UPPER(:q)) ORDER BY BRANCH_NAME) WHERE ROWNUM <= 30";
    $stm=oci_parse($conn,$sql); $w='%'.$q.'%'; oci_bind_by_name($stm,':bk',$bk,-1); oci_bind_by_name($stm,':q',$w,-1); oci_execute($stm,OCI_DEFAULT);
    $out=array(); while($r=oci_fetch_assoc($stm)) $out[]=array('code'=>$r['BRANCH_CODE'],'name'=>$r['BRANCH_NAME']);
    echo json_encode($out); break;

  case 'payment_types': 
    $q=trim(isset($_GET['q'])?$_GET['q']:'');
    $sql="SELECT * FROM (SELECT PAY_TYPE,PAY_DESC FROM FN_PAYMENT_TYPE WHERE UPPER(PAY_DESC) LIKE UPPER(:q) OR UPPER(PAY_TYPE) LIKE UPPER(:q) ORDER BY PAY_TYPE) WHERE ROWNUM <= 30";
    $stm=oci_parse($conn,$sql); $w='%'.$q.'%'; oci_bind_by_name($stm,':q',$w,-1); oci_execute($stm,OCI_DEFAULT);
    $out=array(); while($r=oci_fetch_assoc($stm)) $out[]=array('code'=>$r['PAY_TYPE'],'name'=>$r['PAY_DESC']);
    echo json_encode($out); break;

  case 'check_apcode':
    $apc=trim(isset($_GET['ap_code'])?$_GET['ap_code']:'');
    $stm=oci_parse($conn,"SELECT COUNT(*) FROM AP_REQUEST_MEMBER WHERE AP_CODE=:c");
    oci_bind_by_name($stm,':c',$apc,15); oci_execute($stm,OCI_DEFAULT); $r=oci_fetch_row($stm);
    echo json_encode(array('exists'=>((int)$r[0]>0))); break;

  case 'check_tax':
    $tid=trim(isset($_GET['tax_id'])?$_GET['tax_id']:''); $apc=trim(isset($_GET['ap_code'])?$_GET['ap_code']:'');
    $sql="SELECT FIRST_NAME||' '||LAST_NAME AS UNAME FROM AP_REQUEST_MEMBER WHERE TAX_ID=:tid";
    if($apc!=='') $sql.=" AND AP_CODE!='".$apc."'";
    $stm=oci_parse($conn,$sql); oci_bind_by_name($stm,':tid',$tid,-1); oci_execute($stm,OCI_DEFAULT); $r=oci_fetch_assoc($stm);
    echo $r?json_encode(array('exists'=>true,'name'=>$r['UNAME'])):json_encode(array('exists'=>false)); break;

  case 'save':
    $apc=trim(isset($_POST['ap_code'])?$_POST['ap_code']:'');
    $apc_manual=trim(isset($_POST['ap_code_manual'])?$_POST['ap_code_manual']:'');
    $is_new=empty($apc);

    if($is_new){
      if($apc_manual!==''){
        $chk=oci_parse($conn,"SELECT COUNT(*) FROM AP_REQUEST_MEMBER WHERE AP_CODE=:c");
        oci_bind_by_name($chk,':c',$apc_manual,15); oci_execute($chk,OCI_DEFAULT); $cr=oci_fetch_row($chk);
        if((int)$cr[0]>0){ echo json_encode(array('success'=>false,'message'=>'รหัสเจ้าหนี้ซ้ำในระบบแล้ว')); break; }
        $apc=$apc_manual;
      } else {
        $stm=oci_parse($conn,"SELECT 'AP'||LPAD(NVL(MAX(TO_NUMBER(SUBSTR(AP_CODE,3))),0)+1,8,'0') AS NC FROM AP_REQUEST_MEMBER");
        oci_execute($stm,OCI_DEFAULT); $r=oci_fetch_assoc($stm); $apc=$r['NC'];
      }
    } else {
      $chkStm = oci_parse($conn, "SELECT m.ACTIVE_YN, m.CR_BY, u.DIV_CODE FROM AP_REQUEST_MEMBER m LEFT JOIN SU_USER u ON m.CR_BY = u.USER_ID WHERE m.AP_CODE=:c");
      oci_bind_by_name($chkStm, ':c', $apc, 15); oci_execute($chkStm);
      $cRow = oci_fetch_assoc($chkStm);
      if($cRow && !can_edit($cRow['ACTIVE_YN'], $cRow['CR_BY'], $cRow['DIV_CODE'])){
          echo json_encode(array('success'=>false,'message'=>'คุณไม่มีสิทธิ์แก้ไขข้อมูลเจ้าหนี้รายนี้')); break;
      }
    }

    $jt=isset($_POST['juristic_type'])?$_POST['juristic_type']:'N';
    $uid=isset($_SESSION['user_id'])?$_SESSION['user_id']:'';
    $pay_type=isset($_POST['payment_type'])?$_POST['payment_type']:'';

    $p=array(
      'prename_code'=>isset($_POST['prename_code'])?$_POST['prename_code']:'', 'first_name'=>isset($_POST['first_name'])?$_POST['first_name']:'',
      'last_name'=>isset($_POST['last_name'])?$_POST['last_name']:'', 
      'cr_term'=>isset($_POST['cr_term'])?$_POST['cr_term']:'0', 'addr'=>isset($_POST['addr'])?$_POST['addr']:'',
      'telephone'=>isset($_POST['telephone'])?$_POST['telephone']:'', 'fax'=>isset($_POST['fax'])?$_POST['fax']:'',
      'remark'=>isset($_POST['remark'])?$_POST['remark']:'', 'contact_person'=>isset($_POST['contact_person'])?$_POST['contact_person']:'',
      'tax_id'=>isset($_POST['tax_id'])?$_POST['tax_id']:'', 'authority'=>isset($_POST['authority'])?$_POST['authority']:'',
      'bizregis_cert'=>isset($_POST['bizregis_cert'])?$_POST['bizregis_cert']:'', 'ap_group'=>isset($_POST['ap_group'])?$_POST['ap_group']:'3',
      'bizregis_date'=>isset($_POST['bizregis_date'])?$_POST['bizregis_date']:'', 'bizregis_place'=>isset($_POST['bizregis_place'])?$_POST['bizregis_place']:'',
      'proxy'=>isset($_POST['proxy'])?$_POST['proxy']:'', 'pay_name'=>isset($_POST['pay_name'])?$_POST['pay_name']:'',
      'ap_mail'=>isset($_POST['ap_mail'])?$_POST['ap_mail']:''
    );

    $upload_dir=UPLOAD_DIR; if(!is_dir($upload_dir)) mkdir($upload_dir,0755,true);
    $file1=''; $file2='';
    $allowed = array('pdf','doc','docx','jpg','jpeg','png');
    
    foreach(array('file1'=>'file1','file2'=>'file2') as $fkey=>$fname){
      if(isset($_FILES[$fkey])&&$_FILES[$fkey]['error']===0){
        $ext=strtolower(pathinfo($_FILES[$fkey]['name'],PATHINFO_EXTENSION));
        if(!in_array($ext, $allowed)){
            echo json_encode(array('success'=>false,'message'=>"ประเภทไฟล์ของ {$_FILES[$fkey]['name']} ไม่รองรับ กรุณาแนบเฉพาะไฟล์รูปภาพ หรือ เอกสาร(PDF/Word) เท่านั้น"));
            exit;
        }
        $newname=$apc.'_'.$fkey.'_'.time().'.'.$ext;
        if(move_uploaded_file($_FILES[$fkey]['tmp_name'],$upload_dir.$newname)){ 
            if($fkey==='file1') $file1=$newname; else $file2=$newname; 
        } else {
            echo json_encode(array('success'=>false,'message'=>"ไม่สามารถบันทึกไฟล์ {$_FILES[$fkey]['name']} เข้าโฟลเดอร์ uploads ได้ ตรวจสอบ Permission ของโฟลเดอร์"));
            exit;
        }
      }
    }

    if($is_new){
      $sql="INSERT INTO AP_REQUEST_MEMBER (AP_CODE,REQUEST_DATE,PRENAME_CODE,FIRST_NAME,LAST_NAME,CR_TERM,ADDR,TELEPHONE,FAX,REMARK,JURISTIC_YN,ACTIVE_YN,CR_BY,CR_DATE,CONTACT_PERSON,TAX_ID,AUTHORITY,BIZREGIS_CERT,AP_GROUP,BIZREGIS_DATE,BIZREGIS_PLACE,PROXY,PAY_NAME,AP_MAIL,FILE1_NAME,FILE2_NAME) "
         . "VALUES(:ap_code,SYSDATE,:prename_code,:first_name,:last_name,:cr_term,:addr,:telephone,:fax,:remark,:juristic_yn,'N',:cr_by,SYSDATE,:contact_person,:tax_id,:authority,:bizregis_cert,:ap_group,TO_DATE(:bizregis_date,'YYYY-MM-DD'),:bizregis_place,:proxy,:pay_name,:ap_mail,:file1,:file2)";
    } else {
      $upd_file= ($file1!==''?",FILE1_NAME=:file1":'').($file2!==''?",FILE2_NAME=:file2":'');
      $sql="UPDATE AP_REQUEST_MEMBER SET PRENAME_CODE=:prename_code,FIRST_NAME=:first_name,LAST_NAME=:last_name,CR_TERM=:cr_term,ADDR=:addr,TELEPHONE=:telephone,FAX=:fax,REMARK=:remark,JURISTIC_YN=:juristic_yn,UPD_BY=:cr_by,UPD_DATE=SYSDATE,CONTACT_PERSON=:contact_person,TAX_ID=:tax_id,AUTHORITY=:authority,BIZREGIS_CERT=:bizregis_cert,AP_GROUP=:ap_group,BIZREGIS_DATE=TO_DATE(:bizregis_date,'YYYY-MM-DD'),BIZREGIS_PLACE=:bizregis_place,PROXY=:proxy,PAY_NAME=:pay_name,AP_MAIL=:ap_mail ".$upd_file." WHERE AP_CODE=:ap_code";
    }

    $stm=oci_parse($conn,$sql); oci_bind_by_name($stm,':ap_code',$apc,15); oci_bind_by_name($stm,':juristic_yn',$jt,1); oci_bind_by_name($stm,':cr_by',$uid,20);
    foreach($p as $k=>$v) oci_bind_by_name($stm,':'.$k,$p[$k],-1);
    if($is_new||$file1!=='') oci_bind_by_name($stm,':file1',$file1,-1); if($is_new||$file2!=='') oci_bind_by_name($stm,':file2',$file2,-1);
    
    $ok=oci_execute($stm,OCI_NO_AUTO_COMMIT);
    if(!$ok){ $e=oci_error($conn); echo json_encode(array('success'=>false,'message'=>$e['message'])); break; }

    oci_execute(oci_parse($conn,"DELETE FROM AP_REQUEST_MEMBER_ACCOUNT WHERE AP_CODE='".$apc."'"), OCI_NO_AUTO_COMMIT);

    $banks =isset($_POST['acc_bank_code'])?$_POST['acc_bank_code']:array();
    $branch=isset($_POST['acc_branch_code'])?$_POST['acc_branch_code']:array();
    $anos  =isset($_POST['acc_no'])?$_POST['acc_no']:array();
    $anms  =isset($_POST['acc_name'])?$_POST['acc_name']:array();

    $first_bk=''; $first_br=''; $first_no=''; $first_nm='';
    $ins=oci_parse($conn,"INSERT INTO AP_REQUEST_MEMBER_ACCOUNT(AP_CODE,BANK_CODE,BRANCH_CODE,ACCOUNT_NUMBER,ACCOUNT_NAME,ACTIVE_YN,CR_BY,CR_DATE) VALUES(:apc,:bk,:br,:ano,:anm,'Y',:uid,SYSDATE)");

    foreach($banks as $i=>$bk){
      $br=isset($branch[$i])?$branch[$i]:''; $ano=isset($anos[$i])?$anos[$i]:''; $anm=isset($anms[$i])?$anms[$i]:'';
      if(empty($bk) && empty($ano) && empty($anm)) continue;
      if($first_bk === ''){ $first_bk=$bk; $first_br=$br; $first_no=$ano; $first_nm=$anm; }
      
      oci_bind_by_name($ins,':apc',$apc,-1); oci_bind_by_name($ins,':bk',$bk,-1); oci_bind_by_name($ins,':br',$br,-1); oci_bind_by_name($ins,':ano',$ano,-1); oci_bind_by_name($ins,':anm',$anm,-1); oci_bind_by_name($ins,':uid',$uid,-1);
      oci_execute($ins,OCI_NO_AUTO_COMMIT);
    }

    $upd2=oci_parse($conn,"UPDATE AP_REQUEST_MEMBER SET ACCOUNT_NO_AP=:no1,ACCOUNT_NAME_AP=:nm1,BANK_CODE_AP=:bk1,BRANCH_CODE_AP=:br1, ACCOUNT_NO_AP1=:no1,ACCOUNT_NAME_AP1=:nm1,BANK_CODE_AP1=:bk1,BRANCH_CODE_AP1=:br1 WHERE AP_CODE=:apc");
    oci_bind_by_name($upd2,':no1',$first_no,-1); oci_bind_by_name($upd2,':nm1',$first_nm,-1); oci_bind_by_name($upd2,':bk1',$first_bk,-1); oci_bind_by_name($upd2,':br1',$first_br,-1); oci_bind_by_name($upd2,':apc',$apc,-1);
    oci_execute($upd2,OCI_NO_AUTO_COMMIT);

    if($pay_type!==''){ @oci_execute(oci_parse($conn,"UPDATE AP_REQUEST_MEMBER SET PAY_TYPE='".$pay_type."' WHERE AP_CODE='".$apc."'"), OCI_NO_AUTO_COMMIT); }
    oci_commit($conn); echo json_encode(array('success'=>true,'ap_code'=>$apc)); break;

  case 'toggle_approve':
    $apc=trim(isset($_POST['ap_code'])?$_POST['ap_code']:''); 
    $val=trim(isset($_POST['active_yn'])?$_POST['active_yn']:''); 
    $cr_div_code=trim(isset($_POST['cr_div_code'])?$_POST['cr_div_code']:'');
    
    if(!can_approve($cr_div_code)){ echo json_encode(array('success'=>false,'message'=>'คุณไม่มีสิทธิ์อนุมัติข้อมูลของหน่วยงานนี้')); break; }
    
    oci_execute(oci_parse($conn,"UPDATE AP_REQUEST_MEMBER SET ACTIVE_YN='".$val."' WHERE AP_CODE='".$apc."'"));
    echo json_encode(array('success'=>true)); break;
}
oci_close($conn);
EOT
);

// ============================================================
// api_vendor_list.php
// ============================================================
wf('api_vendor_list.php', <<<'EOT'
<?php
require_once 'config.php';
header('Content-Type: application/json; charset=UTF-8');
$conn=db_connect();
$action=isset($_GET['action'])?$_GET['action']:'list';

if($action==='detail'){
    $apc=trim(isset($_GET['ap_code'])?$_GET['ap_code']:'');
    $sql="SELECT m.*, p.PRENAME, b.BANK_NAME AS BANK_NAME_AP,
                 TO_CHAR(m.CR_DATE,'DD/MM/YYYY HH24:MI') AS CR_DATE_FMT,
                 TO_CHAR(m.BIZREGIS_DATE,'DD/MM/YYYY') AS BIZREGIS_DATE_FMT,
                 u.USER_NAME AS CR_USER_NAME, u.DIV_CODE AS CR_DIV_CODE
          FROM AP_REQUEST_MEMBER m 
          LEFT JOIN DB_PRENAME p ON p.PREN_CODE=m.PRENAME_CODE
          LEFT JOIN DB_BANK b ON b.BANK_CODE=m.BANK_CODE_AP
          LEFT JOIN SU_USER u ON u.USER_ID=m.CR_BY
          WHERE m.AP_CODE=:c";
    $stm=oci_parse($conn,$sql); oci_bind_by_name($stm,':c',$apc,-1); oci_execute($stm);
    $row = oci_fetch_assoc($stm);
    
    if($row){
        $row['CR_DIV_NAME'] = '';
        if(!empty($row['CR_DIV_CODE'])){
            $s2 = @oci_parse($conn, "SELECT DIV_NAME FROM SU_DIVISION WHERE DIV_CODE=:d");
            if($s2){
                @oci_bind_by_name($s2, ':d', $row['CR_DIV_CODE'], -1);
                if(@oci_execute($s2)){
                   $dRow = @oci_fetch_assoc($s2);
                   if($dRow) $row['CR_DIV_NAME'] = $dRow['DIV_NAME'];
                }
            }
        }
        echo json_encode($row);
    } else {
        echo json_encode(array('error'=>'ไม่พบข้อมูล'));
    }
    exit;
}

$draw   = isset($_POST['draw']) ? (int)$_POST['draw'] : 1;
$start  = isset($_POST['start']) ? (int)$_POST['start'] : 0;
$length = isset($_POST['length']) ? (int)$_POST['length'] : 25;
$status = trim(isset($_POST['status']) ? $_POST['status'] : '');
$df     = trim(isset($_POST['date_from']) ? $_POST['date_from'] : '');
$dt     = trim(isset($_POST['date_to']) ? $_POST['date_to'] : '');
$search = trim(isset($_POST['search']['value']) ? $_POST['search']['value'] : '');

$rw=role_where();
$where="WHERE 1=1".$rw['sql'];
$binds=$rw['binds'];

if($status!==''){ $where.=' AND m.ACTIVE_YN=:p_st'; $binds[':p_st']=$status; }
if($df!==''){ $where.=" AND m.CR_DATE >= TO_DATE(:p_df,'YYYY-MM-DD')"; $binds[':p_df']=$df; }
if($dt!==''){ $where.=" AND m.CR_DATE < TO_DATE(:p_dt,'YYYY-MM-DD')+1"; $binds[':p_dt']=$dt; }
if($search!==''){
    $where.=" AND (UPPER(m.FIRST_NAME) LIKE UPPER(:p_s1) OR UPPER(m.LAST_NAME) LIKE UPPER(:p_s2) OR UPPER(m.AP_CODE) LIKE UPPER(:p_s3) OR UPPER(m.TAX_ID) LIKE UPPER(:p_s4))";
    $binds[':p_s1'] = '%'.$search.'%';
    $binds[':p_s2'] = '%'.$search.'%';
    $binds[':p_s3'] = '%'.$search.'%';
    $binds[':p_s4'] = '%'.$search.'%';
}

$stmTotal = oci_parse($conn, "SELECT COUNT(*) FROM AP_REQUEST_MEMBER m LEFT JOIN SU_USER u ON m.CR_BY = u.USER_ID ".$where);
foreach($binds as $k=>$v) { oci_bind_by_name($stmTotal,$k,$binds[$k],-1); }
oci_execute($stmTotal); $rTotal = oci_fetch_row($stmTotal); $total = (int)$rTotal[0]; oci_free_statement($stmTotal);

$rend = $start + $length;
$pagedQuery = "SELECT * FROM (
                 SELECT a.*, ROWNUM rnum FROM (
                    SELECT m.AP_CODE, m.CR_BY, TO_CHAR(m.CR_DATE,'DD/MM/YYYY') AS CR_DATE, 
                           m.FIRST_NAME, m.LAST_NAME, m.JURISTIC_YN, m.TAX_ID, m.ACTIVE_YN, 
                           m.AP_GROUP, m.TELEPHONE, m.ACCOUNT_NO_AP, p.PRENAME, b.BANK_NAME,
                           u.DIV_CODE AS CR_DIV_CODE
                    FROM AP_REQUEST_MEMBER m 
                    LEFT JOIN DB_PRENAME p ON p.PREN_CODE=m.PRENAME_CODE 
                    LEFT JOIN DB_BANK b ON b.BANK_CODE=m.BANK_CODE_AP 
                    LEFT JOIN SU_USER u ON m.CR_BY = u.USER_ID
                    {$where} ORDER BY m.CR_DATE DESC
                 ) a WHERE ROWNUM <= " . (int)$rend . "
               ) WHERE rnum > " . (int)$start;

$stmData = oci_parse($conn, $pagedQuery);
foreach($binds as $k=>$v) { oci_bind_by_name($stmData,$k,$binds[$k],-1); }
oci_execute($stmData);

$data = array();
while($r = oci_fetch_assoc($stmData)){
    $row = array();
    $row['AP_CODE'] = isset($r['AP_CODE']) ? $r['AP_CODE'] : '';
    $row['CR_DATE'] = isset($r['CR_DATE']) ? $r['CR_DATE'] : '';
    $row['PRENAME'] = isset($r['PRENAME']) ? $r['PRENAME'] : '';
    $row['FIRST_NAME'] = isset($r['FIRST_NAME']) ? $r['FIRST_NAME'] : '';
    $row['LAST_NAME'] = isset($r['LAST_NAME']) ? $r['LAST_NAME'] : '';
    $row['TELEPHONE'] = isset($r['TELEPHONE']) ? $r['TELEPHONE'] : '';
    $row['JURISTIC_YN'] = isset($r['JURISTIC_YN']) ? $r['JURISTIC_YN'] : '';
    $row['TAX_ID'] = isset($r['TAX_ID']) ? $r['TAX_ID'] : '';
    $row['ACTIVE_YN'] = isset($r['ACTIVE_YN']) ? $r['ACTIVE_YN'] : '';
    $row['AP_GROUP'] = isset($r['AP_GROUP']) ? $r['AP_GROUP'] : '';
    $row['CR_BY'] = isset($r['CR_BY']) ? $r['CR_BY'] : '';
    $row['CR_DIV_CODE'] = isset($r['CR_DIV_CODE']) ? $r['CR_DIV_CODE'] : '';
    
    $acc_no = isset($r['ACCOUNT_NO_AP']) ? $r['ACCOUNT_NO_AP'] : '';
    $bname = isset($r['BANK_NAME']) ? $r['BANK_NAME'] : '';
    $row['ACCOUNT_INFO'] = $acc_no ? $acc_no.' ('.$bname.')' : '';
    
    $data[] = $row;
}

echo json_encode(array('draw'=>$draw,'recordsTotal'=>$total,'recordsFiltered'=>$total,'data'=>$data));
EOT
);

// ============================================================
// report.php
// ============================================================
wf('report.php', <<<'EOT'
<?php
$page_title='รายงาน';
require_once 'includes/header.php';
?>
<div class="card-modern shadow-sm border-0">
  <div class="card-body text-center py-5">
    <h4 class="text-primary fw-bold">หน้าต่างรายงานกำลังอยู่ในระหว่างการพัฒนา</h4>
    <p class="text-muted">ระบบเตรียมโครงสร้างไว้สำหรับการดึงข้อมูลรายงาน (PDF/Excel) ในอนาคต</p>
  </div>
</div>
<?php require_once 'includes/footer.php'; ?>
EOT
);

// ============================================================
// สร้างโฟลเดอร์ที่จำเป็น
// ============================================================
$dirs=array('uploads','views','assets/css','assets/js','assets/vendor/bootstrap/css','assets/vendor/bootstrap/js','assets/vendor/jquery','assets/vendor/select2','assets/vendor/sweetalert2','assets/vendor/datatables','includes');
foreach($dirs as $d) ensure_dir(BASE.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$d));

echo '<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8"><title>UBUFMIS Generator v20 Report</title>
<style>*{font-family:Tahoma,sans-serif;box-sizing:border-box;margin:0;padding:0} body{background:#0a192f;color:#e2e8f0;padding:28px} h2{color:#60a5fa;font-size:1.6rem;margin-bottom:6px} p.sub{color:#94a3b8;font-size:1rem;margin-bottom:20px} table{border-collapse:collapse;width:100%;max-width:1020px;margin-bottom:24px; background:#1e293b; border-radius:8px; overflow:hidden;} th{background:#1e3a5f;color:#93c5fd;padding:12px 14px;text-align:left;font-size:0.9rem;} td{padding:10px 14px;border-bottom:1px solid #334155;font-size:0.85rem;vertical-align:middle;} .ok{color:#4ade80;font-weight:bold}.warn{color:#fbbf24}.fail{color:#f87171;font-weight:bold} code{background:#0f172a;padding:3px 8px;border-radius:4px;color:#7dd3fc;font-size:0.85rem;} .summary{background:#1e293b;border-radius:12px;padding:20px 24px;max-width:1020px;line-height:2;}</style></head><body>';
echo '<h2>UBUFMIS Generator v20 (Rollback to Standard DataTables)</h2>';
echo '<p class="sub">การติดตั้งเสร็จสมบูรณ์เรียบร้อย ย้อนกลับตารางเป็นแบบปกติ (ScrollX)</p>';
echo '<table><tr><th>ลำดับ</th><th>พาร์ทไฟล์ (File Path)</th><th>สถานะความสมบูรณ์ (Status)</th></tr>';
$n=1; foreach($results as $rel=>$ok){ echo '<tr><td>'.$n.'</td><td><code>'.$rel.'</code></td><td>'.($ok?'<span class="ok">&#10004; สมบูรณ์ (Created)</span>':'<span class="fail">&#10008; ล้มเหลว (Failed)</span>').'</td></tr>'; $n++; }
echo '</table>';
echo '<div class="summary">
<strong style="color:#4ade80; font-size:1.1rem;">&#128187; สรุปการตั้งค่า V20 (Rollback):</strong><br>
1. <b>DataTables กลับเป็นเวอร์ชันปกติ:</b> เลื่อนซ้ายขวาได้ (scrollX) แสดงฟิลด์มาตรฐาน 10 คอลัมน์ ไม่มีปุ่มซ่อนคอลัมน์ (ColVis)<br>
2. <b>ลบฟิลด์ที่ไม่จำเป็นแล้ว:</b> ตัด <i>ชื่อภาษาอังกฤษ, จังหวัด, รหัสไปรษณีย์, ประเทศ</i> ออกจากฟอร์มบันทึก, Modal และ API ทั้งหมด<br>
3. <b>กราฟสายฟ้า (Lighting Chart):</b> ยังคงระบบกราฟ SVG วิ่งสลับเส้นไว้ในหน้า Dashboard ตามเดิม<br>
4. <b>โลโก้:</b> ไอคอนในหน้าล็อกอินและ Sidebar ถูกปรับเป็นแบบ 2D (ตึก) ปกติ<br>
</div></body></html>';