<?php
declare(strict_types=1);
require_once __DIR__ . '/sample-lead-view.php';

function catalog_icon(string $name): void {
    ?><span class="catalog-icon" aria-hidden="true"><?= esc($name) ?></span><?php
}

function catalog_marquee(array $items): void {
    if (!$items) { return; }
    ?>
    <div class="catalog-marquee" tabindex="0" role="region" aria-label="Announcements">
      <div class="catalog-marquee-track">
        <?php for ($copy = 0; $copy < 2; $copy++): ?>
        <ul class="catalog-marquee-set" <?= $copy ? 'aria-hidden="true"' : '' ?>>
          <?php foreach ($items as $item): ?>
          <li class="catalog-marquee-item">
            <?php catalog_icon('bolt'); ?>
            <?php if ($item['title'] !== ''): ?><span><?= esc($item['title']) ?></span><?php endif; ?>
            <?php if ($item['label'] !== ''): ?><span class="catalog-marquee-label"><?= esc($item['label']) ?></span><?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endfor; ?>
      </div>
    </div>
    <?php
}

function catalog_hero(array $catalog, bool $single, string $video, bool $preview): void {
    $highlights = array_values(array_filter(array_map('trim', preg_split('/\R/u', $catalog['highlights_text'])), 'strlen'));
    ?>
    <section class="catalog-hero">
      <?php if ($catalog['eyebrow'] !== ''): ?>
      <p class="catalog-hero-eyebrow"><span></span><?= esc($catalog['eyebrow']) ?></p>
      <?php endif; ?>
      <?php if ($catalog['title'] !== '' || $catalog['subtitle'] !== ''): ?>
      <h1><?= esc($catalog['title']) ?><?php if ($catalog['subtitle'] !== ''): ?><?php if ($catalog['title'] !== ''): ?><br><?php endif; ?><span class="catalog-hero-subtitle"><?= esc($catalog['subtitle']) ?></span><?php endif; ?></h1>
      <?php endif; ?>
      <?php if ($catalog['body'] !== ''): ?><p class="catalog-hero-intro"><?= esc($catalog['body']) ?></p><?php endif; ?>
      <?php if ($highlights): ?>
      <div class="catalog-highlights">
        <ul><?php foreach ($highlights as $index => $item): ?>
          <?php if ($index > 0): ?><li aria-hidden="true">•</li><?php endif; ?>
          <li><?= esc($item) ?></li>
        <?php endforeach; ?></ul>
      </div>
      <?php endif; ?>
      <?php if ($catalog['hero_image'] !== '' || $video !== ''): ?>
      <figure class="catalog-hero-card">
        <?php if ($catalog['hero_badge'] !== ''): ?><span class="catalog-hero-badge"><?php catalog_icon('verified'); ?><?= esc($catalog['hero_badge']) ?></span><?php endif; ?>
        <?php if ($video !== ''): ?>
        <?php render_header_video($video, autoplay: !$preview); ?>
        <?php else: ?>
        <img src="<?= esc($catalog['hero_image']) ?>" alt="<?= esc($catalog['hero_caption'] !== '' ? $catalog['hero_caption'] : $catalog['title']) ?>" fetchpriority="high">
        <?php endif; ?>
        <?php if ($catalog['hero_caption'] !== '' || $catalog['hero_note'] !== '' || $catalog['hero_metric'] !== '' || $catalog['hero_value'] !== ''): ?>
        <figcaption>
          <div><strong><?= esc($catalog['hero_caption']) ?></strong><small><?= esc($catalog['hero_note']) ?></small></div>
          <div><span><?= esc($catalog['hero_metric']) ?></span><b><?= esc($catalog['hero_value']) ?></b></div>
        </figcaption>
        <?php endif; ?>
      </figure>
      <?php endif; ?>
      <?php if (!$single && $catalog['sections']['products']['cards'] && $catalog['explore_text'] !== ''): ?>
      <a class="catalog-explore" href="#catalog-products"><?php catalog_icon('expand_more'); ?><?= esc($catalog['explore_text']) ?></a>
      <?php endif; ?>
    </section>
    <?php
}

function catalog_section_heading(array $section, string $icon = ''): void {
    if ($section['eyebrow'] !== ''): ?>
    <p class="catalog-section-eyebrow"><?php if ($icon !== '') { catalog_icon($icon); } ?><?= esc($section['eyebrow']) ?></p>
    <?php endif;
    if ($section['title'] !== ''): ?><h2><?= esc($section['title']) ?></h2><?php endif;
    if ($section['intro'] !== ''): ?><p class="catalog-section-intro"><?= esc($section['intro']) ?></p><?php endif;
}

function catalog_card(array $card, string $key, string $sectionTitle): void {
    $alt = $card['alt'] ?: ($card['title'] ?: $sectionTitle);
    if ($key === 'products'): ?>
    <li class="catalog-card catalog-product-card">
      <?php if ($card['badge'] !== ''): ?><span class="catalog-product-badge"><?= esc($card['badge']) ?></span><?php endif; ?>
      <?php if ($card['image'] !== ''): ?>
      <div class="catalog-product-media">
        <img src="<?= esc($card['image']) ?>" alt="<?= esc($alt) ?>" loading="lazy">
        <?php if ($card['meta'] !== ''): ?><span><?= esc($card['meta']) ?></span><?php endif; ?>
      </div>
      <?php endif; ?>
      <div class="catalog-product-heading">
        <div>
          <?php if ($card['title'] !== ''): ?><h3><?= esc($card['title']) ?></h3><?php endif; ?>
          <?php if ($card['label'] !== ''): ?><span class="catalog-product-label"><?= esc($card['label']) ?></span><?php endif; ?>
        </div>
        <?php if ($card['price'] !== ''): ?><b><?= esc($card['price']) ?></b><?php endif; ?>
      </div>
      <?php if ($card['detail'] !== ''): ?><p class="catalog-section-intro"><?= esc($card['detail']) ?></p><?php endif; ?>
    </li>
    <?php else: ?>
    <li class="catalog-card catalog-document-card">
      <?php if ($card['title'] !== '' || $card['label'] !== ''): ?>
      <div class="catalog-document-heading">
        <?php if ($card['title'] !== ''): ?><h3><?php catalog_icon($key === 'reports' ? 'verified_user' : 'verified'); ?><?= esc($card['title']) ?></h3><?php endif; ?>
        <?php if ($card['label'] !== ''): ?><span><?= esc($card['label']) ?></span><?php endif; ?>
      </div>
      <?php endif; ?>
      <?php if ($card['image'] !== ''): ?>
      <div class="catalog-document-media"><img src="<?= esc($card['image']) ?>" alt="<?= esc($alt) ?>" loading="lazy"></div>
      <?php endif; ?>
      <?php if ($card['detail'] !== '' || $card['meta'] !== ''): ?>
      <div class="catalog-document-footer"><p><?= esc($card['detail']) ?></p><b><?= esc($card['meta']) ?></b></div>
      <?php endif; ?>
    </li>
    <?php endif;
}

function catalog_rail(array $section, string $key): void {
    if (!$section['cards']) { return; }
    $products = $key === 'products';
    ?>
    <section class="catalog-section catalog-section-<?= esc($key) ?>" <?= $products ? 'id="catalog-products"' : '' ?>>
      <div class="catalog-rail-heading">
        <div>
          <?php catalog_section_heading($section, match ($key) { 'reports'=>'verified', 'reviews'=>'military_tech', default=>'' }); ?>
        </div>
        <?php if ($products && ($section['badge'] !== '' || $section['count_label'] !== '')): ?>
        <div class="catalog-section-stats">
          <?php if ($section['badge'] !== ''): ?><span class="catalog-section-badge"><?= esc($section['badge']) ?></span><?php endif; ?>
          <?php if ($section['count_label'] !== ''): ?><strong><?= esc($section['count_label']) ?></strong><?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
      <?php if (count($section['cards']) > 1 || (!$products && $section['badge'] !== '')): ?>
      <div class="catalog-rail-notes">
        <?php if (count($section['cards']) > 1 && $section['hint'] !== ''): ?><span><?php catalog_icon('swipe'); ?><?= esc($section['hint']) ?></span><?php endif; ?>
        <?php if (!$products && $section['badge'] !== ''): ?><span class="catalog-section-badge"><?= esc($section['badge']) ?></span><?php endif; ?>
      </div>
      <?php endif; ?>
      <ul class="catalog-cards" tabindex="0" aria-label="<?= esc($section['title'] ?: ucfirst($key)) ?>">
        <?php foreach ($section['cards'] as $card) { catalog_card($card, $key, $section['title'] ?: ucfirst($key)); } ?>
      </ul>
    </section>
    <?php
}

function catalog_assurances(array $cards): void {
    if (!$cards) { return; } ?>
    <div class="catalog-assurances">
      <?php foreach ($cards as $index => $card): ?>
      <div class="catalog-assurance">
        <?php catalog_icon($index === 0 ? 'shield' : 'verified'); ?>
        <div><h3><?= esc($card['title']) ?></h3><p><?= esc($card['detail']) ?></p></div>
        <?php if ($card['label'] !== ''): ?><span><?= esc($card['label']) ?></span><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <?php
}

function catalog_payments(array $section, array $notes): void {
    if (!$section['cards'] && !$notes) { return; } ?>
    <section class="catalog-section catalog-section-payments">
      <div class="catalog-payment-panel">
        <?php catalog_section_heading($section, 'verified_user'); ?>
        <?php if ($section['cards']): ?>
        <ul class="catalog-payment-list">
          <?php foreach ($section['cards'] as $card): ?>
          <li>
            <div class="catalog-payment-heading">
              <?php catalog_icon(preg_match('/\b(?:crypto\w*|USDT|BTC)\b/i', $card['title']) ? 'currency_bitcoin' : 'account_balance'); ?>
              <div><h3><?= esc($card['title']) ?></h3><p><?= esc($card['label']) ?></p></div>
              <?php if ($card['badge'] !== ''): ?><span><?= esc($card['badge']) ?></span><?php endif; ?>
            </div>
            <?php if ($card['tags'] !== ''): ?>
            <div class="catalog-payment-tags">
              <?php foreach (preg_split('/\R/', $card['tags'], -1, PREG_SPLIT_NO_EMPTY) as $tag): ?><span><?= esc(trim($tag)) ?></span><?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if ($card['detail'] !== ''): ?><p class="catalog-section-intro"><?= esc($card['detail']) ?></p><?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php if ($notes): ?>
        <ul class="catalog-payment-notes">
          <?php foreach ($notes as $index => $note): ?>
          <li><?php catalog_icon($index === 0 ? 'lock' : 'local_shipping'); ?><div><h3><?= esc($note['title']) ?></h3><p><?= esc($note['detail']) ?></p></div></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>
    </section>
    <?php
}

function render_catalog(array $catalog, array $settings, bool $preview = false, bool $single = false, string $contactUrl = '/contact.php', ?string $sampleLeadUrl = null): void {
    $buttonText = $catalog['contact_text'] !== '' ? $catalog['contact_text'] : $settings['button_text'];
    $showSampleLead = $preview ? $settings['sample_lead_enabled'] : $sampleLeadUrl !== null;
    ?>
    <div class="catalog<?= $single ? ' catalog-single' : '' ?>">
      <header class="catalog-header">
        <div class="catalog-brand">
          <?php if ($catalog['logo_image'] !== ''): ?>
          <img class="catalog-brand-logo" src="<?= esc($catalog['logo_image']) ?>" alt="">
          <?php else: ?>
          <span class="catalog-brand-mark" aria-hidden="true"><?= esc(site_initials($catalog['brand'])) ?></span>
          <?php endif; ?>
          <div>
            <strong><?= esc($catalog['brand']) ?></strong>
            <?php if ($catalog['brand_caption'] !== ''): ?><small><?= esc($catalog['brand_caption']) ?></small><?php endif; ?>
          </div>
        </div>
        <?php if ($catalog['badge'] !== ''): ?><span class="catalog-badge"><?php catalog_icon('verified'); ?><?= esc($catalog['badge']) ?></span><?php endif; ?>
      </header>
      <main>
        <?php catalog_marquee($catalog['sections']['ticker']['cards']); ?>
        <?php catalog_hero($catalog, $single, $settings['header_videos'][$single ? 'dark_single' : 'catalog'], $preview); ?>
        <?php if (!$single): ?>
        <?php foreach (['reports','products','reviews'] as $key) { catalog_rail($catalog['sections'][$key], $key); } ?>
        <?php catalog_assurances($catalog['sections']['assurances']['cards']); ?>
        <?php catalog_payments($catalog['sections']['payments'], $catalog['sections']['payment_notes']['cards']); ?>
        <?php endif; ?>
        <?php if ($single && $showSampleLead): ?>
        <div class="catalog-sample-lead"><?php render_sample_lead($settings, $sampleLeadUrl); ?></div>
        <?php endif; ?>
      </main>
      <?php if (!$single):
          $footerNotice = $catalog['footer_notice'] !== '' ? $catalog['footer_notice'] : $settings['single_notice'];
          ?>
      <footer class="catalog-footer">
        <?php if ($catalog['logo_image'] !== ''): ?><img src="<?= esc($catalog['logo_image']) ?>" alt="" loading="lazy"><?php endif; ?>
        <strong><?= esc($catalog['brand']) ?></strong>
        <?php if ($catalog['footer_tagline'] !== ''): ?><b><?= esc($catalog['footer_tagline']) ?></b><?php endif; ?>
        <?php if ($showSampleLead): ?>
        <?php render_sample_lead($settings, $sampleLeadUrl); ?>
        <?php elseif ($footerNotice !== ''): ?><p><?= esc($footerNotice) ?></p><?php endif; ?>
        <?php if ($catalog['footer_text'] !== ''): ?><p data-footer-text><?= esc($catalog['footer_text']) ?></p><?php endif; ?>
      </footer>
      <?php endif; ?>
      <div class="catalog-dock">
        <?php if ($preview): ?>
        <span class="catalog-contact"><?php catalog_icon('chat'); ?><?= esc($buttonText) ?></span>
        <?php else: ?>
        <a class="catalog-contact <?= esc($settings['button_class']) ?>" data-wa-contact href="<?= esc($contactUrl) ?>"
           <?= $settings['button_id'] !== '' ? 'id="' . esc($settings['button_id']) . '"' : '' ?>
           target="_blank" rel="noopener noreferrer"><?php catalog_icon('chat'); ?><span data-wa-label><?= esc($buttonText) ?></span></a>
        <?php endif; ?>
      </div>
    </div>
    <?php
}
