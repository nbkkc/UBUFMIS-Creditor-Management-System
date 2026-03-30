<?php
/**
 * Auto-Download Vendor Libraries Script
 * สำหรับ PHP 5.6 - ดาวน์โหลดไฟล์ CSS/JS ที่จำเป็นอัตโนมัติจาก CDN
 */

// ปิดการแสดง Error ชั่วคราวเพื่อไม่ให้รกหน้าจอ (แสดงเฉพาะผลลัพธ์)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// กำหนด Base Directory ของโปรเจกต์
define('BASE', __DIR__);

// รายการไฟล์ที่ต้องดาวน์โหลด (Local Path => CDN URL)
$files_to_download = array(
    'assets/vendor/bootstrap/css/bootstrap.min.css' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css',
    'assets/vendor/bootstrap/js/bootstrap.bundle.min.js' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js',
    'assets/vendor/jquery/jquery.min.js' => 'https://code.jquery.com/jquery-3.7.1.min.js',
    'assets/vendor/select2/select2.min.css' => 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css',
    'assets/vendor/select2/select2.full.min.js' => 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.full.min.js',
    'assets/vendor/sweetalert2/sweetalert2.all.min.js' => 'https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js',
    'assets/vendor/datatables/jszip.min.js' => 'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js',
    'assets/vendor/datatables/jquery.dataTables.min.js' => 'https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js',
    'assets/vendor/datatables/dataTables.bootstrap5.min.css' => 'https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css',
    'assets/vendor/datatables/dataTables.bootstrap5.min.js' => 'https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js',
    'assets/vendor/datatables/dataTables.buttons.min.js' => 'https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js',
    'assets/vendor/datatables/buttons.bootstrap5.min.css' => 'https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css',
    'assets/vendor/datatables/buttons.bootstrap5.min.js' => 'https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js',
    'assets/vendor/datatables/buttons.html5.min.js' => 'https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js',
    'assets/vendor/datatables/buttons.print.min.js' => 'https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js'
);

// ฟังก์ชันสำหรับดาวน์โหลดไฟล์ รองรับ PHP 5.6
function download_asset($url, $save_path) {
    $absolute_path = BASE . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $save_path);
    $dir = dirname($absolute_path);
    
    // สร้างโฟลเดอร์ถ้ายังไม่มี
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    // วิธีที่ 1: ใช้ cURL (แนะนำสำหรับ PHP 5.6 เพราะตั้งค่าง่าย ข้ามเช็ค SSL ได้ชัวร์)
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $fp = fopen($absolute_path, 'w+');
        curl_setopt($ch, CURLOPT_FILE, $fp);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        // ข้ามการตรวจสอบ SSL Cert เพื่อแก้ปัญหาใน PHP เวอร์ชั่นเก่า
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        // จำลอง Browser (User-Agent) เพราะบาง CDN บล็อกสคริปต์ที่ไม่มี User-Agent
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');
        
        curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fp);
        
        if ($http_code >= 200 && $http_code < 300) {
            return true;
        } else {
            @unlink($absolute_path); // ลบไฟล์ทิ้งถ้าโหลดไม่สำเร็จหรือได้ 404
        }
    }

    // วิธีที่ 2: สำรองด้วย file_get_contents
    $contextOptions = array(
        'ssl' => array('verify_peer' => false, 'verify_peer_name' => false),
        'http' => array('header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)\r\n")
    );
    $context = stream_context_create($contextOptions);
    $content = @file_get_contents($url, false, $context);
    
    if ($content !== false && strlen($content) > 100) { // ไฟล์ไม่ควรเล็กกว่า 100 bytes (ป้องกันหน้า error HTML)
        return (file_put_contents($absolute_path, $content) !== false);
    }
    
    return false;
}

// --------------------------------------------------------------------
// UI สำหรับแสดงผล
// --------------------------------------------------------------------
echo '<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8">
<title>Vendor Downloader - UBUFMIS</title>
<style>
*{font-family:Tahoma,sans-serif;box-sizing:border-box;margin:0;padding:0}
body{background:#0f172a;color:#e2e8f0;padding:28px}
h2{color:#60a5fa;font-size:1.6rem;margin-bottom:6px}
p.sub{color:#94a3b8;font-size:1rem;margin-bottom:20px}
table{border-collapse:collapse;width:100%;max-width:1020px;margin-bottom:24px; background:#1e293b; border-radius:8px; overflow:hidden;}
th{background:#1e3a5f;color:#93c5fd;padding:12px 14px;text-align:left;font-size:0.9rem;}
td{padding:10px 14px;border-bottom:1px solid #334155;font-size:0.85rem;vertical-align:middle;}
tr:last-child td{border-bottom:none;}
.ok{color:#4ade80;font-weight:bold}.warn{color:#fbbf24}.fail{color:#f87171;font-weight:bold}
code{background:#0f172a;padding:3px 8px;border-radius:4px;color:#7dd3fc;font-size:0.85rem;}
.summary{background:#1e293b;border-radius:12px;padding:20px 24px;max-width:1020px;line-height:2;}
</style></head><body>';

echo '<h2>&#11015; ระบบดาวน์โหลด Library (Vendor Downloader)</h2>';
echo '<p class="sub">ดาวน์โหลดไฟล์ Frontend อัตโนมัติจาก CDN</p>';

echo '<table><tr><th>ลำดับ</th><th>ชื่อไฟล์ (File)</th><th>แหล่งที่มา (CDN)</th><th>สถานะ (Status)</th></tr>';

$n = 1;
$success_count = 0;

foreach ($files_to_download as $local_path => $cdn_url) {
    // ดำเนินการโหลด
    $is_success = download_asset($cdn_url, $local_path);
    
    if ($is_success) {
        $success_count++;
        $status_html = '<span class="ok">&#10004; โหลดสำเร็จ (Downloaded)</span>';
    } else {
        $status_html = '<span class="fail">&#10008; ล้มเหลว (Failed)</span>';
    }

    echo '<tr>
            <td>'.$n.'</td>
            <td><code>'.$local_path.'</code></td>
            <td><a href="'.$cdn_url.'" target="_blank" style="color:#93c5fd; text-decoration:none;">Link</a></td>
            <td>'.$status_html.'</td>
          </tr>';
    $n++;
}

echo '</table>';

// สรุปผล
echo '<div class="summary">';
if ($success_count === count($files_to_download)) {
    echo '<strong style="color:#4ade80; font-size:1.2rem;">&#10004; ดาวน์โหลดไฟล์ทั้งหมดสมบูรณ์แล้ว!</strong><br>';
    echo 'คุณสามารถลบไฟล์ <code>download_vendors.php</code> นี้ทิ้งได้เลย แล้วเข้าใช้งานระบบ UBUFMIS ได้ตามปกติ';
} else {
    echo '<strong style="color:#fbbf24; font-size:1.2rem;">&#9888; พบปัญหาการดาวน์โหลดบางไฟล์</strong><br>';
    echo '1. Server ของคุณอาจบล็อกการออกอินเทอร์เน็ตภายนอก (Firewall)<br>';
    echo '2. Extension cURL หรือ allow_url_fopen อาจถูกปิดใช้งานใน `php.ini`<br>';
    echo '<i>* หากยังคงล้มเหลว กรุณาดาวน์โหลดไฟล์ด้วยตัวเองตาม Link CDN ที่ปรากฏในตาราง นำไปใส่ตาม Path ที่กำหนด</i>';
}
echo '</div></body></html>';
?>