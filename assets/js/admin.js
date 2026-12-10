/* 夭获博客 · 后台交互 */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var YH = window.YH || {};
  var base = (YH.base || '/').replace(/\/+$/, '') + '/';
  var flash = window.YHFlash || function () {};

  /* 侧栏（移动端） */
  var side = $('#adminSide');
  var menuBtn = $('[data-admin-menu]');
  if (menuBtn && side) {
    menuBtn.addEventListener('click', function () { side.classList.toggle('is-open'); });
    document.addEventListener('click', function (e) {
      if (window.innerWidth > 900) return;
      if (side.classList.contains('is-open') && !side.contains(e.target) && !menuBtn.contains(e.target)) {
        side.classList.remove('is-open');
      }
    });
  }

  /* 删除确认 */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.matches('[data-confirm]')) {
      var msg = form.getAttribute('data-confirm') || '确定要删除吗？此操作不可恢复。';
      if (!window.confirm(msg)) e.preventDefault();
    }
  });
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-confirm-click]');
    if (btn && !window.confirm(btn.getAttribute('data-confirm-click'))) e.preventDefault();
  });

  /* 筛选自动提交 */
  $$('[data-auto-submit]').forEach(function (el) {
    el.addEventListener('change', function () { el.form && el.form.submit(); });
  });

  /* 复制 */
  $$('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var text = btn.getAttribute('data-copy');
      if (navigator.clipboard) navigator.clipboard.writeText(text).then(function () { flash('已复制'); });
    });
  });

  /* ================= 文章编辑器 ================= */
  var form = $('#postForm');
  if (!form) return;

  var md = $('#mdEditor');
  var htmlEditor = $('#htmlEditor');
  var previewPane = $('#previewPane');
  var layout = $('#editorLayout');
  var formatInput = $('#formatInput');
  var titleInput = $('#postTitle');
  var stateEl = $('#autosaveState');
  var wordEl = $('#wordCount');
  var postId = form.getAttribute('data-id') || 'new';
  var storeKey = 'yh-draft-' + postId;

  function currentMode() { return formatInput.value === 'html' ? 'html' : 'markdown'; }
  function setMode(mode) {
    formatInput.value = mode;
    $$('[data-mode]').forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-mode') === mode); });
    if (mode === 'html') {
      md.hidden = true;
      htmlEditor.hidden = false;
      if (!htmlEditor.innerHTML.trim()) htmlEditor.innerHTML = md.value;
    } else {
      htmlEditor.hidden = true;
      md.hidden = false;
    }
    updateCount();
  }
  $$('[data-mode]').forEach(function (b) {
    b.addEventListener('click', function () { setMode(b.getAttribute('data-mode')); });
  });

  function contentValue() {
    return currentMode() === 'html' ? htmlEditor.innerHTML : md.value;
  }
  function setContent(value) {
    if (currentMode() === 'html') htmlEditor.innerHTML = value || '';
    else md.value = value || '';
    updateCount();
  }
  function updateCount() {
    var text = currentMode() === 'html' ? htmlEditor.innerText : md.value;
    text = (text || '').replace(/\s+/g, ' ').trim();
    var len = text.length;
    if (wordEl) wordEl.textContent = len + ' 字 · 约 ' + Math.max(1, Math.ceil(len / 400)) + ' 分钟';
  }
  md.addEventListener('input', updateCount);
  if (htmlEditor) htmlEditor.addEventListener('input', updateCount);

  /* 工具条 */
  function surround(before, after) {
    if (currentMode() === 'html') {
      document.execCommand('bold');
      return;
    }
    var start = md.selectionStart;
    var end = md.selectionEnd;
    var sel = md.value.slice(start, end) || '文本';
    md.value = md.value.slice(0, start) + before + sel + after + md.value.slice(end);
    md.selectionStart = start + before.length;
    md.selectionEnd = start + before.length + sel.length;
    md.focus();
    updateCount();
  }
  function insertAtCursor(text) {
    if (currentMode() === 'html') {
      htmlEditor.focus();
      document.execCommand('insertText', false, text);
      return;
    }
    var start = md.selectionStart;
    md.value = md.value.slice(0, start) + text + md.value.slice(md.selectionEnd);
    md.selectionStart = md.selectionEnd = start + text.length;
    md.focus();
    updateCount();
  }
  var commands = {
    bold: function () { currentMode() === 'html' ? document.execCommand('bold') : surround('**', '**'); },
    italic: function () { currentMode() === 'html' ? document.execCommand('italic') : surround('*', '*'); },
    h2: function () {
      if (currentMode() === 'html') { document.execCommand('formatBlock', false, 'h2'); return; }
      insertAtCursor('\n## 小标题\n');
    },
    quote: function () {
      if (currentMode() === 'html') { document.execCommand('formatBlock', false, 'blockquote'); return; }
      insertAtCursor('\n> 引用\n');
    },
    list: function () {
      if (currentMode() === 'html') { document.execCommand('insertUnorderedList'); return; }
      insertAtCursor('\n- 列表项\n- 列表项\n');
    },
    code: function () {
      if (currentMode() === 'html') {
        document.execCommand('insertHTML', false, '<pre><code>代码</code></pre>');
        return;
      }
      insertAtCursor('\n```\n代码\n```\n');
    },
    link: function () {
      var url = window.prompt('链接地址', 'https://');
      if (!url) return;
      if (currentMode() === 'html') { document.execCommand('createLink', false, url); return; }
      surround('[', '](' + url + ')');
    }
  };
  $$('[data-cmd]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var fn = commands[btn.getAttribute('data-cmd')];
      if (fn) fn();
    });
  });

  /* 图片上传 */
  var imageInput = $('#imageInput');
  $$('[data-insert-image]').forEach(function (btn) {
    btn.addEventListener('click', function () { imageInput && imageInput.click(); });
  });
  if (imageInput) {
    imageInput.addEventListener('change', function () {
      var file = imageInput.files && imageInput.files[0];
      if (!file) return;
      var fd = new FormData();
      fd.append('file', file);
      fd.append('_token', YH.csrf);
      flash('正在上传…');
      fetch((YH.admin || (base + 'admin')) + '/upload', {
        method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function (r) { return r.json(); }).then(function (data) {
        if (!data.ok) { flash(data.message || '上传失败', 'error'); return; }
        insertAtCursor(currentMode() === 'html'
          ? '<img src="' + data.url + '" alt="">'
          : '\n![' + (file.name || '图片') + '](' + data.url + ')\n');
        flash('图片已插入');
      }).catch(function () { flash('上传失败', 'error'); });
      imageInput.value = '';
    });
  }

  /* 拖拽插入图片 */
  if (md) {
    md.addEventListener('dragover', function (e) { e.preventDefault(); });
    md.addEventListener('drop', function (e) {
      e.preventDefault();
      var file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
      if (!file || !/^image\//.test(file.type)) return;
      var fd = new FormData();
      fd.append('file', file);
      fd.append('_token', YH.csrf);
      fetch((YH.admin || (base + 'admin')) + '/upload', {
        method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function (r) { return r.json(); }).then(function (data) {
        if (data.ok) insertAtCursor('\n![' + (file.name || '图片') + '](' + data.url + ')\n');
      });
    });
  }

  /* 预览（服务端渲染，保证所见即所得） */
  var previewBtn = $('#previewBtn');
  if (previewBtn) {
    previewBtn.addEventListener('click', function () {
      var showing = layout.classList.toggle('is-preview');
      previewBtn.classList.toggle('is-active', showing);
      if (!showing) return;
      previewPane.innerHTML = '<p class="admin-muted">渲染中…</p>';
      var fd = new FormData();
      fd.append('content', contentValue());
      fd.append('format', currentMode());
      fd.append('_token', YH.csrf);
      fetch((YH.admin || (base + 'admin')) + '/preview', {
        method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function (r) { return r.json(); }).then(function (data) {
        previewPane.innerHTML = data.html || '';
      }).catch(function () { previewPane.innerHTML = '<p class="admin-muted">预览失败</p>'; });
    });
  }

  /* 自动保存 */
  function saveDraft() {
    try {
      localStorage.setItem(storeKey, JSON.stringify({
        title: titleInput ? titleInput.value : '',
        content: contentValue(),
        format: currentMode(),
        ts: Date.now()
      }));
      if (stateEl) stateEl.textContent = '草稿已自动保存 ' + new Date().toLocaleTimeString('zh-CN', { hour: '2-digit', minute: '2-digit' });
    } catch (e) {}
  }
  setInterval(saveDraft, 30000);
  ['input', 'change'].forEach(function (ev) {
    form.addEventListener(ev, function () { if (stateEl) stateEl.textContent = '有未保存的修改'; });
  });

  /* 恢复提示 */
  try {
    var saved = JSON.parse(localStorage.getItem(storeKey) || 'null');
    if (saved && saved.ts && (Date.now() - saved.ts) < 86400000 * 3) {
      var banner = $('#autosaveBanner');
      if (banner && (saved.content !== contentValue() || saved.title !== (titleInput ? titleInput.value : ''))) {
        banner.hidden = false;
        var info = banner.querySelector('[data-draft-time]');
        if (info) info.textContent = new Date(saved.ts).toLocaleString('zh-CN');
        banner.querySelector('[data-draft-restore]').addEventListener('click', function () {
          if (titleInput) titleInput.value = saved.title || '';
          setMode(saved.format || 'markdown');
          setContent(saved.content || '');
          banner.hidden = true;
          flash('已恢复自动保存的内容');
        });
        banner.querySelector('[data-draft-discard]').addEventListener('click', function () {
          localStorage.removeItem(storeKey);
          banner.hidden = true;
        });
      }
    }
  } catch (e) {}

  /* 保存快捷键 */
  document.addEventListener('keydown', function (e) {
    var meta = e.ctrlKey || e.metaKey;
    if (meta && e.key.toLowerCase() === 's') {
      e.preventDefault();
      saveDraft();
      form.submit();
    }
    if (meta && e.key === 'Enter') {
      e.preventDefault();
      saveDraft();
      form.submit();
    }
  });

  /* 提交前同步 */
  form.addEventListener('submit', function () {
    saveDraft();
    if (currentMode() === 'html') {
      md.value = htmlEditor.innerHTML;
    }
  });

  /* 封面预览 */
  var coverInput = $('#coverInput');
  var coverPreview = $('#coverPreview');
  if (coverInput && coverPreview) {
    coverInput.addEventListener('change', function () {
      var file = coverInput.files && coverInput.files[0];
      if (!file) return;
      var reader = new FileReader();
      reader.onload = function () {
        coverPreview.innerHTML = '<img src="' + reader.result + '" alt="">';
      };
      reader.readAsDataURL(file);
    });
  }

  /* 标签快捷添加 */
  $$('[data-add-tag]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = $('#tagsInput');
      if (!input) return;
      var name = btn.getAttribute('data-add-tag');
      var parts = input.value.split(/[,，]/).map(function (s) { return s.trim(); }).filter(Boolean);
      if (parts.indexOf(name) === -1) parts.push(name);
      input.value = parts.join(', ');
      flash('已添加标签：' + name);
    });
  });

  setMode(currentMode());
  updateCount();
})();

/* ---------- 章节拖拽排序 ---------- */
(function () {
  var list = document.querySelector('[data-sortable]');
  if (!list) return;
  var endpoint = list.getAttribute('data-endpoint');
  var bookId = list.getAttribute('data-book');
  var dragging = null;

  list.addEventListener('dragstart', function (e) {
    var item = e.target.closest('.sortable-item');
    if (!item) return;
    dragging = item;
    item.classList.add('is-dragging');
    e.dataTransfer.effectAllowed = 'move';
  });
  list.addEventListener('dragend', function () {
    if (dragging) dragging.classList.remove('is-dragging');
    dragging = null;
    list.querySelectorAll('.sortable-item').forEach(function (el) { el.classList.remove('is-over'); });
  });
  list.addEventListener('dragover', function (e) {
    e.preventDefault();
    var over = e.target.closest('.sortable-item');
    if (!over || over === dragging) return;
    over.classList.add('is-over');
    var rect = over.getBoundingClientRect();
    var after = (e.clientY - rect.top) > rect.height / 2;
    if (after) over.parentNode.insertBefore(dragging, over.nextSibling);
    else over.parentNode.insertBefore(dragging, over);
  });
  list.addEventListener('dragleave', function (e) {
    var over = e.target.closest('.sortable-item');
    if (over) over.classList.remove('is-over');
  });
  list.addEventListener('drop', function (e) {
    e.preventDefault();
    var items = Array.prototype.slice.call(list.querySelectorAll('.sortable-item'));
    items.forEach(function (el, i) {
      var no = el.querySelector('.sort-no');
      if (no) no.textContent = i + 1;
    });
    var fd = new FormData();
    fd.append('book_id', bookId);
    fd.append('order', items.map(function (el) { return el.getAttribute('data-id'); }).join(','));
    fd.append('_token', YH.csrf);
    fetch(endpoint, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.ok) { if (window.YHFlash) YHFlash('顺序已保存'); }
        else if (window.YHFlash) YHFlash('排序失败', 'error');
      });
  });
})();

/* ---------- 相册批量上传 ---------- */
(function () {
  var zone = document.getElementById('photoUpload');
  if (!zone) return;
  var input = zone.querySelector('input[type="file"]');
  var endpoint = zone.getAttribute('data-endpoint');
  var albumId = zone.getAttribute('data-album');
  var label = zone.querySelector('strong');
  if (!input || !endpoint) return;

  zone.addEventListener('click', function (e) {
    if (e.target !== input) input.click();
  });
  input.addEventListener('change', function () { upload(input.files); });
  ['dragover', 'dragenter'].forEach(function (ev) {
    zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('is-drag'); });
  });
  ['dragleave', 'drop'].forEach(function (ev) {
    zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('is-drag'); });
  });
  zone.addEventListener('drop', function (e) {
    if (e.dataTransfer && e.dataTransfer.files.length) upload(e.dataTransfer.files);
  });

  function upload(files) {
    if (!files || !files.length) return;
    var fd = new FormData();
    fd.append('album_id', albumId);
    fd.append('_token', YH.csrf);
    for (var i = 0; i < files.length; i++) fd.append('files[]', files[i]);
    if (label) label.textContent = '正在上传 ' + files.length + ' 张…';
    fetch(endpoint, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.ok) { location.reload(); return; }
        if (window.YHFlash) YHFlash(data.message || '上传失败', 'error');
        if (label) label.textContent = '点击选择照片，或拖到这里';
      })
      .catch(function () {
        if (window.YHFlash) YHFlash('上传失败', 'error');
        if (label) label.textContent = '点击选择照片，或拖到这里';
      });
  }
})();

/* ---------- 照片说明快捷定位 ---------- */
(function () {
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-caption-edit]');
    if (!btn) return;
    var row = document.getElementById('caption-' + btn.getAttribute('data-caption-edit'));
    if (!row) return;
    row.scrollIntoView({ behavior: 'smooth', block: 'center' });
    var input = row.querySelector('input[name="caption"]');
    if (input) { input.focus(); input.select(); }
  });
})();
