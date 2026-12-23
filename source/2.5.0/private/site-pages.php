<?php
declare(strict_types=1);

const PAGE_ASSET_VERSION = '15';

function site_page_id(array $state, mixed $value): ?string {
    if ($value === null) { return null; }
    if (!is_string($value) || !preg_match('/^p[a-f0-9]{16}$/D', $value) || !isset($state['pages'][$value])) {
        throw new ApiError('页面不存在。', 404);
    }
    return $value;
}

function site_page_url(string $path, ?string $page): string {
    if ($page === null) { return $path; }
    $id = rawurlencode($page);
    return match ($path) {
        '/' => '/page/' . $id,
        '/contact.php' => '/page/' . $id . '/contact',
        default => $path . '?page=' . $id,
    };
}

function site_public_page_route(string $path): ?array {
    if (!preg_match('~^/page/(p[a-f0-9]{16})(/contact)?/?$~D', $path, $match)) { return null; }
    return ['id'=>$match[1], 'contact'=>isset($match[2]) && $match[2] !== ''];
}

function site_public_page_id(array $state, bool $contact = false): ?string {
    $path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $route = site_public_page_route($path);
    if ($route !== null && $route['contact'] === $contact) { return site_page_id($state, $route['id']); }
    if (str_starts_with($path, '/page/')) { throw new ApiError('页面不存在。', 404); }
    return site_page_id($state, $_GET['page'] ?? null);
}

function site_page_name(array $state, ?string $page): string {
    return $page === null ? '首页' : $state['pages'][$page]['name'];
}

function site_shared_settings(array $settings): array {
    return array_intersect_key($settings, ['site_name'=>true, 'head_code'=>true] + pixel_defaults());
}

function site_page_content(array $settings): array {
    return array_diff_key($settings, site_shared_settings($settings), ['display_mode'=>true, 'landing'=>true, 'sample_lead_title'=>true]);
}

function site_page_settings(array $state, ?string $page): array {
    $settings = $page === null ? $state['settings'] : site_shared_settings($state['settings']) + $state['pages'][$page]['settings'];
    $settings['sample_lead_button_text'] ??= $settings['sample_lead_title'] ?? SAMPLE_LEAD_DEFAULTS['sample_lead_button_text'];
    unset($settings['sample_lead_title']);
    $settings += SAMPLE_LEAD_DEFAULTS;
    $settings['header_videos'] = array_replace(HEADER_VIDEO_DEFAULTS,
        array_intersect_key($settings['header_videos'] ?? [], HEADER_VIDEO_DEFAULTS));
    foreach (CATALOG_SETTINGS as $template => $key) {
        if (is_array($settings[$key] ?? null)) {
            if ($page !== null) {
                $settings[$key] = catalog_with_defaults($settings[$key], $settings, $template === 'dark_single');
            }
            $tickerCards = $settings[$key]['sections']['ticker']['cards'];
            $settings[$key]['sections']['ticker']['cards'] = array_slice($tickerCards, 0, CATALOG_TICKER_LIMIT);
        }
    }
    return $settings;
}

function site_page_sequence(array $pages): int {
    $sequence = count($pages);
    foreach ($pages as $page) {
        if (preg_match('/^页面([1-9][0-9]{0,8})$/uD', $page['name'], $match)) {
            $sequence = max($sequence, (int)$match[1]);
        }
    }
    return $sequence;
}

function site_new_page(array &$state): string {
    do { $page = 'p' . bin2hex(random_bytes(8)); } while (isset($state['pages'][$page]));
    $settings = array_replace(site_page_content($state['settings']), [
        'numbers'=>[], 'message'=>'', 'button_id'=>'', 'button_class'=>'', 'button_text'=>'Contact us on WhatsApp',
        'header_videos'=>HEADER_VIDEO_DEFAULTS,
    ] + SAMPLE_LEAD_DEFAULTS);
    foreach (CATALOG_SETTINGS as $key) {
        if (is_array($settings[$key])) { $settings[$key]['contact_text'] = ''; }
    }
    $usedNames = array_column($state['pages'], 'name');
    do { $name = '页面' . ++$state['page_sequence']; } while (in_array($name, $usedNames, true));
    $state['pages'][$page] = ['name'=>$name, 'settings'=>$settings, 'wa_next_index'=>0];
    return $page;
}

function site_page_summary(array $state, ?string $page): array {
    return ['id'=>$page, 'name'=>site_page_name($state, $page),
        'url'=>site_page_url('/', $page), 'admin_url'=>site_page_url('/admin/', $page)];
}

function site_page_settings_use_image(array $settings, string $path): bool {
    if (str_contains($settings['product_details'], 'src="' . $path . '"')) { return true; }
    foreach (CATALOG_SETTINGS as $key) {
        if (catalog_uses_image($settings[$key] ?? null, $path)) { return true; }
    }
    return false;
}
