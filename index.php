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