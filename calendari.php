<?php
// Unisce i calendari iCal di Booking e Airbnb. Cache di 15 minuti.
require __DIR__.'/config.php';
header('Content-Type: text/calendar; charset=utf-8');
$cache = __DIR__.'/cache-cal.ics';
if (is_file($cache) && time() - filemtime($cache) < 900) { readfile($cache); exit; }
$ev = '';
foreach (ICAL_URLS as $u) {
  if (strpos($u, 'http') !== 0) continue;
  $c = curl_init($u);
  curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>1, CURLOPT_TIMEOUT=>10, CURLOPT_FOLLOWLOCATION=>1]);
  $r = curl_exec($c); curl_close($c);
  if ($r && preg_match_all('/BEGIN:VEVENT.*?END:VEVENT/s', $r, $m)) $ev .= implode("\r\n", $m[0])."\r\n";
}
if ($ev === '' && is_file($cache)) { readfile($cache); exit; }
$out = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\n".$ev."END:VCALENDAR";
file_put_contents($cache, $out);
echo $out;
