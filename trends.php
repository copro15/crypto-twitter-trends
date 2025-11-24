<?php
header("Content-Type: application/json");

// Read Bearer token from environment (Render will set it)
$bearer_token = getenv("TWITTER_BEARER_TOKEN");

// Tickers to check
$tickers = array('BTC','ETH','SOL','BNB','XRP','DOGE','SHIB','PEPE','ADA','AVAX','MATIC');

function mockData($tickers) {
    $r = array();
    foreach($tickers as $t) $r[] = array('ticker'=>$t,'tweets'=>rand(100,5000));
    return $r;
}

if (!$bearer_token) {
    echo json_encode(array('mock'=>true,'results'=>mockData($tickers)));
    exit;
}

$results = array();
foreach ($tickers as $t) {
    $query = urlencode('$'.$t.' -is:retweet');
    $url = "https://api.twitter.com/2/tweets/search/recent?query={$query}&max_results=100";

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Authorization: Bearer '.$bearer_token));
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    $resp = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        $results[] = array('ticker'=>$t,'tweets'=>0,'error'=>$err);
        continue;
    }

    $json = json_decode($resp, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $results[] = array('ticker'=>$t,'tweets'=>0,'error'=>'invalid_json');
        continue;
    }

    $count = 0;
    if (isset($json['meta']['result_count'])) $count = intval($json['meta']['result_count']);
    elseif (isset($json['data']) && is_array($json['data'])) $count = count($json['data']);

    $results[] = array('ticker'=>$t,'tweets'=>$count);
}

// sort desc
usort($results, function($a,$b){ return $b['tweets'] - $a['tweets']; });

echo json_encode(array('mock'=>false,'results'=>$results));
