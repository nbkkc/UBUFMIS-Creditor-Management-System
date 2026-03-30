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