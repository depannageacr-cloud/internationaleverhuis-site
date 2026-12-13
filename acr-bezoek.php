<?php
ini_set('display_errors','0');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'");
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
function stopACR($n){http_response_code($n);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST')stopACR(405);
if(($_SERVER['CONTENT_LENGTH']??0)>512)stopACR(413);
$admin=isset($_POST['key'])&&is_string($_POST['key'])&&hash_equals('474089a34b3e375d702b9533fd74c516d26d7d6243474fad933fbbb4e0f033e6',hash('sha256',$_POST['key']));
$origin=$_SERVER['HTTP_ORIGIN']??'';
if(!$admin){
 if(!in_array($origin,['https://www.takeldienstacr.be','https://takeldienstacr.be'],true))stopACR(403);
 header('Access-Control-Allow-Origin: '.$origin);
 header('Vary: Origin');
}
umask(0077);
$dir=dirname(__DIR__).'/.acr-traffic-'.substr(hash('sha256',__DIR__),0,16);
if(!is_dir($dir)&&!@mkdir($dir,0700)&&!is_dir($dir))stopACR(503);
$f=fopen($dir.'/events.php','c+');
if(!$f||!flock($f,LOCK_EX))stopACR(503);
$now=time();$rows=[];$head="<?php exit; ?>\n";
if(fgets($f)!==false){
 while(($line=fgets($f))!==false){
  $r=json_decode($line,true);
  if(is_array($r)&&$r[0]>$now-604800)$rows[]=$r;
 }
}
if(!$admin){
 $ip=$_SERVER['REMOTE_ADDR']??'';
 $id=$_POST['id']??'';$type=$_POST['event']??'';
 if(!filter_var($ip,FILTER_VALIDATE_IP)||!is_string($id)||!preg_match('/^[a-f0-9]{64}$/D',$id)||!in_array($type,['visit','reload','phone'],true))stopACR(400);
 $hits=0;
 foreach($rows as $r)if($r[1]===$ip&&$now-$r[0]<60)$hits++;
 if($hits>=25||count($rows)>=25000)stopACR(429);
 $rows[]=[$now,$ip,$id,$type];
}
rewind($f);ftruncate($f,0);fwrite($f,$head);
foreach($rows as $r)fwrite($f,json_encode($r)."\n");
fflush($f);flock($f,LOCK_UN);fclose($f);
if(!$admin)stopACR(204);
date_default_timezone_set('Europe/Brussels');
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html><html lang="nl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ACR | Advertentiebezoeken</title>
<style>body{font:16px/1.5 system-ui;color:#162432;max-width:980px;margin:4% auto;padding:0 16px}article{overflow:auto}table{width:100%;border-collapse:collapse;white-space:nowrap}th,td{text-align:left;padding:9px;border-bottom:1px solid #ddd}th{background:#182431;color:white}mark{background:#ffe067;padding:3px}small{color:#516170}</style>
<small>ACR · TAKELDIENSTACR.BE · PRIVÉ</small><h1>Advertentiebezoeken</h1>
<p>Laatste zeven dagen · Belgische tijd · alleen met toestemming. Een klikcode kan terugkeren via een gedeelde link. Een gedeeld IP-adres kan bij verschillende klanten horen. Een druk op de belknop bewijst geen gesprek.</p>
<?php
$stats=[];$names=['visit'=>'Bezoek','reload'=>'Herladen','phone'=>'Belknop'];
foreach($rows as $r){
 [$ts,$ip,$id,$type]=$r;
 if(!isset($stats[$ip]))$stats[$ip]=['ids'=>[],'reload'=>0,'phone'=>0];
 if($type!=='phone')$stats[$ip]['ids'][$id]=true;
 if($type!=='visit')$stats[$ip][$type]++;
}
uasort($stats,function($a,$b){return count($b['ids'])<=>count($a['ids']);});
if(!$rows)echo '<p>Er zijn nog geen bezoeken met toestemming geregistreerd.</p>';
?>
<article><table><tr><th>IP-adres</th><th>Verschillende klikcodes</th><th>Herladen</th><th>Belknop</th></tr>
<?php foreach($stats as $ip=>$v){$n=count($v['ids']);echo '<tr><td>'.htmlspecialchars($ip).'</td><td>'.($n>=3?"<mark>$n</mark>":$n).'</td><td>'.$v['reload'].'</td><td>'.$v['phone'].'</td></tr>';}?>
</table></article><p>Geel betekent minstens drie verschillende codes op hetzelfde IP-adres. Controleer het tijdsverloop vóór je conclusies trekt. Er wordt niets automatisch geblokkeerd.</p>
<h2>Tijdlijn</h2><article><table><tr><th>Datum en tijd</th><th>IP-adres</th><th>Klikcode (verkort)</th><th>Actie</th></tr>
<?php foreach(array_reverse($rows) as $r)echo '<tr><td>'.date('d/m H:i:s',$r[0]).'</td><td>'.htmlspecialchars($r[1]).'</td><td>'.substr($r[2],0,10).'</td><td>'.$names[$r[3]].'</td></tr>';?>
</table></article></html>
