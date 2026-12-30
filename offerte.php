<?php
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
function done($code,$msg){
http_response_code($code);
echo '<!doctype html><html lang="nl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offerte | ACR</title><main style="font:18px/1.6 system-ui;max-width:38em;margin:10vh auto;padding:24px;color:#152628"><h1>ACR Internationale Verhuis</h1><p>'.$msg.'</p><a href="tel:+32471379064">0471 379 064</a> · <a href="mailto:depannageacr@hotmail.com">E-mail ACR</a><p><a href="/">Terug naar de website</a></p></main></html>';exit;
}
if($_SERVER['REQUEST_METHOD']!=='POST')done(405,'Gebruik het offerteformulier op de website.');
function field($k){return isset($_POST[$k])&&is_string($_POST[$k])?trim($_POST[$k]):'';}
$email=field('email');
if(field('company_url')!==''||!field('naam')||!field('van')||!field('naar')||!field('service')||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||preg_match('/[\r\n]/',$email))done(400,'Controleer je gegevens en je e-mailadres. Ga terug om je aanvraag aan te passen.');
session_start();
if(time()-($_SESSION['sent']??0)<60)done(429,'Wacht even voor je opnieuw een aanvraag stuurt.');
$body='';
foreach(['naam','email','telefoon','van','naar','periode','service','extra'] as $k){
if(strlen(field($k))>5000)done(400,'Kort je bericht in of mail ons rechtstreeks.');
$body.=ucfirst($k).': '.field($k)."\n";
}
$acrSrc='';
            try {
                define('ACR_MAIL_CONTEXT',true);
                if (@include_once(__DIR__.'/acr-count.php')) {
                    $acrSrc=acr_channel($_POST['acr_via']??'');
                    if ($acrSrc!=='') $body.="\nHerkomst (indicatief): ".$acrSrc."\n";
                }
            } catch (Throwable $e) { $acrSrc=''; }
            if(!function_exists('mail')||!@mail('depannageacr@hotmail.com','Offerte internationale verhuis en transport',$body,"From: ACR <offerte@internationaleverhuis.be>\r\nReply-To: ".$email."\r\nContent-Type: text/plain; charset=UTF-8"))done(503,'Verzenden lukt momenteel niet. Bel ons of mail je aanvraag rechtstreeks.');
if ($acrSrc!=='') acr_accepted($acrSrc);
                $_SESSION['sent']=time();
done(200,'Bedankt. Je aanvraag is doorgestuurd naar de mailserver. Heb je nog foto’s? Stuur ze via WhatsApp met je naam erbij.');
