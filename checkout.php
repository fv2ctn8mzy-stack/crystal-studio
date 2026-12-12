<?php
// Crea la pagina di pagamento Stripe. Il prezzo è ricalcolato qui, mai fidarsi del browser.
require __DIR__.'/config.php';
header('Content-Type: application/json');
function fail($m, $c = 400) { http_response_code($c); echo json_encode(['error'=>$m]); exit; }
$d = json_decode(file_get_contents('php://input'), true) ?: [];
$ci = $d['checkIn'] ?? ''; $co = $d['checkOut'] ?? ''; $k = $d['pack'] ?? '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ci) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $co) || !isset(PACKS[$k])) fail('Dati non validi');
$n = (int) round((strtotime($co) - strtotime($ci)) / 86400);
if ($n < 1 || $n > 30 || $ci < date('Y-m-d')) fail('Date non valide');
if (!filter_var($d['email'] ?? '', FILTER_VALIDATE_EMAIL) || trim($d['name'] ?? '') === '') fail('Dati ospite non validi');
// ricontrollo disponibilità
$c = curl_init(SITE.'/api/calendari.php'); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>1, CURLOPT_TIMEOUT=>15]);
$ics = curl_exec($c); curl_close($c);
if ($ics && preg_match_all('/DTSTART[^:]*:(\d{4})(\d{2})(\d{2}).*?DTEND[^:]*:(\d{4})(\d{2})(\d{2})/s', $ics, $m, PREG_SET_ORDER))
  foreach ($m as $b) if ("$b[1]-$b[2]-$b[3]" < $co && "$b[4]-$b[5]-$b[6]" > $ci) fail('Date non più disponibili', 409);
[$nome, $prezzo] = PACKS[$k];
$f = http_build_query([
  'mode'=>'payment', 'customer_email'=>$d['email'], 'locale'=>'it',
  'line_items'=>[[ 'quantity'=>$n, 'price_data'=>['currency'=>'eur', 'unit_amount'=>$prezzo*100,
    'product_data'=>['name'=>"Crystal Luxury Apartment, $nome", 'description'=>"Dal $ci al $co"]]]],
  'metadata'=>['arrivo'=>$ci, 'partenza'=>$co, 'ospiti'=>(int)($d['guests'] ?? 2), 'nome'=>substr($d['name'],0,80), 'telefono'=>substr($d['phone'] ?? '',0,30), 'note'=>substr($d['notes'] ?? '',0,400)],
  'success_url'=>SITE.'/grazie.html', 'cancel_url'=>SITE.'/#prenota',
]);
$c = curl_init('https://api.stripe.com/v1/checkout/sessions');
curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>1, CURLOPT_POST=>1, CURLOPT_POSTFIELDS=>$f, CURLOPT_USERPWD=>STRIPE_SECRET.':', CURLOPT_TIMEOUT=>20]);
$r = json_decode(curl_exec($c), true); curl_close($c);
if (empty($r['url'])) fail('Pagamento non disponibile', 502);
echo json_encode(['url'=>$r['url']]);
