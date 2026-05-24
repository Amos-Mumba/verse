<?php
/**
 * Verse · Media Classification — unique functions only.
 * detect_audio_type(), audio_type_label(), poem_thumb(), poem_thumb_img()
 * all live in helpers.php. This file handles URL classification and embed building.
 */

/**
 * Classify any URL into a typed result.
 * Returns: ['type' => string, 'url' => string, 'embed' => string]
 * Types: file_image | file_audio | soundcloud | youtube | direct_url | invalid | none
 */
function classify_media_url(string $raw): array {
    $url = trim($raw);
    if ($url === '') return ['type'=>'none','url'=>'','embed'=>''];
    if (!filter_var($url, FILTER_VALIDATE_URL)) return ['type'=>'invalid','url'=>$url,'embed'=>''];
    $parts = parse_url($url);
    if (!$parts || empty($parts['scheme']) || empty($parts['host'])) return ['type'=>'invalid','url'=>$url,'embed'=>''];
    if (!in_array(strtolower($parts['scheme']), ['http','https'])) return ['type'=>'invalid','url'=>$url,'embed'=>''];
    $host = strtolower($parts['host']);
    $path = strtolower($parts['path'] ?? '');
    // Block private/loopback (SSRF guard)
    if (in_array($host, ['localhost','127.0.0.1','::1','0.0.0.0'])) return ['type'=>'invalid','url'=>$url,'embed'=>''];
    if (preg_match('/^10\.|^172\.(1[6-9]|2\d|3[01])\.|^192\.168\./', $host)) return ['type'=>'invalid','url'=>$url,'embed'=>''];
    // Provider detection
    if (str_contains($host,'youtube.com') || str_contains($host,'youtu.be'))
        return ['type'=>'youtube','url'=>$url,'embed'=>make_youtube_embed($url)];
    if (str_contains($host,'soundcloud.com'))
        return ['type'=>'soundcloud','url'=>$url,'embed'=>make_soundcloud_embed($url)];
    // File extension detection
    foreach (['.mp3','.wav','.ogg','.m4a','.flac','.aac'] as $ext)
        if (str_ends_with($path,$ext)) return ['type'=>'file_audio','url'=>$url,'embed'=>''];
    foreach (['.jpg','.jpeg','.png','.webp','.gif','.avif'] as $ext)
        if (str_ends_with($path,$ext)) return ['type'=>'file_image','url'=>$url,'embed'=>''];
    return ['type'=>'direct_url','url'=>$url,'embed'=>''];
}

function classify_audio_url(string $raw): array {
    $info = classify_media_url($raw);
    return in_array($info['type'], ['file_audio','soundcloud','youtube','none'])
        ? $info
        : ['type'=>'invalid','url'=>$raw,'embed'=>''];
}

function classify_image_url(string $raw): array {
    $info = classify_media_url($raw);
    return in_array($info['type'], ['file_image','direct_url','none'])
        ? $info
        : ['type'=>'invalid','url'=>$raw,'embed'=>''];
}

function make_youtube_embed(string $url): string {
    preg_match('/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $m);
    $id = $m[1] ?? ''; if (!$id) return '';
    return "https://www.youtube.com/embed/{$id}?enablejsapi=1&autoplay=0&rel=0";
}

function make_soundcloud_embed(string $url): string {
    $enc = rawurlencode($url);
    return "https://w.soundcloud.com/player/?url={$enc}&auto_play=false&visual=false&buying=false&sharing=false&download=false&show_playcount=false&color=%23aaaaaa";
}

/**
 * Returns a gradient-only background style string (no inline image URL).
 * Always safe — never leaves a blank container.
 * To show a real image, add data-bg-src="URL" and let JS apply it.
 */
function bg_image_style(string $url, string $fallback_gradient = ''): string {
    if ($fallback_gradient === '') $fallback_gradient = 'linear-gradient(135deg,#e8e3da,#bbbbbb)';
    return "background:{$fallback_gradient}";
}

/**
 * Render an <img> tag with onerror fallback. Never shows a broken image.
 */
function img_with_fallback(string $src, string $alt = '', string $class = '', string $style = '', string $fallback = ''): string {
    if ($fallback === '') $fallback = url('assets/img/avatar.svg');
    $src   = e($src); $alt = e($alt);
    $cls   = $class ? ' class="'.e($class).'"' : '';
    $sty   = $style ? ' style="'.e($style).'"' : '';
    return "<img src=\"{$src}\" alt=\"{$alt}\"{$cls}{$sty} onerror=\"this.onerror=null;this.src='{$fallback}'\" loading=\"lazy\">";
}

/**
 * Validate an image URL. Returns the URL if safe, or '__google_redirect__' for
 * Google redirect links, or '' for empty/invalid.
 * NOTE: validate_image_url() is the primary entry point — defined in helpers.php.
 * This is a legacy alias kept for any direct callers in views.
 */
function safe_image_url(string $url): string {
    return validate_image_url($url);
}
