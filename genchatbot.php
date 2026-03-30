<?php
/**
 * UBUFMIS Generator v32 — Masterpiece with Login Chatbot UI
 * PHP 5.6/5.7 | Oracle OCI8 | Bootstrap 5 + Chatbot UX/UI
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

// ============================================================
// index.php (Login Page WITH CHATBOT UX/UI)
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
<style>
/* Chatbot UI/UX CSS */
.chat-widget { position: fixed; bottom: 30px; right: 30px; z-index: 9999; font-family: 'Sarabun', sans-serif; }
.chat-btn { width: 65px; height: 65px; border-radius: 50%; background: linear-gradient(135deg, #2563eb, #8b5cf6); color: white; display: flex; justify-content: center; align-items: center; font-size: 28px; cursor: pointer; box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4); transition: transform 0.3s, box-shadow 0.3s; animation: pulse-glow 2s infinite; }
.chat-btn:hover { transform: scale(1.05) translateY(-5px); box-shadow: 0 12px 25px rgba(37, 99, 235, 0.5); }
@keyframes pulse-glow { 0% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.5); } 70% { box-shadow: 0 0 0 15px rgba(37, 99, 235, 0); } 100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0); } }

.chat-window { position: absolute; bottom: 85px; right: 0; width: 380px; height: 550px; background: #fff; border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.2); display: flex; flex-direction: column; overflow: hidden; transform: translateY(20px) scale(0.9); opacity: 0; pointer-events: none; transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1); transform-origin: bottom right; border: 1px solid #e2e8f0; }
.chat-window.open { transform: translateY(0) scale(1); opacity: 1; pointer-events: all; }

.chat-header { background: linear-gradient(135deg, #1e3a8a, #3b82f6); color: white; padding: 15px 20px; display: flex; align-items: center; justify-content: space-between; }
.chat-header-title { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 1.1rem; }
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
.msg-bubble ul { padding-left: 20px; margin-bottom: 0; margin-top: 5px; }
.msg-bubble li { margin-bottom: 4px; }
.bot-icon-small { width: 24px; height: 24px; background: #3b82f6; color: white; border-radius: 50%; display: inline-flex; justify-content: center; align-items: center; font-size: 12px; margin-bottom: 4px; }

.quick-replies { padding: 10px 15px; background: #fff; border-top: 1px solid #e2e8f0; display: flex; flex-wrap: nowrap; overflow-x: auto; gap: 8px; padding-bottom: 12px; scrollbar-width: none; }
.quick-replies::-webkit-scrollbar { display: none; }
.qr-btn { white-space: nowrap; background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; padding: 6px 12px; border-radius: 20px; font-size: 0.85rem; cursor: pointer; transition: all 0.2s; font-weight: 500; }
.qr-btn:hover { background: #2563eb; color: white; border-color: #2563eb; }

.chat-input { padding: 15px; background: white; border-top: 1px solid #e2e8f0; display: flex; gap: 10px; align-items: center; }
.chat-input input { flex: 1; padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 20px; font-size: 0.95rem; outline: none; transition: border 0.3s; }
.chat-input input:focus { border-color: #3b82f6; }
.send-btn { background: #2563eb; color: white; border: none; width: 40px; height: 40px; border-radius: 50%; display: flex; justify-content: center; align-items: center; cursor: pointer; transition: background 0.2s; }
.send-btn:hover { background: #1d4ed8; }

.typing-indicator { display: flex; gap: 4px; padding: 5px 0; }
.typing-dot { width: 6px; height: 6px; background: #94a3b8; border-radius: 50%; animation: typing 1.4s infinite ease-in-out both; }
.typing-dot:nth-child(1) { animation-delay: -0.32s; }
.typing-dot:nth-child(2) { animation-delay: -0.16s; }
@keyframes typing { 0%, 80%, 100% { transform: scale(0); } 40% { transform: scale(1); } }

@media(max-width: 480px) {
    .chat-window { width: calc(100vw - 40px); right: -10px; bottom: 75px; height: 70vh; }
}
</style>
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
                <div>
                    <div>UBU-Bot Guide</div>
                    <div style="font-size: 0.75rem; font-weight: normal; opacity: 0.8;">ผู้ช่วยอัจฉริยะ ระบบทะเบียนเจ้าหนี้</div>
                </div>
            </div>
            <div class="close-chat" id="closeChat">&times;</div>
        </div>
        
        <div class="chat-body" id="chatBody">
            <div class="chat-msg bot">
                <div class="bot-icon-small">🤖</div>
                <div class="msg-bubble">
                    สวัสดีครับ! ผม <b>UBU-Bot</b> ผู้ช่วยแนะนำการใช้งานระบบทะเบียนเจ้าหนี้ (UBUFMIS) ยินดีให้บริการครับ 😊<br><br>
                    มีอะไรให้ผมช่วยแนะนำไหมครับ? หรือเลือกจากหัวข้อด้านล่างได้เลยครับ
                </div>
            </div>
        </div>

        <div class="quick-replies" id="quickReplies">
            <button class="qr-btn">สิทธิ์การใช้งาน</button>
            <button class="qr-btn">วิธีบันทึกเจ้าหนี้</button>
            <button class="qr-btn">การแนบไฟล์</button>
            <button class="qr-btn">แดชบอร์ด</button>
            <button class="qr-btn">การอนุมัติ</button>
        </div>

        <div class="chat-input">
            <input type="text" id="chatInput" placeholder="พิมพ์คำถามของคุณที่นี่..." autocomplete="off">
            <button class="send-btn" id="sendBtn">&#10148;</button>
        </div>
    </div>
    <div class="chat-btn" id="chatToggle">&#128172;</div>
</div>

<script>
// --- Chatbot Logic & Knowledge Base ---
document.addEventListener("DOMContentLoaded", function() {
    const chatToggle = document.getElementById("chatToggle");
    const chatWindow = document.getElementById("chatWindow");
    const closeChat = document.getElementById("closeChat");
    const chatBody = document.getElementById("chatBody");
    const chatInput = document.getElementById("chatInput");
    const sendBtn = document.getElementById("sendBtn");
    const qrBtns = document.querySelectorAll(".qr-btn");

    // Toggle Window
    chatToggle.addEventListener("click", () => chatWindow.classList.add("open"));
    closeChat.addEventListener("click", () => chatWindow.classList.remove("open"));

    // Knowledge Base Database
    const kb = [
        {
            keywords: ["สิทธิ์", "ผู้ดูแล", "แอดมิน", "เจ้าหน้าที่", "role", "จำกัด", "เข้าถึง"],
            answer: "<b>🔑 ระดับสิทธิ์ผู้ใช้งานในระบบมี 3 ระดับครับ:</b><ul>" +
                    "<li><b>ผู้ดูแลระบบสูงสุด (STAFF/ADMIN):</b> เข้าถึงแบบ Full Access ดู แก้ไข และอนุมัติได้ทุกหน่วยงาน</li>" +
                    "<li><b>ผู้ดูแลระบบแบบจำกัด (POTJPUNT):</b> ดูได้ทุกหน่วยงาน สับสวิตช์อนุมัติได้ (เฉพาะรายการที่รออนุมัติ) ⚠️แต่แก้ไข/อนุมัติข้อมูลของ สนง.อธิการบดี ไม่ได้ครับ</li>" +
                    "<li><b>เจ้าหน้าที่ประจำหน่วยงาน (OFFICER):</b> เข้าถึงและแก้ไขได้เฉพาะหน่วยงานตนเอง (ที่ยังรออนุมัติ) และไม่มีสิทธิ์กดอนุมัติครับ</li></ul>"
        },
        {
            keywords: ["บันทึก", "เพิ่มเจ้าหนี้", "สร้างใหม่", "เพิ่มข้อมูล", "ขั้นตอน", "กรอก", "ส่วนที่"],
            answer: "<b>📝 การบันทึกเจ้าหนี้ใหม่ แบ่งเป็น 5 ส่วนครับ:</b><ul>" +
                    "<li><b>1. ข้อมูลหลัก (สีม่วง):</b> รหัสเจ้าหนี้ (แนะนำปล่อยว่างให้ระบบรันอัตโนมัติ), เลขผู้เสียภาษี, และพิมพ์ค้นหาคำนำหน้า/ประเภทเจ้าหนี้</li>" +
                    "<li><b>2. บัญชีธนาคาร (สีน้ำเงิน):</b> บัญชีที่ 1 จะถูกตั้งเป็นบัญชีหลักอัตโนมัติ (กรอกให้ครบทุกช่อง)</li>" +
                    "<li><b>3. รายละเอียด (สีฟ้าอ่อน):</b> ข้อมูลติดต่อ, เบอร์โทร, อีเมล, ที่อยู่</li>" +
                    "<li><b>4. นิติบุคคล (สีเขียว):</b> โชว์เฉพาะเลือกประเภทนิติบุคคล สำหรับใส่เลขทะเบียน/ผู้ลงนาม</li>" +
                    "<li><b>5. ไฟล์แนบ (สีส้ม):</b> รองรับ Drag & Drop หรือ Paste รูปภาพ (PDF, DOC, JPG, PNG)</li></ul>" +
                    "ตรวจสอบเสร็จแล้ว กด <b>💾 บันทึกข้อมูล</b> ด้านล่างสุดได้เลยครับ!"
        },
        {
            keywords: ["ไฟล์", "แนบ", "รูป", "อัปโหลด", "เอกสาร", "pdf", "jpg", "png", "doc"],
            answer: "<b>🧡 การแนบไฟล์เอกสาร (ส่วนที่ 5):</b><br>" +
                    "ใช้สำหรับแนบ 'เอกสารจดทะเบียน' และ 'หน้าสมุดบัญชี'<br>" +
                    "• <b>วิธีอัปโหลด:</b> คลิกเลือกไฟล์, ลากมาวาง (Drag & Drop), หรือกด Ctrl+V (Paste) วางรูปจากหน้าจอได้เลยครับ<br>" +
                    "• <b>ไฟล์ที่รองรับ:</b> .pdf, .doc, .docx, .jpg, .jpeg, .png<br>" +
                    "เมื่อแนบเสร็จระบบจะมีพรีวิวรูปหรือเอกสารให้ดูครับ"
        },
        {
            keywords: ["แดชบอร์ด", "หน้าแรก", "กราฟ", "สถิติ", "dashboard"],
            answer: "<b>📊 แดชบอร์ด (Dashboard):</b><br>" +
                    "หน้าแรกเมื่อเข้าสู่ระบบ จะสรุปภาพรวมให้ครับ:<br>" +
                    "• <b>การ์ดสถิติ:</b> ยอดเจ้าหนี้ทั้งหมด, อนุมัติแล้ว, รออนุมัติ, นิติบุคคล และบุคคลธรรมดา<br>" +
                    "• <b>การดำเนินการด่วน:</b> ทางลัดไปดูรายการรอตรวจ (มีกระดิ่งสั่นเตือน)<br>" +
                    "• <b>กราฟสายฟ้า (Lighting Graph):</b> แสดงเปรียบเทียบรายการ 'รออนุมัติ' และ 'ทั้งหมด' พร้อมเอฟเฟกต์ไฟวิ่งครับ"
        },
        {
            keywords: ["อนุมัติ", "approve", "สวิตช์", "toggle"],
            answer: "<b>✅ การจัดการและอนุมัติ (สำหรับ Admin):</b><br>" +
                    "ในหน้าตาราง 'ทะเบียนเจ้าหนี้' คอลัมน์ <b>สถานะใช้งาน</b> จะมีสวิตช์ (Toggle)<br>" +
                    "• หากมีสิทธิ์ ให้คลิกเปิดสวิตช์ (จากสีส้ม 'รออนุมัติ' เป็นสีเขียว 'อนุมัติแล้ว')<br>" +
                    "• ระบบจะถามยืนยันก่อนเสมอ และตรวจสิทธิ์ความปลอดภัยที่ฝั่ง Server ให้อีกชั้นครับ"
        },
        {
            keywords: ["ค้นหา", "กรอง", "ส่งออก", "export", "excel", "ตาราง", "ทะเบียน", "ซ่อน"],
            answer: "<b>🗂️ ทะเบียนเจ้าหนี้ (Registry):</b><br>" +
                    "• <b>การกรอง:</b> มีแท็บเลือกดู (ทั้งหมด, รออนุมัติ, อนุมัติแล้ว) และกรองตามวันที่ได้<br>" +
                    "• <b>ตารางอัจฉริยะ:</b> ย่อ/ขยายคอลัมน์อัตโนมัติ (กดปุ่ม + สีน้ำเงินเพื่อดูข้อมูลที่ซ่อน)<br>" +
                    "• <b>ส่งออก (Export):</b> กดปุ่ม Export Excel ระบบจะดึงข้อมูลจัดเต็ม 30 ฟิลด์ (รวมที่อยู่, ข้อมูลบัญชี) ออกมาให้เลยครับแม้จะซ่อนบนหน้าจอ"
        },
        {
            keywords: ["บัญชี", "ธนาคาร", "เลขบัญชี"],
            answer: "<b>💙 ข้อมูลบัญชีธนาคาร:</b><br>" +
                    "สามารถกดปุ่ม '+ เพิ่มบัญชีธนาคาร' ได้หลายบัญชีครับ<br>" +
                    "• พิมพ์ค้นหา ธนาคาร/สาขา จากรายชื่อได้เลย<br>" +
                    "• ⚠️ <b>ข้อควรระวัง:</b> บัญชีที่ 1 จะถูกดึงไปใช้เป็นบัญชีหลักในการโอนเงินงบประมาณและเงินรายได้โดยอัตโนมัติครับ"
        },
        {
            keywords: ["ออก", "logout", "ล็อกเอาท์"],
            answer: "<b>🚪 การออกจากระบบ:</b><br>" +
                    "เพื่อความปลอดภัย ให้ไปที่เมนูด้านล่างสุดของแถบซ้ายมือ แล้วคลิกที่ไอคอนประตู (🚪) เพื่อยุติการทำงานครับ"
        },
        {
            keywords: ["สวัสดี", "ดีจ้า", "ทักทาย", "hello", "hi"],
            answer: "สวัสดีครับ! ผม UBU-Bot ยินดีให้บริการครับ มีคำถามเกี่ยวกับการบันทึกเจ้าหนี้ สิทธิ์การใช้งาน หรือการดูรายงาน แจ้งผมได้เลยครับ 😊"
        }
    ];

    // Main Chat Logic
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
        
        // Show typing indicator
        const typing = addTypingIndicator();

        setTimeout(() => {
            typing.remove();
            let response = "ขออภัยครับ บอทยังไม่ค่อยเข้าใจคำถาม 😅<br>ลองเลือกถามเกี่ยวกับ <b>'สิทธิ์การใช้งาน'</b>, <b>'วิธีเพิ่มเจ้าหนี้'</b>, <b>'การแนบไฟล์'</b> หรือ <b>'แดชบอร์ด'</b> ดูนะครับ หรือติดต่อผู้ดูแลระบบศูนย์คอมพิวเตอร์ได้เลยครับ";
            
            const lowerInput = input.toLowerCase();
            for(let item of kb) {
                if(item.keywords.some(kw => lowerInput.includes(kw))) {
                    response = item.answer;
                    break;
                }
            }
            addMessage(response, true);
        }, 800); // 0.8s typing delay
    }

    // Event Listeners
    sendBtn.addEventListener("click", () => processInput(chatInput.value));
    chatInput.addEventListener("keypress", (e) => { if(e.key === "Enter") processInput(chatInput.value); });
    
    qrBtns.forEach(btn => {
        btn.addEventListener("click", function() {
            processInput(this.innerText);
        });
    });
});
</script>
</body></html>
EOT
);

// ============================================================
// includes/header.php, footer.php, style.css, main.js, ...
// (ไฟล์อื่นๆ คงเดิมจากเวอร์ชันสมบูรณ์)
// ============================================================
wf('includes/header.php', <<<'EOT'
<?php require_once __DIR__.'/../config.php'; check_login(); ?>
<!DOCTYPE html><html lang="th"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo safe_str(isset($page_title)?$page_title:'UBUFMIS'); ?></title>
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/vendor/datatables/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head><body>
<div class="main-wrapper">
EOT
);

wf('includes/footer.php', <<<'EOT'
</div>
<script src="assets/vendor/jquery/jquery.min.js"></script>
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body></html>
EOT
);

// สร้างโฟลเดอร์...
$dirs=array('uploads','assets/css','assets/js','includes');
foreach($dirs as $d) ensure_dir(BASE.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$d));

echo "<h1>UBUFMIS Generator V32 (With Chatbot UI)</h1><p>สร้างหน้า Login พร้อมระบบ Chatbot เรียบร้อยแล้ว</p>";
echo "<a href='index.php'>ไปที่หน้าเข้าสู่ระบบ (ดู Chatbot)</a>";