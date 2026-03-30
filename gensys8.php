<?php
/**
 * UBUFMIS Generator v30 — Premium Modal & Table Reordering Fix
 * PHP 5.6/5.7 | Master UI Standard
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
// vendor_list.php (ปรับปรุงการเรียงคอลัมน์และ Modal)
// ============================================================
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
      <div class="btn-group">
        <input type="radio" class="btn-check" name="stTab" id="st_all" value="" checked>
        <label class="btn btn-sm btn-outline-primary px-3" for="st_all">ทั้งหมด</label>
        <input type="radio" class="btn-check" name="stTab" id="st_pend" value="N">
        <label class="btn btn-sm btn-outline-warning px-3" for="st_pend">รออนุมัติ</label>
      </div>
    </div>

    <div class="table-responsive">
      <table id="vendorTable" class="table table-hover w-100 align-middle dt-responsive nowrap table-gradient">
        <thead>
          <tr>
            <th class="all">จัดการ</th> <th class="all">สถานะ</th>   <th>รหัสเจ้าหนี้</th>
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

<style>
/* CSS สำหรับ Modal ส่วนหัวและส่วนประกอบ */
.info-section { background: #fff; border-radius: 15px; overflow: hidden; margin-bottom: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); border: 1px solid #edf2f7; }
.info-header { padding: 12px 20px; color: #fff; font-weight: 600; font-size: 1.05rem; display: flex; align-items: center; gap: 10px; }
.info-body { padding: 20px; }
.label-text { color: #718096; font-size: 0.85rem; font-weight: 600; margin-bottom: 4px; text-transform: uppercase; }
.value-text { color: #2d3748; font-size: 1rem; font-weight: 500; }
.bg-header-blue { background: linear-gradient(90deg, #3182ce, #63b3ed); }
.bg-header-indigo { background: linear-gradient(90deg, #5a67d8, #a3bffa); }
.bg-header-green { background: linear-gradient(90deg, #38a169, #9ae6b4); }
.bg-header-orange { background: linear-gradient(90deg, #dd6b20, #fbd38d); }
</style>

<?php ob_start(); ?>
<script>
$(function(){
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
          return "<div class='d-flex align-items-center gap-2'><div class='form-check form-switch'>"
                +"<input class='form-check-input toggle-act' type='checkbox' data-id='"+r.AP_CODE+"' "+(isOn?"checked":"")+"></div>"
                +"<span class='small fw-bold "+(isOn?"text-success":"text-warning")+"'>"+(isOn?"อนุมัติ":"รอตรวจ")+"</span></div>";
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
    $("#modalBody").html("<div class='text-center py-5'><div class='spinner-border text-primary'></div></div>");
    $("#detailModal").modal("show");

    $.getJSON("api_vendor_list.php?action=detail&ap_code="+id, function(r){
      var h = "";
      function createBox(title, icon, colorClass, content){
        return "<div class='info-section'><div class='info-header "+colorClass+"'>"+icon+" "+title+"</div><div class='info-body'><div class='row'>"+content+"</div></div></div>";
      }
      function item(lbl, val){ return "<div class='col-md-4 mb-3'><div class='label-text'>"+lbl+"</div><div class='value-text'>"+(val||"-")+"</div></div>"; }
      function itemL(lbl, val){ return "<div class='col-12 mb-3'><div class='label-text'>"+lbl+"</div><div class='value-text'>"+(val||"-")+"</div></div>"; }

      // 1. ข้อมูลหลัก
      var mainInfo = item("รหัสเจ้าหนี้", r.AP_CODE) + item("เลขผู้เสียภาษี", r.TAX_ID) + item("ชื่อ/นิติบุคคล", (r.PRENAME||"")+" "+r.FIRST_NAME+" "+(r.LAST_NAME||""))
                   + item("ประเภทบุคคล", r.JURISTIC_YN==='Y'?'นิติบุคคล':'บุคคลธรรมดา') + item("กลุ่มเจ้าหนี้", r.AP_GROUP) + item("ประเภทการจ่าย", r.PAY_TYPE);
      h += createBox("ข้อมูลหลัก (Main Info)", "🔍", "bg-header-blue", mainInfo);

      // 2. การติดต่อ
      var contactInfo = item("ผู้ติดต่อ", r.CONTACT_PERSON) + item("โทรศัพท์", r.TELEPHONE) + item("อีเมล", r.AP_MAIL) + item("โทรสาร", r.FAX) + itemL("ที่อยู่", r.ADDR) + itemL("หมายเหตุ", r.REMARK);
      h += createBox("รายละเอียดการติดต่อ (Contact)", "📞", "bg-header-indigo", contactInfo);

      // 3. บัญชีธนาคาร
      var bankInfo = item("ธนาคาร", (r.BANK_CODE_AP||"")+" "+(r.BANK_NAME_AP||"")) + item("สาขา", r.BRANCH_CODE_AP) + item("เลขบัญชี", r.ACCOUNT_NO_AP) + itemL("ชื่อบัญชี", r.ACCOUNT_NAME_AP);
      h += createBox("ข้อมูลบัญชีธนาคาร (Bank)", "🏦", "bg-header-orange", bankInfo);

      // 4. นิติบุคคล (ถ้ามี)
      if(r.JURISTIC_YN==='Y'){
        var jurInfo = item("เลขทะเบียน", r.BIZREGIS_CERT) + item("วันที่จด", r.BIZREGIS_DATE_FMT) + item("สถานที่จด", r.BIZREGIS_PLACE) + item("ผู้ลงนาม", r.AUTHORITY) + item("ผู้รับมอบ", r.PROXY) + item("ชื่อผู้รับเงิน", r.PAY_NAME);
        h += createBox("ข้อมูลนิติบุคคล (Juristic)", "🏢", "bg-header-green", jurInfo);
      }

      $("#modalBody").html(h);
    });
  });

  $("input[name=stTab]").on("change", () => tbl.ajax.reload());
});
</script>
<?php $page_script = ob_get_clean(); require_once 'includes/footer.php'; ?>
EOT
);

// สร้างโฟลเดอร์...
ensure_dir(BASE.'/uploads');
ensure_dir(BASE.'/assets/css');
ensure_dir(BASE.'/includes');

echo "<h1>UBUFMIS Fix V30 Success!</h1>";
echo "<p>ปรับปรุงตำแหน่งคอลัมน์ และดีไซน์ Modal เรียบร้อยแล้ว</p>";
echo "<a href='vendor_list.php'>ไปที่หน้าทะเบียนเจ้าหนี้</a>";