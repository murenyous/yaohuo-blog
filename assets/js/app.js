/* 夭获博客 · 前台交互 */
(function () {
  'use strict';

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  var html = document.documentElement;
  var YH = window.YH || {};
  var base = (YH.base || '/').replace(/\/+$/, '') + '/';

  var store = {
    get: function (k, d) { try { var v = localStorage.getItem(k); return v === null ? d : v; } catch (e) { return d; } },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} },
    del: function (k) { try { localStorage.removeItem(k); } catch (e) {} }
  };

  /* ---------------- 提示条 ---------------- */
  var snackTimer = null;
  function flash(message, type) {
    var el = $('#snackbar');
    if (!el) return;
    el.textContent = message;
    el.className = 'snackbar is-show' + (type === 'error' ? ' is-error' : '');
    clearTimeout(snackTimer);
    snackTimer = setTimeout(function () { el.classList.remove('is-show'); }, 3400);
  }
  window.YHFlash = flash;

  (function initFlash() {
    var data = $('#flash-data');
    if (!data) return;
    try {
      var list = JSON.parse(data.getAttribute('data-flash') || '[]');
      list.forEach(function (item, i) {
        setTimeout(function () { flash(item.message, item.type === 'error' ? 'error' : 'success'); }, i * 400);
      });
    } catch (e) {}
  })();

  /* ---------------- 主题（配色由后台配置，这里只保留明暗切换） ---------------- */
  var mq = window.matchMedia ? matchMedia('(prefers-color-scheme: dark)') : null;
  function resolveMode(mode) {
    if (mode === 'auto') return mq && mq.matches ? 'dark' : 'light';
    return mode === 'dark' ? 'dark' : 'light';
  }
  function applyTheme() {
    var mode = store.get('yh-mode', YH.mode || 'auto');
    var seed = store.get('yh-seed', YH.defaultSeed || 'zhusha');
    var resolved = resolveMode(mode);
    html.setAttribute('data-theme', resolved);
    html.setAttribute('data-seed', seed);
    html.style.colorScheme = resolved;
    var isDark = resolved === 'dark';
    $$('[data-theme-toggle]').forEach(function (btn) {
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
      var state = btn.querySelector('.side-theme-state');
      if (state) state.textContent = isDark ? '开' : '关';
      var iconBox = btn.querySelector('.side-theme-icon');
      if (iconBox) iconBox.innerHTML = '<svg class="icon" aria-hidden="true"><use href="#i-' + (isDark ? 'sun' : 'moon') + '"></use></svg>';
    });
  }
  if (mq && mq.addEventListener) {
    mq.addEventListener('change', function () {
      if (store.get('yh-mode', 'auto') === 'auto') applyTheme();
    });
  }
  applyTheme();

  $$('[data-theme-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = resolveMode(store.get('yh-mode', 'auto')) === 'dark' ? 'light' : 'dark';
      store.set('yh-mode', next);
      applyTheme();
    });
  });

  /* ---------------- 侧边栏 ---------------- */
  var sideEl = $('#siteSide');
  var sideScrim = $('#sideScrim');
  function setSide(open) {
    if (!sideEl) return;
    sideEl.classList.toggle('is-open', open);
    if (sideScrim) sideScrim.hidden = !open;
    document.body.classList.toggle('side-open', open);
    if (open) {
      var input = sideEl.querySelector('input[type="search"]');
      if (input) setTimeout(function () { input.focus(); }, 260);
    }
  }
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-open="side"]')) { e.preventDefault(); setSide(true); return; }
    if (e.target.closest('[data-close="side"]')) { e.preventDefault(); setSide(false); return; }
    if (sideScrim && e.target === sideScrim) { setSide(false); return; }
    if (sideEl && sideEl.classList.contains('is-open') && e.target.closest('.side-nav a, .side-foot a')) {
      setSide(false);
    }
  });
  window.addEventListener('resize', function () {
    if (window.innerWidth > 980) setSide(false);
  });
  /* ---------------- 面板（抽屉 / 对话框） ---------------- */
  var panels = {
    'reader-settings': function () { return $('#readerSheet'); },
    toc: function () { return $('#tocSheet'); }
  };
  function lockScroll(lock) {
    document.body.style.overflow = lock ? 'hidden' : '';
  }
  function openPanel(name) {

    if (name === 'chapters') {
      var cd = $('#chapterDrawer');
      if (cd) { cd.hidden = false; lockScroll(true); }
      return;
    }
    var el = panels[name] && panels[name]();
    if (el && el.showModal) {
      // 同一时间只保留一个弹层，避免叠加
      Array.prototype.slice.call(document.querySelectorAll('dialog.sheet[open]')).forEach(function (d) {
        if (d !== el) d.close();
      });
      el.showModal();
    }
  }
  function closePanel(name) {

    if (name === 'chapters') {
      var cd = $('#chapterDrawer');
      if (cd) { cd.hidden = true; lockScroll(false); }
      return;
    }
    var el = panels[name] && panels[name]();
    if (el && el.open) el.close();
  }
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-open]');
    if (opener) {
      e.preventDefault();
      openPanel(opener.getAttribute('data-open'));
      return;
    }
    var closer = e.target.closest('[data-close]');
    if (closer) {
      e.preventDefault();
      var href = closer.getAttribute('href') || '';
      closePanel(closer.getAttribute('data-close'));
      if (href.charAt(0) === '#') {
        var target = document.getElementById(href.slice(1));
        if (target) {
          setTimeout(function () { target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 80);
        }
      }
    }
  });
  $$('dialog.sheet').forEach(function (dlg) {
    dlg.addEventListener('click', function (e) {
      if (e.target === dlg) dlg.close();
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      var drawer = $('#drawer');
      if (drawer && !drawer.hidden) { drawer.hidden = true; lockScroll(false); }
      var cd = $('#chapterDrawer');
      if (cd && !cd.hidden) { cd.hidden = true; lockScroll(false); }
    }
    if (e.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName)) {
      var search = $('#searchSheet');
      if (search && !search.open) { e.preventDefault(); openPanel('search'); }
    }
  });

  /* ---------------- 顶栏 / 回顶 FAB ---------------- */
  var appBar = $('#appBar');
  var toTop = $('#toTop');
  function onScroll() {
    var y = window.scrollY || 0;
    if (appBar) appBar.classList.toggle('is-scrolled', y > 8);
    if (toTop) toTop.hidden = y < 600;
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
  if (toTop) {
    toTop.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  /* ---------------- 点赞 ---------------- */
  $$('[data-like-type]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (btn.classList.contains('is-liked')) return;
      var fd = new FormData();
      fd.append('type', btn.getAttribute('data-like-type'));
      fd.append('id', btn.getAttribute('data-like-id'));
      fd.append('_token', YH.csrf || '');
      fetch(base + 'like', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (!data.ok) { flash(data.message || '操作失败', 'error'); return; }
          btn.classList.add('is-liked');
          var count = btn.querySelector('.like-count');
          if (count) count.textContent = data.likes;
          var text = btn.querySelector('.like-text');
          if (text) text.textContent = '已喜欢';
        })
        .catch(function () { flash('网络不太行，稍后再试', 'error'); });
    });
  });

  /* ---------------- 分享 ---------------- */
  $$('[data-share]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var url = location.href;
      if (navigator.share) {
        navigator.share({ title: document.title, url: url }).catch(function () {});
        return;
      }
      if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(function () { flash('链接已复制'); });
      } else {
        flash(url);
      }
    });
  });

  /* ---------------- 评论回复 ---------------- */
  var commentForm = $('[data-comment-form]');
  if (commentForm) {
    var parentInput = commentForm.querySelector('[data-parent-input]');
    var replyHint = commentForm.querySelector('[data-reply-hint]');
    var replyName = commentForm.querySelector('[data-reply-name]');
    document.addEventListener('click', function (e) {
      var replyBtn = e.target.closest('[data-reply]');
      if (replyBtn) {
        if (parentInput) parentInput.value = replyBtn.getAttribute('data-reply');
        if (replyHint) replyHint.hidden = false;
        if (replyName) replyName.textContent = replyBtn.getAttribute('data-reply-name') || '';
        commentForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
        var ta = commentForm.querySelector('textarea');
        if (ta) setTimeout(function () { ta.focus(); }, 320);
        return;
      }
      var cancel = e.target.closest('[data-reply-cancel]');
      if (cancel) {
        if (parentInput) parentInput.value = '0';
        if (replyHint) replyHint.hidden = true;
      }
    });
  }

  /* ---------------- 代码复制 ---------------- */
  function initCodeCopy() {
    $$('.prose pre').forEach(function (pre) {
      var code = pre.querySelector('code');
      if (!code) return;
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'copy-code';
      btn.textContent = '复制';
      btn.addEventListener('click', function () {
        var text = code.innerText;
        if (navigator.clipboard) {
          navigator.clipboard.writeText(text).then(function () {
            btn.textContent = '已复制';
            setTimeout(function () { btn.textContent = '复制'; }, 1600);
          });
        }
      });
      pre.appendChild(btn);
    });
  }
  initCodeCopy();

  /* ---------------- 图片查看器 ---------------- */
  var viewer = null;
  function ensureViewer() {
    if (viewer) return viewer;
    viewer = document.createElement('div');
    viewer.className = 'lightbox';
    viewer.hidden = true;
    viewer.innerHTML = '<button class="lightbox-close" type="button" aria-label="关闭">✕</button>'
      + '<button class="lightbox-prev" type="button" aria-label="上一张">‹</button>'
      + '<img class="lightbox-img" alt="">'
      + '<button class="lightbox-next" type="button" aria-label="下一张">›</button>'
      + '<p class="lightbox-caption"></p>';
    document.body.appendChild(viewer);
    viewer.querySelector('.lightbox-close').addEventListener('click', closeViewer);
    viewer.addEventListener('click', function (e) { if (e.target === viewer) closeViewer(); });
    return viewer;
  }
  var viewerItems = [];
  var viewerIndex = 0;
  function renderViewer() {
    if (!viewer) return;
    var item = viewerItems[viewerIndex];
    if (!item) return;
    viewer.querySelector('.lightbox-img').src = item.src;
    viewer.querySelector('.lightbox-caption').textContent = item.caption || '';
    viewer.querySelector('.lightbox-prev').style.visibility = viewerItems.length > 1 ? 'visible' : 'hidden';
    viewer.querySelector('.lightbox-next').style.visibility = viewerItems.length > 1 ? 'visible' : 'hidden';
  }
  function openViewer(items, index) {
    ensureViewer();
    viewerItems = items;
    viewerIndex = index || 0;
    renderViewer();
    viewer.hidden = false;
    document.body.style.overflow = 'hidden';
  }
  function closeViewer() {
    if (!viewer) return;
    viewer.hidden = true;
    document.body.style.overflow = '';
  }
  function stepViewer(delta) {
    if (!viewerItems.length) return;
    viewerIndex = (viewerIndex + delta + viewerItems.length) % viewerItems.length;
    renderViewer();
  }
  document.addEventListener('keydown', function (e) {
    if (!viewer || viewer.hidden) return;
    if (e.key === 'Escape') closeViewer();
    if (e.key === 'ArrowLeft') stepViewer(-1);
    if (e.key === 'ArrowRight') stepViewer(1);
  });
  document.addEventListener('click', function (e) {
    var prev = e.target.closest('.lightbox-prev');
    if (prev) { stepViewer(-1); return; }
    var next = e.target.closest('.lightbox-next');
    if (next) { stepViewer(1); return; }
  });

  var galleryLinks = $$('[data-lightbox]');
  if (galleryLinks.length) {
    galleryLinks.forEach(function (link, i) {
      link.addEventListener('click', function (e) {
        e.preventDefault();
        var items = galleryLinks.map(function (a) {
          return { src: a.getAttribute('href'), caption: a.getAttribute('data-caption') || '' };
        });
        openViewer(items, i);
      });
    });
  }
  $$('.prose img').forEach(function (img) {
    img.addEventListener('click', function () {
      openViewer([{ src: img.getAttribute('src'), caption: img.getAttribute('alt') || '' }], 0);
    });
  });

  /* ---------------- 目录高亮 ---------------- */
  (function initToc() {
    var links = $$('.toc-list a');
    if (!links.length || !('IntersectionObserver' in window)) return;
    var map = {};
    var targets = [];
    links.forEach(function (a) {
      var id = a.getAttribute('href').slice(1);
      var el = document.getElementById(id);
      if (el) { map[id] = a; targets.push(el); }
    });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        links.forEach(function (a) { a.classList.remove('is-active'); });
        var a = map[entry.target.id];
        if (a) a.classList.add('is-active');
      });
    }, { rootMargin: '-90px 0px -65% 0px' });
    targets.forEach(function (t) { io.observe(t); });
  })();

  /* ---------------- 阅读进度 / 阅读设置 ---------------- */
  var reader = $('#reader');
  if (reader) {
    var bar = $('#readerProgress');
    reader.setAttribute('data-size', store.get('yh-rsize', 'md'));
    reader.setAttribute('data-bg', store.get('yh-rbg', 'paper'));
    function paintReaderSettings() {
      $$('[data-reader-size] [data-size]').forEach(function (b) {
        b.classList.toggle('is-active', b.getAttribute('data-size') === reader.getAttribute('data-size'));
      });
      $$('[data-reader-bg] [data-bg]').forEach(function (b) {
        b.classList.toggle('is-active', b.getAttribute('data-bg') === reader.getAttribute('data-bg'));
      });
    }
    paintReaderSettings();
    $$('[data-reader-size] [data-size]').forEach(function (b) {
      b.addEventListener('click', function () {
        reader.setAttribute('data-size', b.getAttribute('data-size'));
        store.set('yh-rsize', b.getAttribute('data-size'));
        paintReaderSettings();
      });
    });
    $$('[data-reader-bg] [data-bg]').forEach(function (b) {
      b.addEventListener('click', function () {
        reader.setAttribute('data-bg', b.getAttribute('data-bg'));
        store.set('yh-rbg', b.getAttribute('data-bg'));
        paintReaderSettings();
      });
    });
    function paintProgress() {
      var rect = reader.getBoundingClientRect();
      var total = reader.offsetHeight - window.innerHeight;
      var passed = Math.min(Math.max(-rect.top, 0), Math.max(total, 1));
      if (bar) bar.style.width = (passed / Math.max(total, 1) * 100) + '%';
    }
    window.addEventListener('scroll', paintProgress, { passive: true });
    paintProgress();
  }

  /* ---------------- KaTeX（按需） ---------------- */
  function loadCss(href) {
    var link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = href;
    document.head.appendChild(link);
  }
  function loadScript(src) {
    return new Promise(function (resolve, reject) {
      var s = document.createElement('script');
      s.src = src;
      s.async = true;
      s.onload = resolve;
      s.onerror = reject;
      document.head.appendChild(s);
    });
  }
  (function initMath() {
    var prose = document.querySelector('.prose');
    if (!prose) return;
    var text = prose.textContent || '';
    // $$...$$、\(...\)、\[...\] 直接触发；$...$ 需避免把代码里的变量名当成公式
    var hasMath = /\$\$[\s\S]+?\$\$|\\\(|\\\[/.test(text)
      || /(?<![\w$])\$(?![\s$])[^$\n]{1,120}?(?<![\s$])\$(?![\w$])/.test(text);
    if (!hasMath) return;
    loadCss(base + 'assets/vendor/katex/katex.min.css');
    loadScript(base + 'assets/vendor/katex/katex.min.js')
      .then(function () { return loadScript(base + 'assets/vendor/katex/contrib/auto-render.min.js'); })
      .then(function () {
        if (typeof renderMathInElement !== 'function') return;
        renderMathInElement(prose, {
          delimiters: [
            { left: '$$', right: '$$', display: true },
            { left: '$', right: '$', display: false },
            { left: '\\(', right: '\\)', display: false },
            { left: '\\[', right: '\\]', display: true }
          ],
          throwOnError: false
        });
      })
      .catch(function () {});
  })();

  /* ---------------- Prism（按需） ---------------- */
  (function initPrism() {
    var codes = $$('.prose pre code[class*="language-"]');
    if (!codes.length) return;
    var supported = ['php', 'javascript', 'css', 'markup', 'json', 'bash', 'python', 'sql', 'markdown', 'typescript', 'yaml', 'nginx', 'docker', 'go', 'rust'];
    var need = {};
    codes.forEach(function (c) {
      var m = c.className.match(/language-([\w+-]+)/);
      if (m && supported.indexOf(m[1]) !== -1) need[m[1]] = true;
    });
    loadScript(base + 'assets/vendor/prism/prism.min.js').then(function () {
      var chain = Promise.resolve();
      // PHP 依赖 markup-templating，必须先加载
      if (need.php || need.typescript) {
        chain = chain.then(function () {
          return loadScript(base + 'assets/vendor/prism/prism-markup-templating.min.js').catch(function () {});
        });
      }
      Object.keys(need).forEach(function (lang) {
        if (lang === 'markup') return;
        chain = chain.then(function () {
          return loadScript(base + 'assets/vendor/prism/prism-' + lang + '.min.js').catch(function () {});
        });
      });
      return chain;
    }).then(function () {
      if (window.Prism) Prism.highlightAll();
    }).catch(function () {});
  })();
})();

/* ---------- 复制文本 ---------- */
(function () {
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-copy-text]');
    if (!btn) return;
    var text = btn.getAttribute('data-copy-text') || '';
    if (navigator.clipboard) {
      navigator.clipboard.writeText(text).then(function () { window.YHFlash && YHFlash('已复制到剪贴板'); });
    } else {
      window.YHFlash ? YHFlash(text) : alert(text);
    }
  });
})();

/* ---------------- 页面转场 ---------------- */
(function () {
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var supported = 'onpagereveal' in window || ('startViewTransition' in document && CSS.supports && CSS.supports('view-transition-name: root'));
  if (supported || reduce) return;

  document.body.classList.add('yh-enter');
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a');
    if (!a) return;
    var href = a.getAttribute('href') || '';
    if (!href || href.charAt(0) === '#' || href.indexOf('mailto:') === 0 || href.indexOf('javascript:') === 0) return;
    if (a.target === '_blank' || a.hasAttribute('download')) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    if (a.host && a.host !== location.host) return;
    if (a.pathname === location.pathname && a.search === location.search) return;
    e.preventDefault();
    document.body.classList.add('yh-leaving');
    setTimeout(function () { location.href = a.href; }, 150);
  });
  window.addEventListener('pageshow', function () {
    document.body.classList.remove('yh-leaving');
  });
})();