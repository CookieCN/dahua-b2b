'use strict';

function initCatalogEditor() {
  const fields = $('catalog-fields');
  const frame = $('catalog-preview');
  const status = $('preview-status');
  const sampleButton = $('catalog-example');
  const dialog = $('catalog-image-dialog');
  const library = $('catalog-image-library');
  const pickerFile = $('catalog-image-file');
  const uploadButton = $('catalog-image-upload');
  const closeButton = $('catalog-image-close');
  const uploadStatus = $('catalog-upload-status');
  const contactSetting = $('template-contact-setting');
  const contactText = $('template-contact-text');
  const sections = [...fields.querySelectorAll('[data-catalog-section]')];
  const variants = {
    dark_single: { key: 'dark_single_template', initial: state.dark_single_defaults, title: '深色单品' },
    catalog: { key: 'catalog_template', initial: state.catalog_defaults, title: '深色产品展示' },
  };
  for (const variant of Object.values(variants)) variant.draft = structuredClone(state.settings[variant.key] ?? variant.initial);
  let active;
  let chooseImage;
  let uploading = false;
  let previewTimer;
  let previewKey;
  let previewRevision = 0;
  let previewHtml = '';
  let sampleMode = false;
  let resetPreviewScroll = false;

  function setSampleMode(active) {
    sampleMode = active;
    sampleButton.setAttribute('aria-pressed', String(active));
    sampleButton.textContent = active ? '返回当前草稿' : '查看版式示例';
  }

  function draftChanged() {
    if (sampleMode) setSampleMode(false);
    active.edited = true;
    changed();
  }
  contactText.oninput = () => {
    if (!active) return;
    active.draft.contact_text = contactText.value;
    fields.querySelector('[data-catalog-key="contact_text"]').value = contactText.value;
    draftChanged();
  };
  sampleButton.onclick = () => {
    setSampleMode(!sampleMode);
    resetPreviewScroll = true;
    preview();
  };

  function imagePicker(assign) {
    chooseImage = assign;
    uploadStatus.textContent = '';
    library.replaceChildren();
    if (!state.assets.length) library.append(node('p', '图片库为空，可以上传新图片。', 'help'));
    for (const [index, path] of state.assets.entries()) {
      const button = node('button', undefined, 'secondary');
      const img = node('img');
      img.src = path;
      img.alt = '';
      img.loading = 'lazy';
      const label = path === '/hero.webp' ? '初始头图' : '图片 ' + (index + 1);
      button.append(img, node('span', label));
      button.type = 'button';
      button.onclick = () => {
        dialog.close();
        assign(path);
      };
      library.append(button);
    }
    dialog.showModal();
  }

  closeButton.onclick = () => dialog.close();
  dialog.addEventListener('cancel', event => { if (uploading) event.preventDefault(); });
  uploadButton.onclick = () => pickerFile.click();
  pickerFile.onchange = async () => {
    const file = pickerFile.files[0];
    pickerFile.value = '';
    if (!file) return;
    if (file.size > 8 * 1024 * 1024) {
      uploadStatus.textContent = '图片超过 8MB，请压缩后重试。';
      return;
    }
    const assign = chooseImage;
    uploading = uploadButton.disabled = closeButton.disabled = library.inert = true;
    uploadStatus.textContent = '正在上传…';
    try {
      const data = new FormData();
      data.append('image', file);
      const result = await api('upload', data, true);
      state.assets.push(result.image);
      renderImages();
      dialog.close();
      assign(result.image);
    } catch (error) {
      uploadStatus.textContent = error.message;
    } finally {
      uploading = uploadButton.disabled = closeButton.disabled = library.inert = false;
    }
  };

  function bindInputs(container, values) {
    for (const input of container.querySelectorAll('[data-catalog-key]')) {
      const key = input.dataset.catalogKey;
      if (!Object.hasOwn(values, key)) {
        input.value = '';
        input.oninput = null;
        continue;
      }
      input.value = values[key];
      input.oninput = () => {
        values[key] = input.value;
        if (key === 'contact_text') contactText.value = input.value;
        draftChanged();
      };
    }
    for (const field of container.querySelectorAll('[data-catalog-asset]')) {
      const key = field.dataset.catalogAsset;
      const image = field.querySelector('img');
      const clear = field.querySelector('[data-clear-image]');
      function drawImage() {
        const path = values[key];
        clear.hidden = image.hidden = !path;
        if (path) image.src = path;
        else image.removeAttribute('src');
      }
      const assign = path => {
        values[key] = path;
        drawImage();
        draftChanged();
      };
      field.querySelector('[data-choose-image]').onclick = () => imagePicker(assign);
      clear.onclick = () => assign('');
      drawImage();
    }
  }

  function drawCards(section, cards) {
    const list = section.querySelector('[data-card-list]');
    const template = section.querySelector('template');
    const add = section.querySelector('[data-add-card]');
    list.replaceChildren();
    add.disabled = cards.length >= Number(section.dataset.cardLimit);
    cards.forEach((card, index) => {
      const row = template.content.firstElementChild.cloneNode(true);
      row.querySelector('legend').textContent = section.dataset.label + ' ' + (index + 1);
      bindInputs(row, card);
      for (const button of row.querySelectorAll('[data-move]')) {
        const neighbor = index + Number(button.dataset.move);
        button.disabled = neighbor < 0 || neighbor >= cards.length;
        button.onclick = () => {
          [cards[index], cards[neighbor]] = [cards[neighbor], cards[index]];
          drawCards(section, cards);
          list.children[neighbor].querySelector('[data-catalog-key]').focus();
          draftChanged();
        };
      }
      row.querySelector('[data-remove-card]').onclick = () => {
        cards.splice(index, 1);
        drawCards(section, cards);
        (list.children[index]?.querySelector('[data-remove-card]') ?? add).focus();
        draftChanged();
      };
      list.append(row);
    });
    add.onclick = () => {
      const card = {};
      for (const input of template.content.querySelectorAll('[data-catalog-key]')) card[input.dataset.catalogKey] = '';
      for (const asset of template.content.querySelectorAll('[data-catalog-asset]')) card[asset.dataset.catalogAsset] = '';
      cards.push(card);
      drawCards(section, cards);
      list.lastElementChild.querySelector('[data-catalog-key]').focus();
      draftChanged();
    };
  }

  function drawFields() {
    const draft = active.draft;
    contactText.value = draft.contact_text;
    for (const section of fields.querySelectorAll('[data-catalog-main]:not([hidden])')) bindInputs(section, draft);
    for (const section of sections) {
      const data = draft.sections[section.dataset.catalogSection];
      section.querySelector('[data-card-list]').replaceChildren();
      if (!data) continue;
      bindInputs(section, data);
      drawCards(section, data.cards);
    }
  }

  function paintPreview() {
    const root = frame.contentDocument?.getElementById('catalog-preview-root');
    if (!root || !previewHtml) return;
    const scrollTop = resetPreviewScroll ? 0 : frame.contentWindow.scrollY;
    resetPreviewScroll = false;
    const positions = new Map([...root.querySelectorAll('.catalog-cards')].map(list => [list.parentElement.className, list.scrollLeft]));
    root.innerHTML = previewHtml;
    root.querySelector('.catalog-explore')?.addEventListener('click', event => {
      event.preventDefault();
      root.querySelector('#catalog-products')?.scrollIntoView();
    });
    for (const list of root.querySelectorAll('.catalog-cards')) list.scrollLeft = positions.get(list.parentElement.className) ?? 0;
    frame.contentWindow.scrollTo(0, scrollTop);
  }

  frame.addEventListener('load', paintPreview);
  return {
    values(selectedTemplate) {
      const values = {};
      for (const [template, variant] of Object.entries(variants)) {
        values[variant.key] = template === selectedTemplate || variant.edited || state.settings[variant.key] ? variant.draft : null;
      }
      return values;
    },
    usesImage(path) {
      return Object.values(this.values($('page_template').value)).some(data => data !== null &&
        (data.hero_image === path || data.logo_image === path ||
          Object.values(data.sections).some(section => section.cards.some(card => card.image === path))));
    },
    published(settings) {
      for (const variant of Object.values(variants)) {
        variant.edited = false;
        if (settings[variant.key] !== null) variant.draft = structuredClone(settings[variant.key]);
      }
      if (active) drawFields();
    },
    show(template) {
      active = variants[template];
      $('classic-fields').hidden = $('classic-preview').hidden = Boolean(active);
      fields.hidden = frame.hidden = sampleButton.hidden = !active;
      contactSetting.hidden = !active;
      setSampleMode(false);
      clearTimeout(previewTimer);
      previewRevision++;
      previewKey = undefined;
      previewHtml = '';
      resetPreviewScroll = true;
      frame.contentDocument?.getElementById('catalog-preview-root')?.replaceChildren();
      status.textContent = '当前草稿';
      if (!active) return;
      frame.title = active.title + '手机预览';
      for (const field of fields.querySelectorAll('[data-catalog-full]')) field.hidden = template === 'dark_single';
      if (!active.edited && !state.settings[active.key] && (template === 'catalog' || !state.settings.catalog_template)) {
        active.draft.brand = state.settings.site_name;
        active.draft.title = $('title').value;
        active.draft.body = $('body').value;
        active.draft.hero_image = state.settings.images[0] ?? '';
        if (template === 'catalog') active.draft.footer_text = $('footer_text').value;
      }
      drawFields();
    },
    preview(settings) {
      if (!active) return;
      const data = sampleMode ? {sample:true} : {catalog_template:active.draft};
      data.page_template = settings.page_template;
      data.button_text = settings.button_text;
      data.sample_lead_enabled = settings.sample_lead_enabled;
      data.sample_lead_button_text = settings.sample_lead_button_text;
      data.header_video = settings.header_videos[settings.page_template];
      const key = JSON.stringify(data);
      if (key === previewKey) return;
      previewKey = key;
      const revision = ++previewRevision;
      clearTimeout(previewTimer);
      status.textContent = '正在更新…';
      previewTimer = setTimeout(async () => {
        try {
          const {html} = await api('preview_catalog', data);
          if (revision !== previewRevision) return;
          previewHtml = html;
          paintPreview();
          status.textContent = sampleMode ? '版式示例' : '当前草稿';
        } catch (error) {
          if (revision !== previewRevision) return;
          previewKey = undefined;
          status.textContent = error.message;
        }
      }, 180);
    },
  };
}
