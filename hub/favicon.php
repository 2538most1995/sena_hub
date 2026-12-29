<?php
if (!defined('HUB_NO_SESSION')) {
    define('HUB_NO_SESSION', true);
}
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/favicon.php';
if (PHP_SAPI==='cli') return;
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: sandbox; default-src 'none'; style-src 'unsafe-inline'");

$sendFallbackSvg = static function (): void {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" width="40" height="40" role="img" aria-label="SENA Digital Hub"><rect width="40" height="40" rx="10" fill="#ede9fe"/><circle cx="20" cy="20" r="10" fill="none" stroke="#6d28d9" stroke-width="2"/><path d="M10 20h20M20 10a14 14 0 0 1 0 20M20 10a14 14 0 0 0 0 20" fill="none" stroke="#6d28d9" stroke-width="1.75" stroke-linecap="round"/></svg>';
    $etag = '"sena-hub-favicon-fallback-v1"';
    header('Cache-Control: public, max-age=86400');
    header('ETag: ' . $etag);
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
        http_response_code(304);
        exit;
    }
    header('Content-Type: image/svg+xml; charset=utf-8');
    echo $svg;
    exit;
};

header('Cache-Control: public, max-age=86400');
try {
    $id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
    if(!$id || $id<1) { $sendFallbackSvg(); }
    $stmt=db()->prepare('SELECT url FROM systems WHERE id=? AND active=1');$stmt->execute([$id]);$url=$stmt->fetchColumn();
    if(!$url || (settings()['system_icon_'.$id] ?? 'favicon')==='icon') { $sendFallbackSvg(); }
    $dir=__DIR__.'/config/favicon-cache'; $file=favicon_cache_file($url,$dir);
    $body=favicon_cached($file);
    if($body===null){
        // Cache is optional: hosting permissions must not stop icon retrieval.
        $lock=null;
        if(is_dir($dir) || @mkdir($dir,0700,true)) {
            $lock=@fopen($file.'.lock','c');
            if($lock && !flock($lock,LOCK_EX)) {fclose($lock);$lock=null;}
        }
        try {
            clearstatcache(true,$file); $body=favicon_cached($file);
            if($body===null){
                $body=favicon_discover($url);
                if($lock){
                    $temp=@tempnam($dir,'icon-');
                    if($temp!==false){if(@file_put_contents($temp,$body)!==false){@chmod($temp,0600);@rename($temp,$file);} if(is_file($temp))@unlink($temp);}
                }
            }
        } finally { if($lock){flock($lock,LOCK_UN);fclose($lock);} }
    }
    $mime=favicon_mime($body);
    if(!$mime){ $sendFallbackSvg(); }
    $etag='"'.hash('sha256',$body).'"';header('ETag: '.$etag);
    if(($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')===$etag){http_response_code(304);exit;}
    header('Content-Type: '.$mime);echo $body;
} catch(Throwable $error){error_log('SENA favicon unavailable: '.get_class($error));$sendFallbackSvg();}
