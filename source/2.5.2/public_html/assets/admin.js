'use strict';
const $ = id => document.getElementById(id);
const pageId = document.querySelector('.admin-shell').dataset.sitePage;
let state, dirty = false, busy = false, authenticated = true;
let productDetails, catalogEditor, headerVideoDraft;
const settingsFields = ['page_template','title','body','footer_text','product_details_title','title_size','body_size','title_weight','body_weight','title_align','button_text','button_id','button_class','interval','tiktok_pixel_id','meta_pixel_id','google_ads_id','google_ads_label','sample_lead_button_text'];
const booleanFields = ['tiktok_enabled','tiktok_contact','meta_enabled','meta_contact','google_ads_enabled','google_ads_contact','sample_lead_enabled','sample_lead_popup'];
const numericFields = ['title_size','body_size','title_weight','body_weight','interval'];
const panelCopy = {content:['页面内容','选择模板，编辑当前页面并预览。'],contact:['联系按钮','管理当前页面的 WhatsApp 号码、文案与分流。'],'sample-lead':['留资按钮','设置当前页面的样品申请入口并查看客户提交的资料。'],pixels:['广告像素','配置全站像素 ID 与 Head 代码。'],analytics:['数据魔方','页面访问、联系点击与号码分配统计。'],admins:['管理员','管理账号、角色，并查看登录与操作日志。'],password:['修改密码','修改你自己的登录密码。']};
function node(tag, text, className) {
  const el = document.createElement(tag);
  if (text !== undefined) el.textContent = text;
  if (className) el.className = className;
  return el;
}
function notify(text, error = false) {
  $('message-content').textContent = text;
  $('message').className = error ? 'dismissible-message error' : 'dismissible-message';
  $('message').hidden = false;
}
$('dismiss-message').onclick = () => { $('message').hidden = true; };
function updateSave() {
  $('brand-edit').disabled = !state || busy || !authenticated || !!state.admin.must_change_credentials;
  $('brand-fields').disabled = $('brand-edit').disabled;
  $('page_template').disabled = $('brand-edit').disabled;
  $('new-page').disabled = $('brand-edit').disabled;
  for (const control of document.querySelectorAll('.page-name-edit,.page-name-form fieldset,#delete-page')) {
    control.disabled = $('brand-edit').disabled;
  }
  $('save').disabled = !state || !dirty || busy || !authenticated;
  $('save-state').textContent = busy ? '正在处理…' : dirty ? '有未保存的修改' : '已保存';
}
function changed() { dirty = true; updateSave(); preview(); }
function applySiteName() {
  $('brand-name').textContent = state.settings.site_name;
  const chars = Array.from(state.settings.site_name.trim());
  $('brand-avatar').textContent = /^\p{Script=Han}$/u.test(chars[0] || '') ? chars[0] : chars.slice(0,2).join('');
  document.title = state.settings.site_name + ' · 网站管理';
}
function closeBrandEditor() {
  $('brand-form').hidden = true;
  $('brand-edit').setAttribute('aria-expanded','false');
  $('brand-edit').focus();
}
function initBrandEditor() {
  $('brand-edit').onclick = () => {
    if (!$('brand-form').hidden) return closeBrandEditor();
    $('site_name').value = state.settings.site_name;
    $('brand-error').hidden = true;
    $('brand-form').hidden = false;
    $('brand-edit').setAttribute('aria-expanded','true');
    $('site_name').focus(); $('site_name').select();
  };
  $('brand-cancel').onclick = closeBrandEditor;
  $('brand-form').addEventListener('keydown', event => {
    if (event.key === 'Escape' && !busy) { event.preventDefault(); closeBrandEditor(); }
  });
  $('brand-form').onsubmit = event => {
    event.preventDefault();
    operation(async () => {
      $('brand-error').hidden = true;
      try {
        const result = await api('save_brand',{site_name:$('site_name').value,version:state.version});
        state.settings.site_name = result.site_name; state.version = result.version;
        applySiteName(); closeBrandEditor(); notify('网站名称已保存。');
      } catch (error) {
        $('brand-error').textContent = error.message; $('brand-error').hidden = false;
        throw error;
      }
    });
  };
}
function initPageNameEditors() {
  for (const row of document.querySelectorAll('.site-page-row.editable')) {
    const button = row.querySelector('.page-name-edit');
    const details = row.querySelector('details');
    const name = row.querySelector('.page-nav-name');
    const form = row.querySelector('.page-name-form');
    const input = form.elements.page_name;
    const error = form.querySelector('.page-name-error');
    function close() {
      form.hidden = true;
      button.setAttribute('aria-expanded', 'false');
    }
    function cancel() {
      close();
      button.focus();
    }
    button.onclick = () => {
      if (!form.hidden) return cancel();
      details.open = true;
      input.value = name.textContent;
      error.hidden = true;
      form.hidden = false;
      button.setAttribute('aria-expanded', 'true');
      input.focus();
      input.select();
    };
    details.addEventListener('toggle', () => { if (!details.open) close(); });
    form.querySelector('[data-page-name-cancel]').onclick = cancel;
    form.addEventListener('keydown', event => {
      if (event.key === 'Escape' && !busy) { event.preventDefault(); cancel(); }
    });
    form.onsubmit = async event => {
      event.preventDefault();
      await operation(async () => {
        error.hidden = true;
        try {
          const result = await api('rename_page', {page_name:input.value,version:state.version}, false, row.dataset.pageId);
          state.version = result.version;
          name.textContent = result.page.name;
          button.setAttribute('aria-label', '修改「' + result.page.name + '」的名称');
          if (result.page.id === pageId) {
            state.page = result.page;
            $('current-page-heading').textContent = result.page.name;
          }
          close();
          notify('页面名称已保存。');
        } catch (failure) {
          error.textContent = failure.message;
          error.hidden = false;
        }
      });
      if (form.hidden) button.focus();
    };
  }
}
async function api(action, data, form = false, targetPage = pageId, filters = {}) {
  const query = new URLSearchParams(filters);
  if (action) query.set('action', action);
  if (targetPage) query.set('site_page', targetPage);
  const response = await fetch('/admin/api.php' + (query.size ? '?' + query : ''), {
    method: action ? 'POST' : 'GET', credentials:'same-origin', cache:'no-store',
    headers:action ? {'X-CSRF-Token':state.csrf,...(form ? {} : {'Content-Type':'application/json'})} : {},
    body:action ? (form ? data : JSON.stringify(data)) : undefined
  });
  let result;
  try { result = await response.json(); } catch { throw new Error('服务器返回异常，请检查 PHP 配置后重试。'); }
  if (!response.ok) {
    if (response.status === 401) {
      authenticated = false;
      $('editor').inert = true;
      $('save').disabled = true;
      $('page_template').disabled = true;
      $('new-page').disabled = true;
    }
    throw new Error(result.error || '请求失败，请重试。');
  }
  return result;
}
async function operation(fn) {
  if (busy || !authenticated) return;
  busy = true;
  $('editor').inert = true;
  updateSave();
  try { await fn(); } catch (e) { notify(e.message, true); }
  finally { busy = false; $('editor').inert = !authenticated; updateSave(); }
}
function settings() {
  const values = {...state.settings};
  values.header_videos = headerVideoDraft;
  for (const key of settingsFields) values[key] = numericFields.includes(key) ? Number($(key).value) : $(key).value;
  for (const key of booleanFields) values[key] = $(key).checked;
  if ($('head_code')) values.head_code = $('head_code').value;
  if (productDetails) values.product_details = productDetails.value();
  if (catalogEditor) Object.assign(values, catalogEditor.values(values.page_template));
  values.message = $('message-text').value;
  values.numbers = [...document.querySelectorAll('.number-input')].map(input=>input.value.trim());
  if (values.numbers.length === 1 && values.numbers[0] === '') values.numbers = [];
  return values;
}
function preview() {
  if (!state) return;
  const s = settings();
  const image = $('preview-hero-image');
  const video = $('preview-hero-video');
  const imagePath = s.images[0] || '';
  const videoPath = s.page_template === 'classic' ? s.header_videos.classic : '';
  const source = videoPath ? videoPath + '#t=0.001' : '';
  image.hidden = Boolean(source) || !imagePath;
  if (!source && imagePath && image.getAttribute('src') !== imagePath) image.src = imagePath;
  video.hidden = !source;
  if (source && video.getAttribute('src') !== source) {
    video.muted = true;
    video.src = source;
  }
  if (!source && video.hasAttribute('src')) {
    video.removeAttribute('src');
    video.load();
  }
  s.sample_lead_button_text = s.sample_lead_button_text.trim() || state.settings.sample_lead_button_text;
  const sampleLead = $('preview-sample-lead');
  sampleLead.hidden = !s.sample_lead_enabled;
  sampleLead.querySelector('[data-preview-sample-lead]').textContent = s.sample_lead_button_text;
  const notice = $('preview-notice');
  if (notice) notice.hidden = s.sample_lead_enabled;
  $('preview-title').textContent = s.title;
  $('preview-title').hidden = !s.title.trim();
  $('preview-body').textContent = s.body;
  $('preview-body').hidden = !s.body.trim();
  const detailTitle = document.querySelector('#preview-details > h4');
  detailTitle.textContent = s.product_details_title;
  detailTitle.hidden = !s.product_details_title.trim();
  document.querySelector('.preview-footer').textContent = s.footer_text;
  document.querySelector('.preview-footer').hidden = !s.footer_text.trim();
  document.querySelector('.preview-contact').textContent = '◉ \u00a0 ' + s.button_text;
  $('preview-title').style.fontSize = (s.title_size * .78) + 'px';
  $('preview-title').style.fontWeight = s.title_weight;
  $('preview-title').style.textAlign = s.title_align;
  $('preview-body').style.fontSize = (s.body_size * .78) + 'px';
  $('preview-body').style.fontWeight = s.body_weight;
  $('selector-preview').textContent = [s.button_id ? '#' + s.button_id : '', ...s.button_class.trim().split(/\s+/).filter(Boolean).map(c=>'.'+c)].filter(Boolean).join('  ') || '[data-wa-contact]';
  if (!$('panel-content').hidden) catalogEditor?.preview(s);
}
function deleteImage(path) {
  if (productDetails?.usesImage(path)) return notify('这张图片正在产品详情中使用，请先移除引用并保存。', true);
  if (catalogEditor?.usesImage(path)) return notify('这张图片正在深色模板中使用，请先移除引用并保存。', true);
  const remaining = state.settings.images.filter(image=>image!==path);
  if (!remaining.length) return notify('至少保留一张头图，请先上传或选择新图片，再删除旧图。',true);
  if (!confirm('彻底删除这张图片？它会立即从网站和图片库中删除，无法恢复。')) return;
  operation(async()=>{
    const result = await api('delete_image',{image:path,replacement:remaining[0],version:state.version});
    state.assets = result.assets; state.version = result.version;
    state.settings = {...result.settings,images:remaining};
    renderImages(); preview();
    const current = settings();
    dirty = Object.keys(result.settings).some(key=>JSON.stringify(current[key])!==JSON.stringify(result.settings[key]));
    notify('图片已彻底删除，网站已同步更新。');
  });
}
function renderImages() {
  const list = $('image-list'); list.replaceChildren();
  state.settings.images.forEach((path, index) => {
    const card = node('div', undefined, 'image-item');
    const img = node('img'); img.src = path; img.alt = '头图 ' + (index+1);
    const bar = node('div', undefined, 'image-item-bar');
    bar.append(node('span', '第 ' + (index+1) + ' 张'));
    const actions = node('div');
    for (const [label, delta] of [['←',-1],['→',1]]) {
      const button = node('button', label); button.type = 'button';
      button.setAttribute('aria-label', delta < 0 ? '前移图片' : '后移图片');
      button.disabled = index + delta < 0 || index + delta >= state.settings.images.length;
      button.onclick = () => {
        const images = state.settings.images;
        [images[index], images[index+delta]] = [images[index+delta], images[index]];
        renderImages(); changed();
      };
      actions.append(button);
    }
    const remove = node('button','删除图片','remove'); remove.type = 'button';
    remove.disabled = state.settings.images.length === 1;
    remove.title = remove.disabled ? '请先上传或选择新图片，再删除最后一张头图。' : '从网站、图片库和服务器彻底删除';
    remove.onclick = () => deleteImage(path);
    actions.append(remove); bar.append(actions); card.append(img,bar); list.append(card);
  });
  const count = state.settings.images.length;
  $('image-mode').textContent = count > 1 ? count + ' 张 · 自动轮播' : count === 1 ? '1 张 · 静态展示' : '请添加至少 1 张图片';
  $('interval-field').hidden = count < 2;
  renderLibrary();
}

function renderHeaderVideoPicker() {
  const template = $('page_template').value;
  $(template === 'classic' ? 'classic-header-video' : 'catalog-header-video').append($('header-video-editor'));
  const picker = $('header-video-select');
  const images = node('option', '显示图片'); images.value = '';
  picker.replaceChildren(images, ...Object.entries(state.video_assets).map(([path, asset]) => {
    const option = node('option', asset.name);
    option.value = path;
    return option;
  }));
  picker.value = headerVideoDraft[template];
  $('delete-header-video').disabled = !picker.value;
}

async function uploadHeaderVideo(file, template) {
  if (file.size > Number($('header-video-file').dataset.maxBytes)) throw new Error('视频超过当前允许的上传大小。');
  const data = new FormData(); data.append('video', file);
  const result = await api('upload_header_video', data, true);
  state.video_assets = {...state.video_assets, [result.path]: result.asset};
  headerVideoDraft[template] = result.path;
  renderHeaderVideoPicker();
  changed();
}

function initHeaderVideoEditor() {
  const picker = $('header-video-select');
  const file = $('header-video-file');
  $('upload-header-video').onclick = () => file.click();
  picker.onchange = () => {
    headerVideoDraft[$('page_template').value] = picker.value;
    $('delete-header-video').disabled = !picker.value;
    changed();
  };
  file.onchange = () => {
    const selected = file.files[0];
    file.value = '';
    if (!selected) return;
    const template = $('page_template').value;
    operation(async () => {
      await uploadHeaderVideo(selected, template);
      notify('视频已上传。点击「保存并生效」发布。');
    });
  };
  $('delete-header-video').onclick = () => {
    const path = picker.value;
    if (!path || !confirm('彻底删除所选视频？已在前台使用的视频需要先移除并保存。')) return;
    operation(async () => {
      const result = await api('delete_header_video', {video:path, version:state.version});
      delete state.video_assets[path];
      state.version = result.version;
      for (const template of Object.keys(headerVideoDraft)) {
        if (headerVideoDraft[template] === path) headerVideoDraft[template] = '';
      }
      renderHeaderVideoPicker();
      preview();
      notify('视频已从视频库删除。');
    });
  };
  renderHeaderVideoPicker();
}
function renderLibrary() {
  $('library').replaceChildren();
  for (const path of state.assets) {
    const item = node('div',undefined,'library-item');
    const button = node('button'); button.type='button';
    button.disabled = state.settings.images.includes(path);
    button.setAttribute('aria-label', '将图片加入头图');
    const img = node('img'); img.src=path; img.alt='已上传图片'; button.append(img,node('span',button.disabled?'已在轮播':'加入轮播'));
    button.onclick = () => {
      if (state.settings.images.length >= 12) return notify('最多展示 12 张头图。', true);
      state.settings.images.push(path); renderImages(); changed();
    };
    const remove = node('button','删除图片','library-delete'); remove.type='button';
    remove.disabled = state.settings.images.length===1 && state.settings.images.includes(path);
    remove.title = remove.disabled ? '请先上传或选择新图片，再删除最后一张头图。' : '彻底删除此图片';
    remove.onclick = () => deleteImage(path);
    item.append(button,remove); $('library').append(item);
  }
}
function renderNumbers(numbers) {
  if (numbers.length === 0) numbers = [''];
  $('number-list').replaceChildren();
  numbers.forEach((number,index) => {
    const row=node('div',undefined,'number-row');
    const input=node('input'); input.type='tel'; input.inputMode='tel'; input.className='number-input'; input.value=number; input.placeholder='请输入带国家区号的 WhatsApp 号码'; input.maxLength=30; input.setAttribute('aria-label','WhatsApp 号码 '+(index+1)); input.oninput=changed;
    const remove=node('button','删除','remove-number'); remove.disabled=numbers.length===1;
    remove.onclick=()=>{const next=settings().numbers;next.splice(index,1);renderNumbers(next);changed();};
    row.append(node('span',String(index+1).padStart(2,'0')),input,remove); $('number-list').append(row);
  });
  $('number-count').textContent=numbers.length+' / 10'; $('add-number').disabled=numbers.length>=10;
}
let sampleLeadPage = 1;
async function loadSampleLeads(number = 1) {
  const refresh = $('sample-lead-refresh');
  if (refresh.disabled) return;
  const previous = $('sample-lead-prev');
  const next = $('sample-lead-next');
  const rows = $('sample-lead-rows');
  const status = $('sample-lead-list-status');
  refresh.disabled = previous.disabled = next.disabled = true;
  rows.setAttribute('aria-busy', 'true');
  status.textContent = '正在加载客户留资…';
  try {
    const result = await api(undefined, undefined, false, pageId, {resource:'sample_leads', page:number});
    sampleLeadPage = result.page;
    const lastPage = Math.max(1, Math.ceil(result.total / result.page_size));
    const timestamp = new Intl.DateTimeFormat('zh-CN', {dateStyle:'short', timeStyle:'medium', timeZone:'Asia/Shanghai'});
    rows.replaceChildren(...result.leads.map(lead => {
      const row = node('tr');
      const time = node('time', timestamp.format(new Date(lead.submitted_at)));
      time.dateTime = lead.submitted_at;
      const dateCell = node('td');
      dateCell.append(time);
      row.append(dateCell, node('td', lead.name), node('td', lead.phone), node('td', lead.email), node('td', lead.message, 'sample-lead-message'));
      return row;
    }));
    status.textContent = result.total ? '共 ' + result.total + ' 条留资 · 北京时间' : '暂无客户留资。';
    $('sample-lead-page').textContent = result.page + ' / ' + lastPage;
    $('sample-lead-pagination').hidden = lastPage === 1;
    previous.disabled = result.page <= 1;
    next.disabled = result.page >= lastPage;
  } catch (error) {
    status.textContent = error.message;
    $('sample-lead-pagination').hidden = true;
  } finally {
    refresh.disabled = false;
    rows.removeAttribute('aria-busy');
  }
}
function switchPanel(name) {
  if(state.admin.must_change_credentials&&name!=='password'){notify('首次登录请先修改默认密码。',true);name='password';}
  for (const el of document.querySelectorAll('.panel')) el.hidden=el.id!=='panel-'+name;
  for (const el of document.querySelectorAll('[data-panel]')) {
    el.classList.toggle('active',el.dataset.panel===name);
    if (el.dataset.panel===name) el.setAttribute('aria-current','page'); else el.removeAttribute('aria-current');
  }
  $('panel-title').textContent=panelCopy[name][0]; $('panel-description').textContent=panelCopy[name][1];
  document.querySelector('.save-actions').hidden=['admins','password','analytics'].includes(name);
  $('template-control').hidden = name !== 'content';
  if (name === 'content') preview();
  else {
    $('preview-hero-video').pause();
    $('catalog-preview').contentDocument?.querySelector('video')?.pause();
  }
  if (name === 'sample-lead') loadSampleLeads();
  if(name==='admins'&&state.admin.role==='super')operation(refreshUsers);
}
function initPageNavigation(savePage) {
  const dialog = $('page-switch-dialog');
  let destination;
  document.querySelector('.site-page-menu').addEventListener('click', event => {
    const link = event.target.closest('.site-page-links a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.altKey || event.ctrlKey ||
        event.metaKey || event.shiftKey || !dirty) return;
    event.preventDefault();
    if (busy) {
      notify('正在处理当前操作，请稍后切换页面。');
      return;
    }
    destination = link.href;
    dialog.showModal();
  });
  $('page-switch-cancel').onclick = () => dialog.close();
  $('page-switch-discard').onclick = () => {
    dialog.close();
    dirty = false;
    location.assign(destination);
  };
  $('page-switch-save').onclick = () => {
    const nextPage = destination;
    dialog.close();
    operation(async () => {
      await savePage();
      location.assign(nextPage);
    });
  };
}
async function init() {
  document.querySelector('.domain').textContent = location.host;
  const publicUrl = $('page-public-url');
  if (publicUrl) publicUrl.textContent = publicUrl.href;
  for (const key of ['title_weight','body_weight']) {
    for(let weight=100;weight<=900;weight+=100){const option=node('option',weight+({'400':' 常规','700':' 粗体','800':' 特粗'}[weight]||''));option.value=weight;$(key).append(option);}
  }
  state=await api();
  headerVideoDraft = {...state.settings.header_videos};
  applySiteName();
  initBrandEditor();
  initPageNameEditors();
  for (const key of settingsFields) $(key).value=state.settings[key];
  for (const key of booleanFields) $(key).checked=state.settings[key];
  if ($('head_code')) {
    $('head_code').value = state.settings.head_code;
    $('head_code').addEventListener('input', changed);
  }
  if (!state.admin.must_change_credentials) {
    productDetails = initProductDetails(state.settings.product_details);
    catalogEditor = initCatalogEditor();
    catalogEditor.show(state.settings.page_template);
    initHeaderVideoEditor();
    $('page_template').addEventListener('change', () => {
      catalogEditor.show($('page_template').value);
      renderHeaderVideoPicker();
      changed();
    });
  }
  $('message-text').value=state.settings.message;
  $('role-label').textContent=state.admin.username+' · '+(state.admin.role==='super'?'超级管理员':'普通管理员');
  $('new-own-username').value=state.admin.username;
  $('first-login-notice').hidden=!state.admin.must_change_credentials;
  document.querySelectorAll('.nav-item').forEach(button=>{button.disabled=!!state.admin.must_change_credentials;});
  if(state.admin.role==='super'){$('admin-nav').hidden=false;$('update-nav').hidden=false;}
  initAccounts();
  renderImages();renderNumbers(state.settings.numbers);preview();updateSave();
  $('editor').inert=false;$('editor').setAttribute('aria-busy','false');
  for(const key of [...settingsFields.filter(key => key !== 'page_template'),...booleanFields,'message-text']) $(key).addEventListener('input',changed);
  for(const el of document.querySelectorAll('[data-panel]'))el.onclick=()=>switchPanel(el.dataset.panel);
  $('sample-lead-refresh').onclick = () => loadSampleLeads(sampleLeadPage);
  $('sample-lead-prev').onclick = () => loadSampleLeads(sampleLeadPage - 1);
  $('sample-lead-next').onclick = () => loadSampleLeads(sampleLeadPage + 1);
  $('show-library').onclick=()=>{$('library').hidden=!$('library').hidden;};
  $('upload-trigger').onclick=()=>$('image-upload').click();
  $('add-number').onclick=()=>{const numbers=settings().numbers;if(numbers.length<10){numbers.push('');renderNumbers(numbers);changed();$('number-list').lastElementChild.querySelector('input').focus();}};
  const savePage = async () => {
    const s=settings();
    if(s.images.length<1)throw new Error('请添加至少 1 张头图。');
    for(const key of settingsFields){
      if(!$(key).checkValidity()){
        if ($(key).getClientRects().length) $(key).reportValidity();
        if (key === 'sample_lead_button_text') throw new Error('请填写 1–100 字的留资文案。');
        throw new Error('请检查字号、字重和文字长度。');
      }
    }
    for (const [content, name] of [[s.dark_single_template, '深色单品'], [s.catalog_template, '深色产品展示']]) {
      if (content && !content.brand.trim()) {
        throw new Error('请填写「' + name + '」的品牌名称。');
      }
    }
    const result = await api('save', {settings:s,version:state.version});
    s.product_details = result.product_details;
    s.catalog_template = result.catalog_template;
    s.dark_single_template = result.dark_single_template;
    $('sample_lead_button_text').value = s.sample_lead_button_text = result.sample_lead_button_text;
    s.sample_lead_title = result.sample_lead_button_text;
    if ($('head_code')) $('head_code').value = s.head_code = s.head_code.trim();
    state.settings = s;
    headerVideoDraft = {...s.header_videos};
    state.version = result.version;
    state.page = result.page;
    productDetails?.published(result.product_details);
    catalogEditor?.published(s);
    applySiteName();
    dirty = false;
    preview();
    notify('已保存，网站内容已生效。');
  };
  $('save').onclick=()=>operation(savePage);
  initPageNavigation(savePage);
  $('new-page').onclick=()=>operation(async()=>{
    if (dirty && !confirm('当前有未保存的修改。放弃这些修改并新建页面？')) return;
    const result = await api('create_page', {version:state.version});
    dirty = false;
    location.assign(result.page.admin_url);
  });
  const deletePage = $('delete-page');
  if (deletePage) deletePage.onclick = () => operation(async () => {
    if (!confirm('删除「' + state.page.name + '」？页面内容和联系设置将被删除，前台链接会立即失效。')) return;
    await api('delete_page', {version:state.version});
    dirty = false;
    location.replace('/admin/');
  });
  $('image-upload').onchange = event => {
    const files = [...event.target.files]; event.target.value = '';
    if (!files.length) return;
    const videos = files.filter(file => file.type.startsWith('video/') || /\.(mp4|webm)$/i.test(file.name));
    const images = files.filter(file => !videos.includes(file));
    if (videos.length > 1) return notify('每次请选择一个头部视频。', true);
    if (state.settings.images.length + images.length > 12) return notify('最多展示 12 张头图，请先移除部分图片。', true);
    const template = $('page_template').value;
    operation(async () => {
      let added = 0;
      try {
        for (const file of images) {
          if (file.size > 8 * 1024 * 1024) throw new Error(file.name + ' 超过 8MB，请压缩后重试。');
          const data = new FormData(); data.append('image', file);
          const result = await api('upload', data, true);
          state.assets.push(result.image);
          state.settings.images.push(result.image);
          added++;
          renderImages();
          changed();
        }
        if (videos.length) await uploadHeaderVideo(videos[0], template);
        const uploaded = [added ? added + ' 张图片' : '', videos.length ? '1 个视频' : ''].filter(Boolean).join('和');
        notify('已上传 ' + uploaded + '。点击「保存并生效」发布。');
      } catch (error) {
        throw new Error(error.message + (added ? ' 已成功添加 ' + added + ' 张图片，可保存或继续上传。' : ''));
      }
    });
  };
  $('logout').onclick=()=>operation(async()=>{if(dirty&&!confirm('有未保存修改，仍然退出？'))return;await api('logout',{});dirty=false;location.replace('/admin/');});
  window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue='';}});
  if(state.admin.must_change_credentials){switchPanel('password');$('old-password').focus();}
  else {
    const initialPanel = new URLSearchParams(location.search).get('panel');
    if (initialPanel === 'contact' || initialPanel === 'sample-lead') switchPanel(initialPanel);
  }
}
init().catch(e=>{notify(e.message,true);$('save-state').textContent='载入失败，请刷新重试';});
