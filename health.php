<?php
/** Public liveness with an optional validated release SHA. No private configuration or state. */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$release=getenv('RENDER_GIT_COMMIT');
if(is_string($release)&&preg_match('/\A[a-f0-9]{40}\z/',$release))header('X-PropertyLink-Release: '.$release);
if(!in_array($_SERVER['REQUEST_METHOD']??'GET',['GET','HEAD'],true)){
    http_response_code(405);header('Allow: GET, HEAD');echo '{"status":"unavailable"}';exit;
}
if(($_SERVER['REQUEST_METHOD']??'GET')!=='HEAD')echo '{"status":"ok"}';
