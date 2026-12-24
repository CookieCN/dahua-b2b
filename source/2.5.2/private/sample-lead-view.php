<?php
declare(strict_types=1);

function render_sample_lead(array $settings, ?string $pageUrl = null): void {
    if ($pageUrl === null) {
        ?>
        <div class="sample-lead">
          <span class="sample-lead-trigger sample-lead-preview" data-preview-sample-lead><?= esc($settings['sample_lead_button_text']) ?></span>
        </div>
        <?php
        return;
    }
    $popup = $settings['sample_lead_popup'];
    ?>
    <div class="sample-lead" data-sample-lead>
      <button type="button" class="sample-lead-trigger" data-sample-trigger
        <?= $popup ? 'aria-controls="sample-request" aria-haspopup="dialog"' : 'disabled' ?>><?= esc($settings['sample_lead_button_text']) ?></button>
      <?php if ($popup): ?>
      <dialog class="sample-lead-card" id="sample-request" aria-labelledby="sample-request-title">
        <div class="sample-lead-heading">
          <h2 id="sample-request-title"><?= esc($settings['sample_lead_button_text']) ?></h2>
          <button type="button" data-sample-close class="sample-lead-close" aria-label="Close">×</button>
        </div>
        <form method="post" action="<?= esc($pageUrl) ?>?submit_lead=1" data-sample-form>
          <label>Full name<input name="name" autocomplete="name" maxlength="100" required autofocus></label>
          <label>Phone<input name="phone" type="tel" autocomplete="tel" maxlength="50" required></label>
          <label class="sample-lead-wide">Email<input name="email" type="email" autocomplete="email" maxlength="254" required></label>
          <label class="sample-lead-wide">Message<textarea name="message" rows="3" maxlength="2000" required></textarea></label>
          <div hidden><label>Website<input name="company_website" tabindex="-1" autocomplete="off"></label></div>
          <button type="submit" class="sample-lead-submit sample-lead-wide">Submit Request</button>
        </form>
        <div class="sample-lead-status" data-sample-status role="status" hidden></div>
      </dialog>
      <?php endif; ?>
    </div>
    <?php
}
