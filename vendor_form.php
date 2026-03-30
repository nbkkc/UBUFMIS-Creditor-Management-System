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