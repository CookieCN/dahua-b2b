<?php
declare(strict_types=1);

function catalog_asset_field(string $key, string $label): void {
    ?>
    <div class="catalog-asset-field" data-catalog-asset="<?= esc($key) ?>">
      <span><?= esc($label) ?></span>
      <div class="catalog-asset-actions">
        <img alt="" hidden>
        <button class="secondary" type="button" data-choose-image aria-label="<?= esc('选择' . $label) ?>">选择图片</button>
        <button class="text-button" type="button" data-clear-image aria-label="<?= esc('移除' . $label) ?>" hidden>移除</button>
      </div>
    </div>
    <?php
}

function catalog_editor_field(string $key, string $label, int $limit, bool $multiline = false): void {
    ?>
    <label class="field"><?= esc($label) ?>
      <?php if ($multiline): ?>
      <textarea data-catalog-key="<?= esc($key) ?>" rows="3" maxlength="<?= $limit ?>"></textarea>
      <?php else: ?>
      <input type="text" data-catalog-key="<?= esc($key) ?>" maxlength="<?= $limit ?>">
      <?php endif; ?>
    </label>
    <?php
}

function catalog_editor_section(string $key, array $section): void {
    [$label, , $limit, $fields] = $section;
    $ticker = $key === 'ticker';
    $tag = $ticker ? 'details' : 'section';
    ?>
    <<?= $tag ?> class="form-section catalog-section-editor<?= $ticker ? ' catalog-fold' : '' ?>" data-catalog-section="<?= esc($key) ?>" data-card-limit="<?= $limit ?>" data-label="<?= esc($label) ?>" <?= $ticker ? 'open' : 'data-catalog-full' ?>>
      <?php if ($ticker): ?><summary><h2><?= esc($label) ?></h2></summary><?php endif; ?>
      <div class="section-heading">
        <div>
          <?php if ($ticker): ?>
          <p>最多 <?= $limit ?> 条，从右向左循环滚动，16 秒一轮。没有条目时隐藏。</p>
          <?php else: ?><h2><?= esc($label) ?></h2><p>没有内容时隐藏此模块。</p><?php endif; ?>
        </div>
        <button type="button" class="secondary" data-add-card>添加<?= esc(in_array($key, ['reports','products','reviews'], true) ? '卡片' : '一项') ?></button>
      </div>
      <?php foreach (catalog_section_fields($key) as $field => $fieldLabel) {
          catalog_editor_field($field, $fieldLabel, $field === 'intro' ? 600 : 120, $field === 'intro');
      } ?>
      <div class="catalog-card-list" data-card-list></div>
      <template>
        <fieldset class="catalog-card-editor">
          <legend></legend>
          <div class="catalog-card-actions">
            <button class="text-button" type="button" data-move="-1" aria-label="上移">上移</button>
            <button class="text-button" type="button" data-move="1" aria-label="下移">下移</button>
            <button class="text-button catalog-remove" type="button" data-remove-card>移除</button>
          </div>
          <?php foreach ($fields as $field => $fieldLabel):
              if ($field === 'image') { catalog_asset_field($field, $fieldLabel); }
              else {
                  $multiline = in_array($field, ['detail','tags'], true);
                  catalog_editor_field($field, $fieldLabel, catalog_card_field_limit($field), $multiline);
              }
          endforeach; ?>
        </fieldset>
      </template>
    </<?= $tag ?>>
    <?php
}

$catalogSections = catalog_sections();
?>
<div id="catalog-fields" class="form-column" hidden>
  <details class="form-section catalog-fold" data-catalog-main open>
    <summary><h2>顶部品牌栏</h2></summary>
    <?php catalog_editor_field('brand', ...CATALOG_FIELDS['brand']); ?>
    <p class="help">显示在前台左上角，也用于自动字标和「深色产品展示」的页脚。</p>
    <?php foreach (['brand_caption','badge'] as $key) { catalog_editor_field($key, ...CATALOG_FIELDS[$key]); } ?>
    <?php catalog_asset_field('logo_image', '品牌 Logo'); ?>
    <p class="help">上传或选择 Logo 后，左上角显示图片。未设置图片时，自动取品牌名称开头的两个字母，中文取首字。</p>
  </details>
  <?php catalog_editor_section('ticker', $catalogSections['ticker']); ?>
  <details class="form-section catalog-fold" data-catalog-main open>
    <summary><h2>首屏文案</h2></summary>
    <?php foreach (['eyebrow','title','subtitle','body','highlights_text'] as $field) {
        [$fieldLabel, $fieldLimit] = CATALOG_FIELDS[$field];
        catalog_editor_field($field, $fieldLabel, $fieldLimit, in_array($field, ['body','highlights_text'], true));
    } ?>
    <p class="help">每行输入一条卖点，留空时隐藏。</p>
  </details>
  <details class="form-section catalog-fold" data-catalog-main open>
    <summary><h2>主图卡片</h2></summary>
    <?php catalog_asset_field('hero_image', '首屏主图'); ?>
    <p class="help">主图在电脑和手机上都以横幅显示。把主体放在图片中部，能减少裁切影响。</p>
    <div id="catalog-header-video"></div>
    <?php foreach (['hero_badge','hero_caption','hero_note','hero_metric','hero_value'] as $field) {
        catalog_editor_field($field, ...CATALOG_FIELDS[$field]);
    } ?>
  </details>
  <section class="form-section" data-catalog-main data-catalog-full>
    <h2>首屏按钮</h2>
    <?php catalog_editor_field('explore_text', ...CATALOG_FIELDS['explore_text']); ?>
    <p class="help">添加产品后可显示此按钮，点击会跳到产品列表。</p>
  </section>
  <?php foreach (array_diff_key($catalogSections, ['ticker'=>true]) as $key => $section) {
      catalog_editor_section($key, $section);
  } ?>
  <section class="form-section" data-catalog-main data-catalog-full><h2>页脚</h2>
    <?php catalog_editor_field('footer_tagline', ...CATALOG_FIELDS['footer_tagline']); ?>
    <?php catalog_editor_field('footer_notice', CATALOG_FIELDS['footer_notice'][0], CATALOG_FIELDS['footer_notice'][1], true); ?>
    <p class="help">声明留空时沿用本站默认声明。</p>
    <?php catalog_editor_field('footer_text', ...CATALOG_FIELDS['footer_text']); ?>
  </section>
  <section class="form-section" data-catalog-main><h2>底部 WhatsApp 按钮</h2>
    <?php catalog_editor_field('contact_text', ...CATALOG_FIELDS['contact_text']); ?>
    <p class="help">留空时沿用「联系按钮」中的文案。</p>
  </section>
</div>
