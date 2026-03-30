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