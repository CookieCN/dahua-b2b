<?php
declare(strict_types=1);

const HEADER_VIDEO_DEFAULTS = ['classic'=>'', 'dark_single'=>'', 'catalog'=>''];
const HEADER_VIDEO_MAX_BYTES = 50 * 1024 * 1024;
const HEADER_VIDEO_LIBRARY_BYTES = 250 * 1024 * 1024;

function header_video_upload_limit(): int {
    $upload = ini_parse_quantity((string)ini_get('upload_max_filesize'));
    $post = ini_parse_quantity((string)ini_get('post_max_size'));
    return min(HEADER_VIDEO_MAX_BYTES, $upload > 0 ? $upload : HEADER_VIDEO_MAX_BYTES,
        $post > 0 ? max(0, $post - 65536) : HEADER_VIDEO_MAX_BYTES);
}

function managed_header_video_file(string $path): ?string {
    if (!preg_match('~^/uploads/videos/[a-f0-9]{32}\.(?:mp4|webm)$~D', $path)) { throw new ApiError('视频路径不正确。'); }
    $directory = PUBLIC_DIR . '/uploads/videos';
    $file = PUBLIC_DIR . $path;
    if (is_link(PUBLIC_DIR . '/uploads') || is_link($directory) || is_link($file)) { throw new ApiError('视频路径不正确。'); }
    $resolved = realpath($file);
    if ($resolved === false) { return null; }
    if (!is_file($resolved) || dirname($resolved) !== realpath($directory)) { throw new ApiError('视频路径不正确。'); }
    return $resolved;
}

function validate_header_video(mixed $path, array $assets): string {
    if ($path === '') { return ''; }
    if (!is_string($path) || !isset($assets[$path]) || managed_header_video_file($path) === null) {
        throw new ApiError('所选头部视频已不存在，请重新上传或选择。');
    }
    return $path;
}

function store_header_video(array &$state, array $upload): array {
    $size = $upload['size'] ?? 0;
    $temp = $upload['tmp_name'] ?? null;
    if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($temp) || !is_uploaded_file($temp)
        || !is_int($size) || $size < 1 || $size > header_video_upload_limit()) {
        throw new ApiError('视频上传失败，请检查文件大小和主机上传限制。');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temp);
    $types = ['video/mp4'=>'mp4', 'video/webm'=>'webm'];
    if (!isset($types[$mime])) { throw new ApiError('请选择真实的 MP4 或 WebM 视频。'); }
    $extension = $types[$mime];
    $path = '/uploads/videos/' . bin2hex(random_bytes(16)) . '.' . $extension;
    if (managed_header_video_file($path) !== null) { throw new RuntimeException('Video filename collision.'); }
    $directory = PUBLIC_DIR . '/uploads/videos';
    if (!is_dir($directory) && !mkdir($directory, 0755)) { throw new RuntimeException('Cannot create video directory.'); }
    $used = 0;
    foreach (glob($directory . '/*') ?: [] as $file) {
        if (is_file($file) && !is_link($file)) { $used += (int)filesize($file); }
    }
    if ($used + $size > HEADER_VIDEO_LIBRARY_BYTES) { throw new ApiError('视频库已达 250MB，请删除未使用的视频。'); }
    $name = basename(str_replace('\\', '/', (string)($upload['name'] ?? '')));
    $name = trim((string)preg_replace('/[\x00-\x1f\x7f]/', '', $name));
    preg_match('/^.{1,120}/u', $name, $match);
    $asset = ['name'=>$match[0] ?? '视频.' . $extension, 'bytes'=>$size];
    if (!move_uploaded_file($temp, PUBLIC_DIR . $path)) { throw new RuntimeException('Cannot store uploaded video.'); }
    if (!chmod(PUBLIC_DIR . $path, 0644)) {
        unlink(PUBLIC_DIR . $path);
        throw new RuntimeException('Cannot set uploaded video permissions.');
    }
    $state['video_assets'][$path] = $asset;
    return ['path'=>$path, 'asset'=>$asset];
}

function render_header_video(string $source, string $class = 'header-video', bool $autoplay = true): void {
    ?>
    <video class="<?= esc($class) ?>" muted playsinline preload="metadata" src="<?= esc($source . '#t=0.001') ?>"
           <?= $autoplay ? 'autoplay data-reveal-controls tabindex="0" aria-label="Product video. Press Enter or Space to show playback controls."' : 'controls aria-label="Product video"' ?>></video>
    <?php
}
