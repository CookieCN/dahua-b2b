<?php
declare(strict_types=1);

const SAMPLE_LEAD_ASSET_VERSION = '5';
const SAMPLE_LEAD_PAGE_SIZE = 50;
const SAMPLE_LEAD_DEFAULTS = [
    'sample_lead_enabled'=>false, 'sample_lead_popup'=>true,
    'sample_lead_button_text'=>'Get Free Sample',
];

function sample_lead_directory(?string $page): string {
    return DATA_DIR . '/sample-leads/' . ($page ?? 'homepage');
}

function sample_lead_submit(): never {
    header('Cache-Control: no-store, private, max-age=0');
    header('X-Content-Type-Options: nosniff');
    try {
        if (!analytics_same_origin()) { throw new ApiError('Please submit from this page.', 403); }
        $contentType = explode(';', (string)($_SERVER['CONTENT_TYPE'] ?? ''), 2)[0];
        if (strtolower(trim($contentType)) !== 'application/json') {
            throw new ApiError('Unsupported request format.', 415);
        }
        $body = file_get_contents('php://input', false, null, 0, 32769);
        if ($body === false || strlen($body) > 32768) { throw new ApiError('The request is too large.', 413); }
        $input = json_decode($body, true, 8);
        $id = $input['request_id'] ?? null;
        if (!is_array($input) || !is_string($id) || !preg_match('/^[a-f0-9]{32}$/D', $id)) {
            throw new ApiError('Invalid submission. Reload the page and try again.', 400);
        }
        $lead = [];
        foreach (['name'=>100, 'phone'=>50, 'email'=>254, 'message'=>2000] as $field=>$limit) {
            try { $lead[$field] = text_field($input, $field, 1, $limit); }
            catch (ApiError) { throw new ApiError("Enter a valid $field (up to $limit characters)."); }
            if (preg_match($field === 'message' ? '/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/' : '/[\x00-\x1f\x7f]/', $lead[$field])) {
                throw new ApiError("Enter a valid $field.");
            }
        }
        if (!filter_var($lead['email'], FILTER_VALIDATE_EMAIL)) { throw new ApiError('Enter a valid email address.'); }
        if (preg_match_all('/[0-9]/', $lead['phone']) < 5) { throw new ApiError('Enter a valid phone number.'); }
        if (($input['company_website'] ?? '') !== '') { json_out(['ok'=>true], 201); }
        $lock = fopen(DATA_DIR . '/state.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) { throw new RuntimeException('Cannot lock sample submission.'); }
        try {
            $state = read_state();
            $page = site_public_page_id($state);
            $settings = site_page_settings($state, $page);
            if (!$settings['sample_lead_enabled'] || !$settings['sample_lead_popup']) {
                throw new ApiError('Sample requests are currently unavailable.', 404);
            }
            $directory = sample_lead_directory($page);
            $destination = $directory . '/' . $id . '.php';
            if (is_file($destination)) {
                $existing = sample_lead_read($destination);
                if (array_intersect_key($existing, $lead) !== $lead) {
                    throw new ApiError('Start a new submission and try again.', 409);
                }
            } else {
                if (!is_dir($directory) && !mkdir($directory, 0700, true)) {
                    throw new RuntimeException('Cannot create sample submission directory.');
                }
                $temp = tempnam($directory, 'pending-');
                if ($temp === false) { throw new RuntimeException('Cannot create sample submission file.'); }
                try {
                    $bytes = PREFIX . json_encode($lead + ['submitted_at'=>gmdate('c')], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                    if (file_put_contents($temp, $bytes) !== strlen($bytes) || !chmod($temp, 0600) || !rename($temp, $destination)) {
                        throw new RuntimeException('Cannot save sample submission.');
                    }
                } finally { if (is_file($temp)) { unlink($temp); } }
            }
        } finally { flock($lock, LOCK_UN); fclose($lock); }
        json_out(['ok'=>true], 201);
    } catch (ApiError $error) {
        json_out(['error'=>$error->status === 404 ? 'Sample requests are currently unavailable.' : $error->getMessage()], $error->status);
    } catch (Throwable $error) {
        error_log('Sample submission failed: ' . $error->getMessage());
        json_out(['error'=>'We could not save your request. Please try again.'], 503);
    }
}

function sample_lead_read(string $file): array {
    $raw = file_get_contents($file);
    if (!is_string($raw) || !str_starts_with($raw, PREFIX)) { throw new RuntimeException('Invalid sample submission file.'); }
    return json_decode(substr($raw, strlen(PREFIX)), true, 8, JSON_THROW_ON_ERROR);
}

function sample_lead_list(?string $page, int $number): array {
    $files = glob(sample_lead_directory($page) . '/*.php');
    if ($files === false) { throw new RuntimeException('Cannot list sample submissions.'); }
    $modified = [];
    foreach ($files as $file) {
        $time = filemtime($file);
        if ($time === false) { throw new RuntimeException('Cannot read sample submission time.'); }
        $modified[$file] = $time;
    }
    arsort($modified, SORT_NUMERIC);
    $total = count($modified);
    $number = max(1, min($number, (int)ceil($total / SAMPLE_LEAD_PAGE_SIZE)));
    $visible = array_slice(array_keys($modified), ($number - 1) * SAMPLE_LEAD_PAGE_SIZE, SAMPLE_LEAD_PAGE_SIZE);
    return ['leads'=>array_map('sample_lead_read', $visible), 'page'=>$number, 'total'=>$total, 'page_size'=>SAMPLE_LEAD_PAGE_SIZE];
}
