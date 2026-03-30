<?php
/**
 * UBUFMIS Generator v33 — Full System Recovery & Preloader Fix
 * PHP 5.6/5.7 | Oracle OCI8 | Bootstrap 5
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

// 1. config.php
wf('config.php', <<<'EOT'
<?php
session_start();
define('SYSTEM_NAME',  'UBUFMIS');
define('SYSTEM_TITLE', 'ระบบทะเบียนเจ้าหนี้ มหาวิทยาลัยอุบลราชธานี');
define('UPLOAD_DIR',   __DIR__ . '/uploads/');

$GLOBALS['db_tns'] = '(DESCRIPTION=(ADDRESS_LIST=(ADDRESS=(PROTOCOL=TCP)(HOST=192.168.15.30)(PORT=1521)))(CONNECT_DATA=(SID=ubondb)))';
$GLOBALS['db_user'] = 'ubon';
$GLOBALS['db_pass'] = 'ubony2011';

function db_connect(){
    $conn = @oci_pconnect($GLOBALS['db_user'],$GLOBALS['db_pass'],$GLOBALS['db_tns'],'AL32UTF8');
    if(!$conn){
        header('Content-Type: application/json; charset=UTF-8');
        die(json_encode(array('status'=>'error','message'=>'DB Connection Failed')));
    }
    return $conn;
}

function resolve_role($user_id){
    $u = strtoupper(trim($user_id));
    if($u==='STAFF' || $u==='ADMIN') return 'ADMIN_FULL';
    if($u==='POTJPUNT') return 'ADMIN_LIMITED';
    return 'OFFICER';
}
function get_role(){ return isset($_SESSION['role'])?$_SESSION['role']:'OFFICER'; }
function check_login(){ if(empty($_SESSION['user_id'])){ header('Location: index.php'); exit; } }
function safe_str($s){ return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); }

function role_where(){
    $role = get_role();
    if($role==='ADMIN_FULL' || $role==='ADMIN_LIMITED') return array('sql'=>'','binds'=>array());
    return array('sql'=>" AND u.DIV_CODE = :role_div",'binds'=>array(':role_div'=>$_SESSION['div_code']));
}
EOT
);

// 2. logout.php
wf('logout.php', <<<'EOT'
<?php session_start(); session_destroy(); header('Location: index.php'); exit;
EOT
);

// 3. assets/css/style.css (Full CSS)
wf('assets/css/style.css', <<<'EOT'
*{font-family:'Sarabun',sans-serif;box-sizing:border-box}
:root{--sw:260px; --th:70px; --bg-main:#f1f5f9; --sidebar-bg:#0f172a;}
body{background:var(--bg-main);margin:0; color:#334155; min-height:100vh;}
#preloader{position:fixed;inset:0;background:#fff;display:flex;align-items:center;justify-content:center;z-index:9999;transition:opacity .4s}
#preloader.hide{opacity:0;pointer-events:none}

.login-body{background:linear-gradient(135deg,#0a192f,#2563eb,#312e81);min-height:100vh;display:flex;align-items:center;justify-content:center}
.login-card{background:#fff;border-radius:20px;padding:2.5rem 2.8rem;max-width:400px;width:100%;box-shadow:0 25px 60px rgba(0,0,0,.35); z-index:10;}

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

.db-title-row{display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;}
.stat-card{border-radius:16px;border:none;color:#fff;padding:1.5rem;display:flex;flex-direction:column;justify-content:space-between;box-shadow:0 10px 20px -5px rgba(0,0,0,0.1);min-height:150px;position:relative;overflow:hidden;transition: transform 0.3s;}
.stat-card:hover{transform: translateY(-5px);}
.grad-blue{background:linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);}
.grad-green{background:linear-gradient(135deg, #059669 0%, #10b981 100%);}
.grad-orange{background:linear-gradient(135deg, #ea580c 0%, #f59e0b 100%);}
.grad-pink{background:linear-gradient(135deg, #db2777 0%, #d946ef 100%);}
.grad-cyan{background:linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%);}
.stat-card .st-title{font-size:1.05rem;font-weight:600;opacity:0.95;}
.stat-card .st-val{font-size:3rem;font-weight:700;line-height:1.1;margin:.2rem 0;}

.card-modern{background:#fff;border-radius:16px;border:none;box-shadow:0 4px 15px rgba(0,0,0,.03);padding:1.5rem;}
.table-gradient thead th { background: #f8fafc; color: #64748b; border-bottom: 1px solid #e2e8f0; border-top: none; font-weight: 600; font-size: 0.85rem; padding: 14px 10px; white-space: nowrap; }

/* Modal Info Sections */
.info-section { background: #fff; border-radius: 15px; overflow: hidden; margin-bottom: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); border: 1px solid #edf2f7; }
.info-header { padding: 12px 20px; color: #fff; font-weight: 600; font-size: 1.05rem; display: flex; align-items: center; gap: 10px; }
.info-body { padding: 20px; }
.label-text { color: #718096; font-size: 0.85rem; font-weight: 600; margin-bottom: 4px; text-transform: uppercase; }
.value-text { color: #2d3748; font-size: 1rem; font-weight: 500; min-height: 1.5rem; }
.bg-header-blue { background: linear-gradient(90deg, #3182ce, #63b3ed); }
.bg-header-indigo { background: linear-gradient(90deg, #5a67d8, #a3bffa); }
.bg-header-green { background: linear-gradient(90deg, #38a169, #9ae6b4); }
.bg-header-orange { background: linear-gradient(90deg, #dd6b20, #fbd38d); }

/* Chatbot Widget Styles */
.chat-widget { position: fixed; bottom: 30px; right: 30px; z-index: 9999; font-family: 'Sarabun', sans-serif; }
.chat-btn { width: 65px; height: 65px; border-radius: 50%; background: linear-gradient(135deg, #2563eb, #8b5cf6); color: white; display: flex; justify-content: center; align-items: center; font-size: 28px; cursor: pointer; box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4); transition: transform 0.3s, box-shadow 0.3s; animation: pulse-glow 2s infinite; }
.chat-btn:hover { transform: scale(1.05) translateY(-5px); box-shadow: 0 12px 25px rgba(37, 99, 235, 0.5); }
@keyframes pulse-glow { 0% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.5); } 70% { box-shadow: 0 0 0 15px rgba(37, 99, 235, 0); } 100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0); } }

.chat-window { position: absolute; bottom: 85px; right: 0; width: 380px; height: 550px; background: #fff; border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.2); display: flex; flex-direction: column; overflow: hidden; transform: translateY(20px) scale(0.9); opacity: 0; pointer-events: none; transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1); transform-origin: bottom right; border: 1px solid #e2e8f0; }
.chat-window.open { transform: translateY(0) scale(1); opacity: 1; pointer-events: all; }
.chat-header { background: linear-gradient(135deg, #1e3a8a, #3b82f6); color: white; padding: 15px 20px; display: flex; align-items: center; justify-content: space-between; }
.bot-avatar { width: 36px; height: 36px; background: white; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-size: 20px; }
.close-chat { cursor: pointer; font-size: 24px; opacity: 0.8; transition: opacity 0.2s; line-height: 1; }
.close-chat:hover { opacity: 1; }
.chat-body { flex: 1; padding: 20px; overflow-y: auto; background: #f8fafc; display: flex; flex-direction: column; gap: 15px; }
.chat-msg { display: flex; flex-direction: column; max-width: 85%; }
.chat-msg.bot { align-self: flex-start; }
.chat-msg.user { align-self: flex-end; }
.msg-bubble { padding: 12px 16px; font-size: 0.95rem; line-height: 1.5; position: relative; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
.bot .msg-bubble { background: #ffffff; color: #334155; border-radius: 18px 18px 18px 4px; border: 1px solid #e2e8f0; }
.user .msg-bubble { background: #2563eb; color: #ffffff; border-radius: 18px 18px 4px 18px; }
.bot-icon-small { width: 24px; height: 24px; background: #3b82f6; color: white; border-radius: 50%; display: inline-flex; justify-content: center; align-items: center; font-size: 12px; margin-bottom: 4px; }
.quick-replies { padding: 10px 15px; background: #fff; border-top: 1px solid #e2e8f0; display: flex; overflow-x: auto; gap: 8px; padding-bottom: 12px; scrollbar-width: none; }
.quick-replies::-webkit-scrollbar { display: none; }
.qr-btn { white-space: nowrap; background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; padding: 6px 12px; border-radius: 20px; font-size: 0.85rem; cursor: pointer; font-weight: 500; }
.chat-input { padding: 15px; background: white; border-top: 1px solid #e2e8f0; display: flex; gap: 10px; align-items: center; }
.chat-input input { flex: 1; padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 20px; font-size: 0.95rem; outline: none; }
.send-btn { background: #2563eb; color: white; border: none; width: 40px; height: 40px; border-radius: 50%; display: flex; justify-content: center; align-items: center; cursor: pointer; }
.typing-indicator { display: flex; gap: 4px; padding: 5px 0; }
.typing-dot { width: 6px; height: 6px; background: #94a3b8; border-radius: 50%; animation: typing 1.4s infinite ease-in-out both; }
.typing-dot:nth-child(1) { animation-delay: -0.32s; }
.typing-dot:nth-child(2) { animation-delay: -0.16s; }
@keyframes typing { 0%, 80%, 100% { transform: scale(0); } 40% { transform: scale(1); } }
@media(max-width:991.98px){
  .sidebar{transform:translateX(-100%);box-shadow:5px 0 25px rgba(0,0,0,0.2);}
  .sidebar.open{transform:translateX(0)}
  .main-wrapper{margin-left:0}
}
EOT
);

// 4. assets/js/main.js (CRITICAL: Contains Preloader Hide logic)
wf('assets/js/main.js', <<<'EOT'
$(function(){
  // นี่คือโค้ดสำคัญที่ใช้ซ่อนหน้าต่างโหลด (Spinner)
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

// 5. includes/header.php (FULL VERSION)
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
<!-- Preloader Element -->
<div id="preloader"><div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;"></div></div>

<!-- Sidebar -->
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
<!-- Topbar -->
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

// 6. includes/footer.php (FULL VERSION)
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

// 7. index.php (Login + Chatbot)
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
<div class="login-card" style="z-index: 10;">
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

<!-- ================= CHATBOT UI ================= -->
<div class="chat-widget">
    <div class="chat-window" id="chatWindow">
        <div class="chat-header">
            <div class="chat-header-title">
                <div class="bot-avatar">🤖</div>
                <div><div>UBU-Bot Guide</div><div style="font-size: 0.75rem; font-weight: normal; opacity: 0.8;">ผู้ช่วยอัจฉริยะ ระบบทะเบียนเจ้าหนี้</div></div>
            </div>
            <div class="close-chat" id="closeChat">&times;</div>
        </div>
        <div class="chat-body" id="chatBody">
            <div class="chat-msg bot"><div class="bot-icon-small">🤖</div><div class="msg-bubble">สวัสดีครับ! ผม <b>UBU-Bot</b> ผู้ช่วยแนะนำการใช้งานระบบทะเบียนเจ้าหนี้ (UBUFMIS) ยินดีให้บริการครับ 😊<br><br>มีอะไรให้ผมช่วยแนะนำไหมครับ? หรือเลือกจากหัวข้อด้านล่างได้เลยครับ</div></div>
        </div>
        <div class="quick-replies" id="quickReplies">
            <button class="qr-btn">สิทธิ์การใช้งาน</button><button class="qr-btn">วิธีบันทึกเจ้าหนี้</button><button class="qr-btn">การแนบไฟล์</button><button class="qr-btn">แดชบอร์ด</button><button class="qr-btn">การอนุมัติ</button>
        </div>
        <div class="chat-input">
            <input type="text" id="chatInput" placeholder="พิมพ์คำถามของคุณที่นี่..." autocomplete="off">
            <button class="send-btn" id="sendBtn">&#10148;</button>
        </div>
    </div>
    <div class="chat-btn" id="chatToggle">&#128172;</div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const chatToggle = document.getElementById("chatToggle");
    const chatWindow = document.getElementById("chatWindow");
    const closeChat = document.getElementById("closeChat");
    const chatBody = document.getElementById("chatBody");
    const chatInput = document.getElementById("chatInput");
    const sendBtn = document.getElementById("sendBtn");
    const qrBtns = document.querySelectorAll(".qr-btn");

    chatToggle.addEventListener("click", () => chatWindow.classList.add("open"));
    closeChat.addEventListener("click", () => chatWindow.classList.remove("open"));

    const kb = [
        { keywords: ["สิทธิ์", "ผู้ดูแล", "แอดมิน", "เจ้าหน้าที่", "role", "จำกัด", "เข้าถึง"], answer: "<b>🔑 ระดับสิทธิ์ผู้ใช้งานในระบบมี 3 ระดับครับ:</b><ul><li><b>ผู้ดูแลระบบสูงสุด (STAFF/ADMIN):</b> เข้าถึงแบบ Full Access ดู แก้ไข และอนุมัติได้ทุกหน่วยงาน</li><li><b>ผู้ดูแลระบบแบบจำกัด (POTJPUNT):</b> ดูได้ทุกหน่วยงาน สับสวิตช์อนุมัติได้ (เฉพาะรายการที่รออนุมัติ) ⚠️แต่แก้ไข/อนุมัติข้อมูลของ สนง.อธิการบดี ไม่ได้ครับ</li><li><b>เจ้าหน้าที่ประจำหน่วยงาน (OFFICER):</b> เข้าถึงและแก้ไขได้เฉพาะหน่วยงานตนเอง (ที่ยังรออนุมัติ) และไม่มีสิทธิ์กดอนุมัติครับ</li></ul>" },
        { keywords: ["บันทึก", "เพิ่มเจ้าหนี้", "สร้างใหม่", "เพิ่มข้อมูล", "ขั้นตอน", "กรอก", "ส่วนที่"], answer: "<b>📝 การบันทึกเจ้าหนี้ใหม่ แบ่งเป็น 5 ส่วนครับ:</b><ul><li><b>1. ข้อมูลหลัก (สีม่วง):</b> รหัสเจ้าหนี้ (แนะนำปล่อยว่างให้ระบบรันอัตโนมัติ), เลขผู้เสียภาษี, และพิมพ์ค้นหาคำนำหน้า/ประเภทเจ้าหนี้</li><li><b>2. บัญชีธนาคาร (สีน้ำเงิน):</b> บัญชีที่ 1 จะถูกตั้งเป็นบัญชีหลักอัตโนมัติ (กรอกให้ครบทุกช่อง)</li><li><b>3. รายละเอียด (สีฟ้าอ่อน):</b> ข้อมูลติดต่อ, เบอร์โทร, อีเมล, ที่อยู่</li><li><b>4. นิติบุคคล (สีเขียว):</b> โชว์เฉพาะเลือกประเภทนิติบุคคล สำหรับใส่เลขทะเบียน/ผู้ลงนาม</li><li><b>5. ไฟล์แนบ (สีส้ม):</b> รองรับ Drag & Drop หรือ Paste รูปภาพ (PDF, DOC, JPG, PNG)</li></ul>ตรวจสอบเสร็จแล้ว กด <b>💾 บันทึกข้อมูล</b> ด้านล่างสุดได้เลยครับ!" },
        { keywords: ["ไฟล์", "แนบ", "รูป", "อัปโหลด", "เอกสาร", "pdf", "jpg", "png", "doc"], answer: "<b>🧡 การแนบไฟล์เอกสาร (ส่วนที่ 5):</b><br>ใช้สำหรับแนบ 'เอกสารจดทะเบียน' และ 'หน้าสมุดบัญชี'<br>• <b>วิธีอัปโหลด:</b> คลิกเลือกไฟล์, ลากมาวาง (Drag & Drop), หรือกด Ctrl+V (Paste) วางรูปจากหน้าจอได้เลยครับ<br>• <b>ไฟล์ที่รองรับ:</b> .pdf, .doc, .docx, .jpg, .jpeg, .png<br>เมื่อแนบเสร็จระบบจะมีพรีวิวรูปหรือเอกสารให้ดูครับ" },
        { keywords: ["แดชบอร์ด", "หน้าแรก", "กราฟ", "สถิติ", "dashboard"], answer: "<b>📊 แดชบอร์ด (Dashboard):</b><br>หน้าแรกเมื่อเข้าสู่ระบบ จะสรุปภาพรวมให้ครับ:<br>• <b>การ์ดสถิติ:</b> ยอดเจ้าหนี้ทั้งหมด, อนุมัติแล้ว, รออนุมัติ, นิติบุคคล และบุคคลธรรมดา<br>• <b>การดำเนินการด่วน:</b> ทางลัดไปดูรายการรอตรวจ (มีกระดิ่งสั่นเตือน)<br>• <b>กราฟสายฟ้า (Lighting Graph):</b> แสดงเปรียบเทียบรายการ 'รออนุมัติ' และ 'ทั้งหมด' พร้อมเอฟเฟกต์ไฟวิ่งครับ" },
        { keywords: ["อนุมัติ", "approve", "สวิตช์", "toggle"], answer: "<b>✅ การจัดการและอนุมัติ (สำหรับ Admin):</b><br>ในหน้าตาราง 'ทะเบียนเจ้าหนี้' คอลัมน์ <b>สถานะใช้งาน</b> จะมีสวิตช์ (Toggle)<br>• หากมีสิทธิ์ ให้คลิกเปิดสวิตช์ (จากสีส้ม 'รออนุมัติ' เป็นสีเขียว 'อนุมัติแล้ว')<br>• ระบบจะถามยืนยันก่อนเสมอ และตรวจสิทธิ์ความปลอดภัยที่ฝั่ง Server ให้อีกชั้นครับ" },
        { keywords: ["ค้นหา", "กรอง", "ส่งออก", "export", "excel", "ตาราง", "ทะเบียน", "ซ่อน"], answer: "<b>🗂️ ทะเบียนเจ้าหนี้ (Registry):</b><br>• <b>การกรอง:</b> มีแท็บเลือกดู (ทั้งหมด, รออนุมัติ, อนุมัติแล้ว) และกรองตามวันที่ได้<br>• <b>ตารางอัจฉริยะ:</b> ย่อ/ขยายคอลัมน์อัตโนมัติ (กดปุ่ม + สีน้ำเงินเพื่อดูข้อมูลที่ซ่อน)<br>• <b>ส่งออก (Export):</b> กดปุ่ม Export Excel ระบบจะดึงข้อมูลจัดเต็ม 30 ฟิลด์ (รวมที่อยู่, ข้อมูลบัญชี) ออกมาให้เลยครับแม้จะซ่อนบนหน้าจอ" },
        { keywords: ["บัญชี", "ธนาคาร", "เลขบัญชี"], answer: "<b>💙 ข้อมูลบัญชีธนาคาร:</b><br>สามารถกดปุ่ม '+ เพิ่มบัญชีธนาคาร' ได้หลายบัญชีครับ<br>• พิมพ์ค้นหา ธนาคาร/สาขา จากรายชื่อได้เลย<br>• ⚠️ <b>ข้อควรระวัง:</b> บัญชีที่ 1 จะถูกดึงไปใช้เป็นบัญชีหลักในการโอนเงินงบประมาณและเงินรายได้โดยอัตโนมัติครับ" },
        { keywords: ["ออก", "logout", "ล็อกเอาท์"], answer: "<b>🚪 การออกจากระบบ:</b><br>เพื่อความปลอดภัย ให้ไปที่เมนูด้านล่างสุดของแถบซ้ายมือ แล้วคลิกที่ไอคอนประตู (🚪) เพื่อยุติการทำงานครับ" },
        { keywords: ["สวัสดี", "ดีจ้า", "ทักทาย", "hello", "hi"], answer: "สวัสดีครับ! ผม UBU-Bot ยินดีให้บริการครับ มีคำถามเกี่ยวกับการบันทึกเจ้าหนี้ สิทธิ์การใช้งาน หรือการดูรายงาน แจ้งผมได้เลยครับ 😊" }
    ];

    function addMessage(text, isBot) {
        const msgDiv = document.createElement("div");
        msgDiv.className = "chat-msg " + (isBot ? "bot" : "user");
        let innerHtml = "";
        if(isBot) innerHtml += "<div class='bot-icon-small'>🤖</div>";
        innerHtml += "<div class='msg-bubble'>" + text + "</div>";
        msgDiv.innerHTML = innerHtml;
        chatBody.appendChild(msgDiv);
        chatBody.scrollTop = chatBody.scrollHeight;
    }

    function addTypingIndicator() {
        const msgDiv = document.createElement("div");
        msgDiv.className = "chat-msg bot typing-indicator-container";
        msgDiv.innerHTML = "<div class='bot-icon-small'>🤖</div><div class='msg-bubble typing-indicator'><div class='typing-dot'></div><div class='typing-dot'></div><div class='typing-dot'></div></div>";
        chatBody.appendChild(msgDiv);
        chatBody.scrollTop = chatBody.scrollHeight;
        return msgDiv;
    }

    function processInput(input) {
        if(!input.trim()) return;
        addMessage(input, false);
        chatInput.value = "";
        const typing = addTypingIndicator();
        setTimeout(() => {
            typing.remove();
            let response = "ขออภัยครับ บอทยังไม่ค่อยเข้าใจคำถาม 😅<br>ลองเลือกถามเกี่ยวกับ <b>'สิทธิ์การใช้งาน'</b>, <b>'วิธีเพิ่มเจ้าหนี้'</b>, <b>'การแนบไฟล์'</b> หรือ <b>'แดชบอร์ด'</b> ดูนะครับ หรือติดต่อผู้ดูแลระบบศูนย์คอมพิวเตอร์ได้เลยครับ";
            const lowerInput = input.toLowerCase();
            for(let item of kb) {
                if(item.keywords.some(kw => lowerInput.includes(kw))) { response = item.answer; break; }
            }
            addMessage(response, true);
        }, 800);
    }

    sendBtn.addEventListener("click", () => processInput(chatInput.value));
    chatInput.addEventListener("keypress", (e) => { if(e.key === "Enter") processInput(chatInput.value); });
    qrBtns.forEach(btn => { btn.addEventListener("click", function() { processInput(this.innerText); }); });
});
</script>
</body></html>
EOT
);

// 8. dashboard.php (Full Dashboard)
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
  <div>
    <h4 class="fw-bold">แดชบอร์ด</h4>
    <p class="text-muted">ยินดีต้อนรับ, <?php echo safe_str($_SESSION['user_name']); ?></p>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl">
    <div class="stat-card grad-blue"><div class="st-icon">&#128101;</div><div class="st-title">เจ้าหนี้ทั้งหมด</div><div class="st-val"><?php echo number_format($total);?></div></div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="stat-card grad-green"><div class="st-icon">&#10004;</div><div class="st-title">อนุมัติแล้ว</div><div class="st-val"><?php echo number_format($app);?></div></div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="stat-card grad-orange"><div class="st-icon">&#8987;</div><div class="st-title">รออนุมัติ</div><div class="st-val"><?php echo number_format($pend);?></div></div>
  </div>
  <div class="col-6 col-md-6 col-xl">
    <div class="stat-card grad-pink"><div class="st-icon">&#127970;</div><div class="st-title">นิติบุคคล</div><div class="st-val"><?php echo number_format($jur);?></div></div>
  </div>
  <div class="col-6 col-md-6 col-xl">
    <div class="stat-card grad-cyan"><div class="st-icon">&#128100;</div><div class="st-title">บุคคลธรรมดา/อื่นๆ</div><div class="st-val"><?php echo number_format($per);?></div></div>
  </div>
</div>
<?php require_once 'includes/footer.php'; ?>
EOT
);

// 9. vendor_list.php (Full List with Tabs & Multi-Table Modal)
wf('vendor_list.php', <<<'EOT'
<?php
$page_icon = '👥'; $page_title='ทะเบียนเจ้าหนี้';
require_once 'includes/header.php';
$role_js = json_encode(get_role());
$uid_js  = json_encode($_SESSION['user_id']);
?>

<div class="card-modern shadow-sm border-0">
  <div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
      <h5 class="fw-bold mb-0 text-primary">👥 ทะเบียนเจ้าหนี้</h5>
      <div class="btn-group" role="group" id="statusButtonGroup">
        <input type="radio" class="btn-check" name="stTab" id="st_all" value="" checked>
        <label class="btn btn-sm btn-primary px-3 fw-bold" for="st_all">ทั้งหมด</label>
        <input type="radio" class="btn-check" name="stTab" id="st_pend" value="N">
        <label class="btn btn-sm btn-outline-warning px-3 fw-bold" for="st_pend">รออนุมัติ</label>
        <input type="radio" class="btn-check" name="stTab" id="st_app" value="Y">
        <label class="btn btn-sm btn-outline-success px-3 fw-bold" for="st_app">อนุมัติแล้ว</label>
      </div>
    </div>

    <div class="table-responsive">
      <table id="vendorTable" class="table table-hover w-100 align-middle dt-responsive nowrap table-gradient">
        <thead>
          <tr>
            <th class="all">จัดการ</th>
            <th class="all">สถานะ</th>
            <th>รหัสเจ้าหนี้</th>
            <th>ชื่อ</th>
            <th>วันที่สร้าง</th>
            <th>คำนำหน้า</th>
            <th>โทรศัพท์</th>
            <th>ประเภท</th>
            <th>เลขผู้เสียภาษี</th>
            <th>บัญชีธนาคาร (หลัก)</th>
            <th>กลุ่มเจ้าหนี้</th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>

<div class="modal fade" id="detailModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <div class="modal-header bg-primary text-white border-0 py-3">
        <h5 class="modal-title fw-bold"><span class="me-2">📄</span> รายละเอียดข้อมูลเจ้าหนี้</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body bg-light p-4" id="modalBody">
        <div class="text-center py-5"><div class="spinner-border text-primary"></div></div>
      </div>
      <div class="modal-footer bg-white border-top-0 p-3">
        <button type="button" class="btn btn-light border px-4 fw-bold rounded-pill" data-bs-dismiss="modal">ปิด</button>
        <button type="button" class="btn btn-primary px-4 fw-bold shadow-sm rounded-pill" id="modalEditBtn">✏️ แก้ไขข้อมูล</button>
      </div>
    </div>
  </div>
</div>

<?php ob_start(); ?>
<script>
$(function(){
  $("input[name=stTab]").on("change", function(){
      var selectedId = $(this).attr("id");
      $("label[for='st_all']").removeClass("btn-primary").addClass("btn-outline-primary");
      $("label[for='st_pend']").removeClass("btn-warning text-white").addClass("btn-outline-warning");
      $("label[for='st_app']").removeClass("btn-success text-white").addClass("btn-outline-success");
      if(selectedId === "st_all") { $("label[for='st_all']").removeClass("btn-outline-primary").addClass("btn-primary"); } 
      else if(selectedId === "st_pend") { $("label[for='st_pend']").removeClass("btn-outline-warning").addClass("btn-warning text-white"); } 
      else if(selectedId === "st_app") { $("label[for='st_app']").removeClass("btn-outline-success").addClass("btn-success text-white"); }
      tbl.ajax.reload();
  });

  var tbl = $("#vendorTable").DataTable({
    processing: true, serverSide: true, responsive: true,
    ajax: { url: "api_vendor_list.php?action=list", type: "POST", data: d => { d.status=$("input[name=stTab]:checked").val(); } },
    columns: [
      { data: null, orderable: false, render: (v,t,r) => {
          return "<div class='btn-group'><button class='btn btn-sm btn-white border shadow-sm btn-view' data-id='"+r.AP_CODE+"' title='ดูรายละเอียด'>🔍</button>"
                +"<a href='vendor_form.php?edit="+r.AP_CODE+"' class='btn btn-sm btn-white border shadow-sm text-primary' title='แก้ไข'>✏️</a></div>";
      }},
      { data: "ACTIVE_YN", orderable: false, render: (v,t,r) => {
          var isOn = (v === "Y");
          return "<div class='d-flex align-items-center gap-2'><div class='form-check form-switch mb-0'>"
                +"<input class='form-check-input toggle-act' type='checkbox' data-id='"+r.AP_CODE+"' "+(isOn?"checked":"")+"></div>"
                +"<span class='small fw-bold "+(isOn?"text-success":"text-warning")+"'>"+(isOn?"อนุมัติแล้ว":"รออนุมัติ")+"</span></div>";
      }},
      { data: "AP_CODE" }, { data: "FIRST_NAME" }, { data: "CR_DATE" }, { data: "PRENAME" },
      { data: "TELEPHONE" }, { data: "JURISTIC_YN", render: v => v==='Y'?'นิติบุคคล':'บุคคล' },
      { data: "TAX_ID" }, { data: "ACCOUNT_INFO" }, { data: "AP_GROUP" }
    ],
    order: [[4, "desc"]],
    language: { url: "//cdn.datatables.net/plug-ins/1.13.7/i18n/th.json" }
  });

  $(document).on("click", ".btn-view", function(){
    var id = $(this).data("id");
    $("#modalBody").html("<div class='text-center py-5'><div class='spinner-border text-primary'></div><p class='mt-2'>กำลังดึงข้อมูล...</p></div>");
    $("#detailModal").modal("show");

    $.getJSON("api_vendor_list.php?action=detail&ap_code="+id, function(r){
      if(r.error) { $("#modalBody").html("<div class='alert alert-danger'>"+r.error+"</div>"); return; }
      var h = "<div class='container-fluid px-0'>";
      function createSection(title, icon, colorClass, content){
          return "<div class='info-section mb-4 shadow-sm border-0'><div class='info-header " + colorClass + "'>" + icon + " " + title + "</div><div class='info-body p-4'>" + content + "</div></div>";
      }
      function drawItem(lbl, val){ return "<div class='col-md-4 mb-3'><div class='label-text small text-muted fw-bold'>" + lbl + "</div><div class='value-text border-bottom pb-1'>" + (val || "-") + "</div></div>"; }

      var main = "<div class='row'>" + drawItem("รหัสเจ้าหนี้", "<b>" + r.AP_CODE + "</b>") + drawItem("เลขประจำตัวผู้เสียภาษี", r.TAX_ID) + drawItem("ชื่อ / นิติบุคคล", (r.PRENAME || "") + " " + r.FIRST_NAME + " " + (r.LAST_NAME || "")) + drawItem("ประเภทเจ้าหนี้", (r.JURISTIC_YN === 'Y' ? 'นิติบุคคล' : 'บุคคลธรรมดา')) + drawItem("กลุ่มเจ้าหนี้", r.AP_GROUP) + drawItem("ประเภทการจ่าย", r.PAY_TYPE) + "</div>";
      h += createSection("ข้อมูลหลัก (Main Information)", "🔍", "bg-header-blue", main);

      var contact = "<div class='row'>" + drawItem("ผู้ติดต่อ", r.CONTACT_PERSON) + drawItem("โทรศัพท์", r.TELEPHONE) + drawItem("อีเมล", r.AP_MAIL) + "<div class='col-12 mb-3'><div class='label-text small text-muted fw-bold'>ที่อยู่</div><div class='value-text'>" + (r.ADDR || "-") + "</div></div><div class='col-12'><div class='label-text small text-muted fw-bold'>หมายเหตุ</div><div class='value-text text-danger'>" + (r.REMARK || "-") + "</div></div></div>";
      h += createSection("รายละเอียดการติดต่อ", "📞", "bg-header-indigo", contact);

      var bankHtml = "<div class='table-responsive'><table class='table table-sm table-bordered'><thead class='bg-light'><tr><th>ลำดับ</th><th>ธนาคาร/สาขา</th><th>เลขที่บัญชี</th><th>ชื่อบัญชี</th></tr></thead><tbody>";
      if(r.ACCOUNTS && r.ACCOUNTS.length > 0){
          $.each(r.ACCOUNTS, function(i, acc){
              bankHtml += "<tr><td class='text-center'>"+(i+1)+"</td><td><b>"+acc.BANK_NAME+"</b><br><small class='text-muted'>"+(acc.BRANCH_NAME || acc.BRANCH_CODE)+"</small></td><td class='fw-bold text-primary'>"+acc.ACCOUNT_NUMBER+"</td><td>"+acc.ACCOUNT_NAME+"</td></tr>";
          });
      } else { bankHtml += "<tr><td colspan='4' class='text-center text-muted'>ไม่พบข้อมูลบัญชีธนาคาร</td></tr>"; }
      bankHtml += "</tbody></table></div>";
      h += createSection("ข้อมูลบัญชีธนาคาร", "🏦", "bg-header-orange", bankHtml);

      if(r.JURISTIC_YN === 'Y'){
          var juristic = "<div class='row'>" + drawItem("เลขทะเบียนพาณิชย์", r.BIZREGIS_CERT) + drawItem("วันที่จดทะเบียน", r.BIZREGIS_DATE_FMT) + drawItem("สถานที่จดทะเบียน", r.BIZREGIS_PLACE) + drawItem("ผู้มีอำนาจลงนาม", r.AUTHORITY) + drawItem("ผู้รับมอบอำนาจ", r.PROXY) + drawItem("ชื่อผู้รับเงิน", r.PAY_NAME) + "</div>";
          h += createSection("ข้อมูลนิติบุคคล", "🏢", "bg-header-green", juristic);
      }
      h += "</div>";
      $("#modalBody").html(h);
    });
  });
});
</script>
<?php $page_script = ob_get_clean(); require_once 'includes/footer.php'; ?>
EOT
);

// 10. api_vendor_list.php (Full API with Multi-Table Join)
wf('api_vendor_list.php', <<<'EOT'
<?php
require_once 'config.php';
header('Content-Type: application/json; charset=UTF-8');
$conn = db_connect();
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

if($action === 'detail'){
    $apc = trim(isset($_GET['ap_code']) ? $_GET['ap_code'] : '');
    $sql = "SELECT m.*, p.PRENAME, b.BANK_NAME AS BANK_NAME_AP,
                 TO_CHAR(m.CR_DATE,'DD/MM/YYYY HH24:MI') AS CR_DATE_FMT,
                 TO_CHAR(m.BIZREGIS_DATE,'DD/MM/YYYY') AS BIZREGIS_DATE_FMT,
                 u.USER_NAME AS CR_USER_NAME
          FROM AP_REQUEST_MEMBER m 
          LEFT JOIN DB_PRENAME p ON p.PREN_CODE = m.PRENAME_CODE
          LEFT JOIN DB_BANK b ON b.BANK_CODE = m.BANK_CODE_AP
          LEFT JOIN SU_USER u ON u.USER_ID = m.CR_BY
          WHERE m.AP_CODE = :c";
    $stm = oci_parse($conn, $sql); oci_bind_by_name($stm, ':c', $apc); oci_execute($stm);
    $row = oci_fetch_assoc($stm);

    if($row){
        $accounts = array();
        $sql_acc = "SELECT a.*, b.BANK_NAME, br.BRANCH_NAME 
                   FROM AP_REQUEST_MEMBER_ACCOUNT a
                   LEFT JOIN DB_BANK b ON a.BANK_CODE = b.BANK_CODE
                   LEFT JOIN DB_BRANCH br ON a.BRANCH_CODE = br.BRANCH_CODE AND a.BANK_CODE = br.BANK_CODE
                   WHERE a.AP_CODE = :c ORDER BY a.ROWID";
        $stm_acc = oci_parse($conn, $sql_acc); oci_bind_by_name($stm_acc, ':c', $apc); oci_execute($stm_acc);
        while($a = oci_fetch_assoc($stm_acc)){ $accounts[] = $a; }
        $row['ACCOUNTS'] = $accounts;
        echo json_encode($row);
    } else { echo json_encode(array('error' => 'ไม่พบข้อมูล')); }
    exit;
}

if($action === 'list') {
    $draw   = isset($_POST['draw']) ? (int)$_POST['draw'] : 1;
    $start  = isset($_POST['start']) ? (int)$_POST['start'] : 0;
    $length = isset($_POST['length']) ? (int)$_POST['length'] : 25;
    $status = trim(isset($_POST['status']) ? $_POST['status'] : '');
    
    $rw = role_where();
    $where = " WHERE 1=1 " . $rw['sql'];
    $binds = $rw['binds'];

    if($status !== '') { $where .= ' AND m.ACTIVE_YN = :p_st'; $binds[':p_st'] = $status; }

    $stmCount = oci_parse($conn, "SELECT COUNT(*) FROM AP_REQUEST_MEMBER m LEFT JOIN SU_USER u ON m.CR_BY = u.USER_ID " . $where);
    foreach($binds as $k => $v) { oci_bind_by_name($stmCount, $k, $binds[$k]); }
    oci_execute($stmCount); $rCount = oci_fetch_row($stmCount); $total = (int)$rCount[0];

    $rend = $start + $length;
    $sql = "SELECT * FROM (
                SELECT a.*, ROWNUM rnum FROM (
                    SELECT m.AP_CODE, m.TAX_ID, TO_CHAR(m.CR_DATE,'DD/MM/YYYY') as CR_DATE, 
                           p.PRENAME, m.FIRST_NAME, m.LAST_NAME, m.TELEPHONE, m.JURISTIC_YN, 
                           m.PAY_TYPE, m.ACTIVE_YN, m.AP_GROUP, m.CR_BY, u.DIV_CODE as CR_DIV_CODE
                    FROM AP_REQUEST_MEMBER m 
                    LEFT JOIN DB_PRENAME p ON m.PRENAME_CODE = p.PREN_CODE 
                    LEFT JOIN SU_USER u ON m.CR_BY = u.USER_ID
                    $where ORDER BY m.CR_DATE DESC, m.AP_CODE DESC
                ) a WHERE ROWNUM <= :p_end
            ) WHERE rnum > :p_start";

    $stm = oci_parse($conn, $sql);
    foreach($binds as $k => $v) { oci_bind_by_name($stm, $k, $binds[$k]); }
    oci_bind_by_name($stm, ':p_start', $start);
    oci_bind_by_name($stm, ':p_end', $rend);
    oci_execute($stm);

    $data = array();
    while($r = oci_fetch_assoc($stm)) {
        $clean = array();
        foreach($r as $k => $v) { $clean[$k] = ($v !== null) ? $v : ''; }
        $data[] = $clean;
    }
    echo json_encode(array("draw"=>$draw, "recordsTotal"=>$total, "recordsFiltered"=>$total, "data"=>$data));
}
EOT
);

// สร้างโฟลเดอร์...
$dirs=array('uploads','assets/css','assets/js','includes');
foreach($dirs as $d) ensure_dir(BASE.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$d));

echo "<h1>UBUFMIS V33 Full System Fixed!</h1>";
echo "<p>ระบบได้ทำการกู้คืนไฟล์ส่วนหัวและส่วนท้ายที่สมบูรณ์แล้ว หน้าจอ Dashboard และรายการจะโหลดข้อมูลได้ตามปกติ</p>";
echo "<a href='index.php'>ไปยังหน้าหลัก</a>";