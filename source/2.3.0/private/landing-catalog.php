<?php
declare(strict_types=1);

const PAGE_TEMPLATES = ['classic' => '模板一 · 经典单品', 'dark_single' => '模板二 · 深色单品', 'catalog' => '模板三 · 深色产品展示'];
const CATALOG_SETTINGS = ['dark_single' => 'dark_single_template', 'catalog' => 'catalog_template'];
const CATALOG_ASSET_VERSION = '10';
const CATALOG_TICKER_LIMIT = 4;
const CATALOG_FULL_FIELDS = ['explore_text', 'footer_tagline', 'footer_notice', 'footer_text'];
const CATALOG_SINGLE_SECTIONS = ['ticker'];
const CATALOG_FIELDS = [
    'brand' => ['品牌名称', 60],
    'brand_caption' => ['品牌副标', 60],
    'badge' => ['顶部短标签', 60],
    'eyebrow' => ['首屏引导语', 100],
    'title' => ['首屏主标题', 200],
    'subtitle' => ['首屏渐变副标题', 200],
    'body' => ['首屏介绍', 3000],
    'highlights_text' => ['首屏卖点', 10000],
    'hero_badge' => ['主图角标', 80],
    'hero_caption' => ['图片卡标题', 100],
    'hero_note' => ['图片卡说明', 140],
    'hero_metric' => ['右侧标签', 80],
    'hero_value' => ['右侧标签内容', 140],
    'explore_text' => ['产品区跳转按钮', 100],
    'contact_text' => ['本模板 WhatsApp 按钮文案', 100],
    'footer_tagline' => ['页脚副标题', 100],
    'footer_notice' => ['本模板页脚声明', 600],
    'footer_text' => ['页脚文字', 200],
];

function catalog_fields(bool $single = false): array {
    return $single ? array_diff_key(CATALOG_FIELDS, array_flip(CATALOG_FULL_FIELDS)) : CATALOG_FIELDS;
}

function catalog_sections(bool $single = false): array {
    $sections = [
        'ticker' => ['顶部轮播条', '', CATALOG_TICKER_LIMIT, ['title'=>'滚动文案', 'label'=>'右侧标签']],
        'reports' => ['检测报告', 'Quality & test reports', 16, ['title'=>'报告名称', 'label'=>'检测结果或认证', 'detail'=>'机构、批次或说明', 'meta'=>'右下角数据', 'image'=>'报告图片', 'alt'=>'图片替代文字']],
        'products' => ['产品列表', 'Product range', 16, ['title'=>'产品名称', 'label'=>'产品规格', 'price'=>'价格', 'badge'=>'图片左上角标签', 'meta'=>'图片右下角标签', 'detail'=>'产品介绍', 'image'=>'产品图片', 'alt'=>'图片替代文字']],
        'reviews' => ['客户反馈', 'Customer feedback', 16, ['title'=>'客户名称或署名', 'label'=>'来源', 'detail'=>'反馈文字', 'meta'=>'右下角标签', 'image'=>'反馈图片', 'alt'=>'图片替代文字']],
        'assurances' => ['反馈区下方说明', '', 2, ['title'=>'说明标题', 'label'=>'右侧标签', 'detail'=>'说明内容']],
        'payments' => ['付款方式', 'Accepted payment methods', 10, ['title'=>'方式名称', 'label'=>'方式副标题', 'badge'=>'右侧标签', 'tags'=>'支持方式（每行一项）', 'detail'=>'说明']],
        'payment_notes' => ['付款区底部提示', '', 6, ['title'=>'提示标题', 'detail'=>'提示说明']],
    ];
    return $single ? array_intersect_key($sections, array_flip(CATALOG_SINGLE_SECTIONS)) : $sections;
}

function catalog_section_fields(string $key): array {
    $fields = ['title'=>'模块标题', 'intro'=>'模块介绍', 'eyebrow'=>'模块引导语'];
    return match ($key) {
        'reports', 'reviews' => $fields + ['hint'=>'横滑提示', 'badge'=>'模块右侧标签'],
        'products' => $fields + ['hint'=>'横滑提示', 'badge'=>'模块右侧标签', 'count_label'=>'右侧数量文案'],
        'payments' => $fields,
        default => [],
    };
}

function catalog_card_field_limit(string $field): int {
    return match ($field) { 'alt'=>240, 'detail','tags'=>600, default=>120 };
}

function catalog_defaults(array $settings): array {
    $catalog = array_replace(array_fill_keys(array_keys(CATALOG_FIELDS), ''), [
        'brand' => $settings['site_name'],
        'brand_caption' => 'Landing Page',
        'title' => $settings['title'],
        'body' => $settings['body'],
        'logo_image' => '',
        'hero_image' => $settings['images'][0] ?? '',
        'explore_text' => 'Explore products',
        'footer_text' => $settings['footer_text'],
        'sections' => [],
    ]);
    foreach (catalog_sections() as $key => [, $title]) {
        $catalog['sections'][$key] = ['title'=>$title, 'intro'=>'', 'eyebrow'=>'', 'hint'=>'', 'badge'=>'', 'count_label'=>'', 'cards'=>[]];
    }
    $catalog['sections']['ticker']['cards'] = [
        ['title'=>'Request the latest product catalog on WhatsApp', 'label'=>'Product catalog'],
        ['title'=>'Ask about specifications and product availability', 'label'=>'Product information'],
        ['title'=>'Contact our team for bulk orders and lead times', 'label'=>'Wholesale inquiries'],
    ];
    $catalog['sections']['reports']['hint'] = 'Swipe to inspect reports';
    $catalog['sections']['products']['hint'] = 'Swipe to explore products';
    $catalog['sections']['reviews']['hint'] = 'Swipe to see customer feedback';
    return $catalog;
}

function catalog_as_single(array $catalog): array {
    $catalog = array_diff_key($catalog, array_flip(CATALOG_FULL_FIELDS));
    $catalog['sections'] = array_intersect_key($catalog['sections'], array_flip(CATALOG_SINGLE_SECTIONS));
    return $catalog;
}

function catalog_initial(array $settings, string $template): array {
    return $template === 'dark_single'
        ? catalog_as_single($settings['catalog_template'] ?? catalog_defaults($settings))
        : catalog_defaults($settings);
}

function catalog_merge_brand(array $content): array {
    $headerBrand = $content['header_brand'] ?? '';
    if (is_string($headerBrand) && trim($headerBrand) !== '') {
        $content['brand'] = trim($headerBrand);
    }
    unset($content['header_brand'], $content['header_mark']);
    return $content;
}

function catalog_merge_highlights(array $content): array {
    $legacy = $content['sections']['highlights'] ?? null;
    if (is_array($legacy) && !array_key_exists('highlights_text', $content)) {
        $intro = $legacy['intro'] ?? '';
        $lines = is_string($intro) ? [$intro] : [];
        $cards = $legacy['cards'] ?? [];
        foreach (is_array($cards) ? $cards : [] as $card) {
            $parts = array_filter([$card['title'] ?? '', $card['detail'] ?? ''],
                static fn(mixed $part): bool => is_string($part) && $part !== '');
            $lines[] = implode(' · ', $parts);
        }
        $lines = array_map(static fn(string $line): string => trim(preg_replace('/\R/u', ' ', $line)), $lines);
        $content['highlights_text'] = implode("\n", array_filter($lines, 'strlen'));
    }
    unset($content['sections']['highlights']);
    return $content;
}

function catalog_with_defaults(array $content, array $settings, bool $single = false): array {
    $defaults = catalog_defaults($settings);
    $content = catalog_merge_highlights($content);
    unset($content['hero_alt']);
    $catalog = array_replace($defaults, catalog_merge_brand($content));
    foreach (catalog_sections($single) as $key => [, , , $fields]) {
        $section = array_replace($defaults['sections'][$key], $content['sections'][$key] ?? []);
        $section['cards'] = array_map(static fn(array $card): array =>
            array_replace(array_fill_keys(array_keys($fields), ''), $card), $section['cards']);
        $catalog['sections'][$key] = $section;
    }
    return $single ? catalog_as_single($catalog) : $catalog;
}

function catalog_example(array $settings, array $assets): array {
    $sample = catalog_defaults($settings);
    $sample = array_replace($sample, [
        'badge'=>'B2B Supply', 'eyebrow'=>'Direct supplier • Product information',
        'subtitle'=>'Product information • Bulk orders • Direct inquiries',
        'hero_badge'=>'Product showcase', 'hero_caption'=>'Product information', 'hero_note'=>'Check availability with sales',
        'hero_metric'=>'Orders', 'hero_value'=>'Wholesale inquiries', 'footer_tagline'=>'Product catalog and inquiries',
    ]);
    $images = array_values(array_unique(array_merge($settings['images'], $assets)));
    $sample['highlights_text'] = "Product specifications\nBulk orders\nDelivery information";
    $sample['sections']['reports']['eyebrow'] = 'Product documentation';
    $sample['sections']['reports']['cards'] = [
        ['title'=>'Specification sheet', 'label'=>'Example', 'detail'=>'Materials and dimensions', 'meta'=>'PDF available on request'],
        ['title'=>'Batch documentation', 'label'=>'Example', 'detail'=>'Ask about current batches'],
    ];
    $sample['sections']['products']['eyebrow'] = 'Product lineup';
    $sample['sections']['products']['cards'] = [
        ['title'=>'Product example A', 'image'=>$images[0] ?? '', 'badge'=>'Featured', 'label'=>'Standard specification', 'detail'=>'Ask our sales team for pricing and availability.'],
        ['title'=>'Product example B', 'image'=>$images[1] ?? ($images[0] ?? ''), 'label'=>'Alternate specification', 'detail'=>'Request the latest details before ordering.'],
    ];
    $sample['sections']['reviews']['eyebrow'] = 'Buyer experiences';
    $sample['sections']['reviews']['cards'] = [
        ['title'=>'Feedback card example', 'label'=>'Example', 'detail'=>'Use this space for feedback you have permission to publish.'],
        ['title'=>'Delivery feedback example', 'label'=>'Example', 'detail'=>'Add a photo or a note from a customer.'],
    ];
    $sample['sections']['assurances']['cards'] = [
        ['title'=>'Shipping information', 'detail'=>'Contact sales for lead times and delivery options.'],
        ['title'=>'Customer service', 'detail'=>'Get help with your inquiry and order.'],
    ];
    $sample['sections']['payments']['eyebrow'] = 'Settlement information';
    $sample['sections']['payments']['cards'] = [
        ['title'=>'Bank transfer', 'label'=>'Business orders', 'tags'=>"T/T\nSWIFT", 'detail'=>'Confirm payment details with the supplier.'],
        ['title'=>'Other payment options', 'label'=>'By arrangement', 'detail'=>'Ask which options are accepted for your order.'],
    ];
    $sample['sections']['payment_notes']['cards'] = [
        ['title'=>'Order documentation', 'detail'=>'Request an invoice'], ['title'=>'Shipping options', 'detail'=>'Ask about delivery'],
    ];
    return catalog_with_defaults($sample, $settings);
}

function catalog_image(mixed $image, array $assets): string {
    if ($image === '') { return ''; }
    if (!is_string($image) || !in_array($image, $assets, true)
        || !preg_match('~^/(?:hero\.webp|uploads/[a-f0-9]{32}\.(?:jpg|png|gif|webp))$~D', $image)) {
        throw new ApiError('展示模板引用了图片库中不存在的图片，请重新选择。');
    }
    return $image;
}

function validate_catalog(mixed $input, array $assets, bool $preview = false, bool $single = false): array {
    if (!is_array($input) || !is_array($input['sections'] ?? null)) {
        throw new ApiError('展示模板内容格式不正确。');
    }
    $input = catalog_merge_brand($input);
    $input = catalog_merge_highlights($input);
    $catalog = [];
    foreach (catalog_fields($single) as $key => [, $max]) {
        $min = !$preview && in_array($key, ['brand','title'], true) ? 1 : 0;
        $input[$key] ??= '';
        $catalog[$key] = text_field($input, $key, $min, $max);
    }
    foreach (['logo_image','hero_image'] as $key) {
        $catalog[$key] = catalog_image($input[$key] ?? null, $assets);
    }
    foreach (catalog_sections($single) as $key => [$label, , $limit, $fields]) {
        $section = $input['sections'][$key] ?? ['cards'=>[]];
        $cards = is_array($section) ? ($section['cards'] ?? null) : null;
        if (!is_array($cards) || !array_is_list($cards) || count($cards) > $limit) {
            throw new ApiError($label . '最多可配置 ' . $limit . ' 项。');
        }
        $cleanCards = [];
        foreach ($cards as $card) {
            if (!is_array($card)) { throw new ApiError('卡片格式不正确。'); }
            $clean = [];
            foreach ($fields as $field => $_) {
                $card[$field] ??= '';
                $clean[$field] = $field === 'image'
                    ? catalog_image($card[$field] ?? null, $assets)
                    : text_field($card, $field, 0, catalog_card_field_limit($field));
            }
            if (array_filter($clean, static fn(string $value): bool => $value !== '')) { $cleanCards[] = $clean; }
        }
        $cleanSection = ['cards'=>$cleanCards];
        foreach (['title','intro','eyebrow','hint','badge','count_label'] as $field) {
            $section[$field] ??= '';
            $cleanSection[$field] = text_field($section, $field, 0, $field === 'intro' ? 600 : 120);
        }
        $catalog['sections'][$key] = $cleanSection;
    }
    return $catalog;
}

function catalog_uses_image(?array $catalog, string $path): bool {
    if ($catalog === null) { return false; }
    if ($path === $catalog['hero_image'] || $path === $catalog['logo_image']) { return true; }
    foreach ($catalog['sections'] as $section) {
        foreach ($section['cards'] as $card) {
            if (($card['image'] ?? '') === $path) { return true; }
        }
    }
    return false;
}

require_once __DIR__ . '/landing-catalog-view.php';
