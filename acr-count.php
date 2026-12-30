<?php
// Daily counts only. No raw URLs, IPs, visitor identifiers or form fields.
function acr_channel($v) {
    return is_string($v) && in_array($v,['ChatGPT','Perplexity','Copilot','Gemini','Claude','Grok','Le Chat','DeepSeek','You.com','Meta AI','Brave Leo','Phind','Kimi'],true) ? $v : '';
}
function acr_counts($source='', $kind='') {
    $outer=dirname(__DIR__);
    $private=$outer.'/.acr-stat-internationaleverhuis.be';
    $dir=(@is_dir($private) || (@is_writable($outer) && @mkdir($private,0700))) ? $private : __DIR__.'/.acr-data';
    if (!is_dir($dir) && !@mkdir($dir,0700) && !is_dir($dir)) return false;
    $path=$dir.'/daily.php';
    $fh=@fopen($path,'c+b');
    if (!$fh) return false;
    try {
        if (!flock($fh,LOCK_EX)) return false;
        $prefix="<?php exit; ?>\n";
        $raw=stream_get_contents($fh);
        $data=$raw==='' ? [] : json_decode(substr($raw,strlen($prefix)),true);
        if (!is_array($data)) return false;
        $today=new DateTimeImmutable('today',new DateTimeZone('Europe/Brussels'));
        $day=$today->format('Y-m-d');
        $cut=$today->modify('-365 days')->format('Y-m-d');
        foreach($data as $d=>$row) if($d<$cut) unset($data[$d]);
        if ($source!=='') {
            $data[$day][$source][$kind]=1+($data[$day][$source][$kind]??0);
            $result=$prefix.json_encode($data);
            rewind($fh);
            if(fwrite($fh,$result)!==strlen($result) || !ftruncate($fh,strlen($result)) || !fflush($fh)) return false;
        }
        return $data;
    } finally { fclose($fh); }
}
function acr_accepted($source) {
    try { if (acr_channel($source)) acr_counts($source,'form'); } catch (Throwable $e) { /* Delivery always takes priority. */ }
}
if (defined('ACR_MAIL_CONTEXT')) return true;
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD']??'')==='OPTIONS') {
    http_response_code(acr_counts()===false ? 503 : 204);
    exit;
}
if (($_SERVER['REQUEST_METHOD']??'')!=='POST') { http_response_code(405); exit; }
if ((int)($_SERVER['CONTENT_LENGTH']??0)>256) { http_response_code(413); exit; }
if (isset($_POST['report'])) {
    header('Access-Control-Allow-Origin: *');
    if (!is_string($_POST['report']) || !hash_equals('bbce73e046d6bc02cc27d6e49729eac97a1bd7ec74044a336909a235535b5953',hash('sha256',$_POST['report']))) {http_response_code(403);exit;}
    $data=acr_counts();
    if ($data===false) {http_response_code(503);exit;}
    echo json_encode(['host'=>'internationaleverhuis.be','days'=>(object)$data]);
    exit;
}
if (($_SERVER['HTTP_ORIGIN']??'')!=='https://internationaleverhuis.be' || ($_SERVER['HTTP_X_ACR_COUNT']??'')!=='1') {http_response_code(403);exit;}
$source=acr_channel($_POST['via']??'');
$kind=$_POST['kind']??'';
if ($source==='' || !in_array($kind,['visit','tel','wa','email'],true)) {http_response_code(400);exit;}
http_response_code(acr_counts($source,$kind)===false ? 503 : 204);
