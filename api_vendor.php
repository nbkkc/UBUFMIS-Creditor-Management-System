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