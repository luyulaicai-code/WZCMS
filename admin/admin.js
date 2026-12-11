/* ==========================================================================
   WZCMS · 内容管理后台
   纯原生 JS，无框架。所有请求走同源 /api/admin/*
   ========================================================================== */
(function () {
  'use strict';

  /* ------------------------------ 常量 ------------------------------ */
  const ICON = {
    dash: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>',
    cases: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M8 4v5"/></svg>',
    news: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h13a1 1 0 0 1 1 1v14a2 2 0 0 0 2 2H6a2 2 0 0 1-2-2V4Z"/><path d="M18 8h1.5a.5.5 0 0 1 .5.5V19"/><path d="M7 8h7M7 12h7M7 16h4"/></svg>',
    categories: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/><path d="M8 13h8"/></svg>',
    inbox: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.4 5.4 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.4-6.6A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.8 1.4Z"/></svg>',
    settings: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9 7 7M17 17l2.1 2.1M19.1 4.9 17 7M7 17l-2.1 2.1"/></svg>',
    plus: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
    arrowUp: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 14 6-6 6 6"/></svg>',
    arrowDown: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 10 6 6 6-6"/></svg>',
    edit: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>',
    trash: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>',
    eye: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>',
    external: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6M10 14 21 3"/></svg>',
    search: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
    close: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>',
    check: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>',
    alert: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>',
    menu: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>',
    download: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 12 5 5 5-5"/><path d="M5 21h14"/></svg>',
    logout: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/></svg>',
    inboxEmpty: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.4 5.4 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.4-6.6A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.8 1.4Z"/></svg>',
    image: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-4.5-4.5L7 20"/></svg>',
    link: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.5 13.5a5 5 0 0 0 7.1 0l2.4-2.4a5 5 0 0 0-7.1-7.1L11.6 5.3"/><path d="M13.5 10.5a5 5 0 0 0-7.1 0l-2.4 2.4a5 5 0 0 0 7.1 7.1l1.3-1.3"/></svg>',
    products: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>'
  };

  const CATS = [
    { key: 'hangye', label: '行业资讯' },
    { key: 'baike', label: '产品百科' },
    { key: 'dongtai', label: '公司动态' },
    { key: 'cjwt', label: '常见问题' }
  ];
  const COVERS = ['cv-1', 'cv-2', 'cv-3', 'cv-4', 'cv-5', 'cv-6', 'cv-7', 'cv-8'];
  const STATUS_MAP = { new: '待处理', processing: '跟进中', done: '已完成' };
  const TITLES = { dashboard: '仪表盘', cases: '案例管理', news: '资讯管理', 'news-edit': '编辑文章', products: '产品管理', categories: '导航栏目', links: '友情链接', navs: '导航栏目', templates: '模板与标签', inquiries: '询盘管理', forms: '自定义表单', settings: '站点设置' };

  /* ------------------------------ 工具 ------------------------------ */
  const $ = (sel, ctx) => (ctx || document).querySelector(sel);
  const $$ = (sel, ctx) => Array.prototype.slice.call((ctx || document).querySelectorAll(sel));

  const ESC = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
  const esc = (v) => String(v === undefined || v === null ? '' : v).replace(/[&<>"']/g, (c) => ESC[c]);

  const fmtDate = (iso) => {
    if (!iso) return '—';
    const d = new Date(iso);
    if (isNaN(d)) return esc(iso);
    const p = (n) => String(n).padStart(2, '0');
    return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
  };
  const fmtTime = (iso) => {
    if (!iso) return '—';
    const d = new Date(iso);
    if (isNaN(d)) return esc(iso);
    const p = (n) => String(n).padStart(2, '0');
    return (d.getMonth() + 1) + '-' + p(d.getDate()) + ' ' + p(d.getHours()) + ':' + p(d.getMinutes());
  };
  const today = () => new Date().toISOString().slice(0, 10);
  const lines = (text) => String(text || '').split('\n').map((s) => s.trim()).filter(Boolean);
  const textLines = (arr) => (Array.isArray(arr) ? arr.join('\n') : '');

  /* ------------------------------ 请求 ------------------------------ */
  const api = {
    async request(path, options) {
      const opts = Object.assign({ credentials: 'same-origin', headers: {} }, options || {});
      if (opts.body !== undefined) {
        opts.headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(opts.body);
      }
      let res;
      try {
        res = await fetch(path, opts);
      } catch (err) {
        throw Object.assign(new Error('无法连接服务器，请确认后端已启动'), { status: 0 });
      }
      let payload = {};
      try { payload = await res.json(); } catch (err) { payload = {}; }
      if (!res.ok || payload.ok === false) {
        throw Object.assign(new Error(payload.error || '请求失败（' + res.status + '）'), { status: res.status });
      }
      return payload.data;
    },
    get(path) { return this.request(path); },
    /* 列表分页用：需要一并拿到 meta（总数、总页数） */
    async getFull(path) {
      let res;
      try {
        res = await fetch(path, { credentials: 'same-origin', headers: {} });
      } catch (err) {
        throw Object.assign(new Error('无法连接服务器，请确认后端已启动'), { status: 0 });
      }
      let payload = {};
      try { payload = await res.json(); } catch (err) { payload = {}; }
      if (!res.ok || payload.ok === false) {
        throw Object.assign(new Error(payload.error || '请求失败（' + res.status + '）'), { status: res.status });
      }
      return payload;
    },
    post(path, body) { return this.request(path, { method: 'POST', body: body || {} }); },
    put(path, body) { return this.request(path, { method: 'PUT', body: body || {} }); },
    patch(path, body) { return this.request(path, { method: 'PATCH', body: body || {} }); },
    del(path) { return this.request(path, { method: 'DELETE' }); }
  };

  /* ------------------------------ 状态 ------------------------------ */
  const PAGE_SIZE = 15;

  const state = {
    user: null,
    route: 'dashboard',
    stats: null,
    cases: [],
    news: [],
    products: [],
    contents: [],
    contentTypes: [],
    customForms: [],
    categories: [],
    links: [],
    inquiries: [],
    inquiryFilter: 'all',
    inquiryFormFilter: 'all',
    catFilter: 'all',
    models: [],
    tplFiles: [],
    pages: [],
    menuTab: 'nav',
    /* 整页编辑：当前编辑的条目 ID 与内容类型（新建时为空串） */
    editId: '',
    editType: '',
    search: '',
    loading: false,
    /* 分页 */
    casePage: 1, casePages: 1, caseTotal: 0,
    newsPage: 1, newsPages: 1, newsTotal: 0, newsCat: 'all',
    productPage: 1, productPages: 1, productTotal: 0, productCat: 'all',
    contentPage: 1, contentPages: 1, contentTotal: 0, contentCat: 'all',
    /* 多选（仅当前页，翻页或切换模块时清空） */
    selected: { cases: [], news: [], products: [], contents: [] }
  };

  function newsCats() {
    const list = (state.categories || []).filter((c) => c.type === 'news');
    if (list.length) return list;
    return CATS.map((c) => ({ id: c.key, name: c.label, slug: c.key, cover: 'cv-1', visible: true }));
  }

  function caseCats() {
    const list = (state.categories || []).filter((c) => c.type === 'case');
    return list.length ? list : [];
  }

  function productCats() {
    const list = (state.categories || []).filter((c) => c.type === 'product');
    return list.length ? list : [{ id: '', name: '未分类' }];
  }

  async function loadModels(force) {
    if (state.models.length && !force) return state.models;
    try { state.models = await api.get('/api/admin/models'); } catch (err) { state.models = []; }
    return state.models;
  }

  async function loadCategories(force) {
    if (state.categories && state.categories.length && !force) return state.categories;
    try {
      state.categories = await api.get('/api/admin/categories');
    } catch (err) {
      state.categories = state.categories || [];
    }
    return state.categories;
  }

  /** 读取自定义内容类型清单（后台侧边栏据此动态渲染入口） */
  async function loadContentTypes(force) {
    if (state.contentTypes && state.contentTypes.length && !force) return state.contentTypes;
    try {
      state.contentTypes = await api.get('/api/admin/content-types');
    } catch (err) {
      state.contentTypes = state.contentTypes || [];
    }
    return state.contentTypes;
  }

  /** 某内容类型下的可选栏目 */
  function contentTypeCats(typeId) {
    const list = (state.categories || []).filter((c) => c.type === typeId);
    return list.length ? list : [{ id: '', name: '未分类' }];
  }

  /** 当前模板包内可用的页面模板文件（栏目列表页 / 详情页下拉用） */
  async function loadTplFiles(force) {
    if (state.tplFiles && state.tplFiles.length && !force) return state.tplFiles;
    try {
      const r = await api.get('/api/admin/templates');
      state.tplFiles = (r && r.files) || [];
    } catch (err) {
      state.tplFiles = state.tplFiles || [];
    }
    return state.tplFiles;
  }

  /* ------------------------------ 提示 ------------------------------ */
  function toast(message, type) {
    let stack = $('.toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.className = 'toast-stack';
      document.body.appendChild(stack);
    }
    const el = document.createElement('div');
    el.className = 'toast ' + (type === 'err' ? 'err' : 'ok');
    el.innerHTML = (type === 'err' ? ICON.alert : ICON.check) + '<span>' + esc(message) + '</span>';
    stack.appendChild(el);
    setTimeout(() => {
      el.style.transition = 'opacity .25s, transform .25s';
      el.style.opacity = '0';
      el.style.transform = 'translateY(6px)';
      setTimeout(() => el.remove(), 260);
    }, 2600);
  }

  /* ------------------------------ 弹层 ------------------------------ */
  let activeModal = null;

  function openModal(options) {
    closeModal();
    const mask = document.createElement('div');
    mask.className = 'modal-mask';
    mask.innerHTML =
      '<div class="modal ' + (options.size === 'sm' ? 'modal--sm' : (options.size === 'lg' ? 'modal--lg' : '')) + '" role="dialog" aria-modal="true">' +
        '<div class="modal-head">' +
          '<div><h2>' + esc(options.title) + '</h2>' + (options.sub ? '<div class="sub">' + esc(options.sub) + '</div>' : '') + '</div>' +
          '<button class="icon-btn close" type="button" data-close aria-label="关闭">' + ICON.close + '</button>' +
        '</div>' +
        '<div class="modal-body">' + options.body + '</div>' +
        (options.footer ? '<div class="modal-foot">' + options.footer + '</div>' : '') +
      '</div>';
    document.body.appendChild(mask);
    activeModal = mask;
    document.body.style.overflow = 'hidden';

    mask.addEventListener('click', (e) => {
      if (e.target === mask || e.target.closest('[data-close]')) closeModal();
    });
    const first = mask.querySelector('input, textarea, select, button');
    if (first) setTimeout(() => first.focus(), 40);

    // 初始化富文本编辑器
    mask.querySelectorAll('[data-rich-editor]').forEach((ed) => {
      const body = ed.querySelector('[data-rich-body]');
      if (body) bindRichImageEvents(body);
    });

    return mask;
  }

  function closeModal() {
    if (!activeModal) return;
    activeModal.remove();
    activeModal = null;
    document.body.style.overflow = '';
  }

  function confirmDialog(options) {
    return new Promise((resolve) => {
      const mask = openModal({
        title: options.title || '确认操作',
        size: 'sm',
        body: '<p style="font-size:14px;line-height:1.8;color:var(--text)">' + esc(options.message || '') + '</p>',
        footer: '<div class="right"><button class="btn btn--ghost" type="button" data-act="cancel">取消</button>' +
          '<button class="btn ' + (options.danger ? 'btn--danger' : '') + '" type="button" data-act="ok">' + esc(options.okText || '确定') + '</button></div>'
      });
      mask.addEventListener('click', (e) => {
        if (e.target.closest('[data-act="ok"]')) { closeModal(); resolve(true); }
        else if (e.target.closest('[data-act="cancel"]')) { closeModal(); resolve(false); }
      });
    });
  }

  /* 只提示、不带选择的弹窗（比 toast 更适合放长一点的说明） */
  function alertDialog(options) {
    return new Promise((resolve) => {
      const mask = openModal({
        title: options.title || '提示',
        size: 'sm',
        body: '<p style="font-size:14px;line-height:1.8;color:var(--text)">' + esc(options.message || '') + '</p>' +
          (options.hint ? '<p style="font-size:13px;line-height:1.8;color:var(--muted)">' + esc(options.hint) + '</p>' : ''),
        footer: '<div class="right"><button class="btn" type="button" data-act="ok">' + esc(options.okText || '知道了') + '</button></div>'
      });
      const done = () => { closeModal(); resolve(true); };
      mask.addEventListener('click', (e) => {
        if (e.target.closest('[data-act="ok"]')) done();
      });
    });
  }

  /* ------------------------------ 登录 ------------------------------ */
  function renderLogin(message) {
    document.title = '登录 · WZCMS 管理后台';
    $('#app').innerHTML =
      '<div class="login">' +
        '<div class="login-brand">' +
          '<div class="brand-row"><img src="../assets/img/logo.svg" alt="">' +
            '<div><span class="brand-name">WZCMS</span><span class="brand-sub">CONTENT CONSOLE</span></div></div>' +
          '<div>' +
            '<h1>把官网内容<br><span>握在自己手里</span></h1>' +
            '<p class="lede">案例、资讯、客户询盘与联系方式，都在一个后台里维护。发布后前台即时生效，不需要再找人改代码。</p>' +
            '<ul>' +
              '<li>' + ICON.check + ' 案例与资讯增删改，支持草稿与推荐</li>' +
              '<li>' + ICON.check + ' 客户询盘集中管理，可标记跟进状态</li>' +
              '<li>' + ICON.check + ' 电话、邮箱、备案号一处修改全站生效</li>' +
            '</ul>' +
          '</div>' +
          '<div class="foot">© ' + new Date().getFullYear() + ' 示例科技有限公司</div>' +
        '</div>' +
        '<div class="login-panel">' +
          '<div class="login-card">' +
            '<h2>登录管理后台</h2>' +
            '<p>请使用管理员账号登录，登录状态保持 8 小时。</p>' +
            '<form class="login-form" data-form="login" novalidate>' +
              '<div class="field"><label for="login-user">账号</label>' +
                '<input class="input" id="login-user" name="username" autocomplete="username" placeholder="请输入账号" required></div>' +
              '<div class="field"><label for="login-pass">密码</label>' +
                '<input class="input" id="login-pass" name="password" type="password" autocomplete="current-password" placeholder="请输入密码" required></div>' +
              '<div class="field"><label for="login-captcha">验证码</label>' +
                '<div class="captcha-row">' +
                  '<input class="input" id="login-captcha" name="captcha" autocomplete="off" maxlength="4" placeholder="4 位，不区分大小写" required>' +
                  '<button type="button" class="captcha-img" data-act="refresh-captcha" title="点击刷新验证码" aria-label="刷新验证码">' +
                    '<img src="" alt="验证码" data-captcha-img>' +
                  '</button>' +
                '</div></div>' +
              '<div class="login-err' + (message ? ' show' : '') + '" data-login-err>' + esc(message || '') + '</div>' +
              '<button class="btn btn--block" type="submit" style="height:44px">登录</button>' +
            '</form>' +
            '<div class="login-tip">默认账号 <b>admin</b>，初始口令见 <b>database.sql</b> 顶部注释；登录后请立即在「站点设置」中修改密码。</div>' +
          '</div>' +
        '</div>' +
      '</div>';

    const form = $('form[data-form="login"]');

    // 加载验证码（初始加载；点击刷新走全局事件委托）
    refreshCaptcha();

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = $('button[type="submit"]', form);
      const err = $('[data-login-err]');
      btn.disabled = true;
      btn.textContent = '登录中…';
      try {
        const user = await api.post('/api/admin/login', {
          username: form.username.value.trim(),
          password: form.password.value,
          captchaToken: form.dataset.captchaToken || '',
          captchaCode: (form.captcha ? form.captcha.value.trim() : '')
        });
        state.user = user;
        toast('欢迎回来，' + (user.name || user.username));
        if (location.hash === '#/dashboard') await renderView();
        else location.hash = '#/dashboard';
      } catch (e2) {
        err.textContent = e2.message;
        err.classList.add('show');
        btn.disabled = false;
        btn.textContent = '登录';
        // 登录失败（含验证码错误）都刷新一张新验证码，避免旧码重放
        await refreshCaptcha();
        if (/验证码/.test(e2.message || '')) form.captcha.select();
        else form.password.select();
      }
    });
  }

  // 刷新登录页验证码（读取当前登录表单 DOM，设置 token 与图片）
  async function refreshCaptcha() {
    const form = $('form[data-form="login"]');
    const img = $('[data-captcha-img]');
    if (!form || !img) return;
    img.src = '';
    img.alt = '加载中…';
    try {
      const d = await api.get('/api/admin/captcha');
      form.dataset.captchaToken = d.token;
      img.src = d.image;
      img.alt = '验证码';
      const input = $('#login-captcha');
      if (input) input.value = '';
    } catch (err) {
      img.alt = '验证码加载失败，点击重试';
    }
  }

  /* ------------------------------ 外壳 ------------------------------ */
  function navItem(key, label, icon, badge) {
    const active = state.route === key ||
      (key === 'news' && state.route === 'news-edit') ||
      (key === 'cases' && state.route === 'case-edit') ||
      (key === 'products' && state.route === 'product-edit');
    return '<a class="nav-item' + (active ? ' active' : '') + '" href="#/' + key + '">' +
      icon + '<span>' + label + '</span>' +
      (badge ? '<span class="count">' + badge + '</span>' : '') + '</a>';
  }

  /** 自定义内容类型的侧边栏入口 */
  function navContentType(ct) {
    const key = 'content:' + ct.id;
    const active = state.route === key || (state.route === 'content-edit' && state.editType === ct.id);
    const icon = ICON[ct.icon] || ICON.news;
    return '<a class="nav-item' + (active ? ' active' : '') + '" href="#/content/' + esc(ct.id) + '"' +
      (active ? ' aria-current="page"' : '') + '>' + icon + '<span>' + esc(ct.name) + '</span>' +
      (ct.count ? '<span class="count">' + ct.count + '</span>' : '') + '</a>';
  }

  function renderShell() {
    const pending = state.stats ? state.stats.newInquiries : 0;
    const customTypes = (state.contentTypes || []).filter((t) => t.visible !== false);
    $('#app').innerHTML =
      '<div class="shell">' +
        '<aside class="sidebar">' +
          '<div class="sidebar-head"><img src="../assets/img/logo.svg" alt="">' +
            '<div><span class="name">WZCMS 后台</span><span class="sub">CONTENT CONSOLE</span></div></div>' +
          '<nav class="sidebar-nav">' +
            '<div class="sidebar-label">概览</div>' +
            navItem('dashboard', '仪表盘', ICON.dash) +
            '<div class="sidebar-label">内容</div>' +
            navItem('navs', '导航栏目', ICON.categories) +
            navItem('news', '资讯管理', ICON.news) +
            navItem('products', '产品管理', ICON.products) +
            navItem('cases', '案例管理', ICON.cases) +
            (customTypes.length ? customTypes.map(navContentType).join('') : '') +
            navItem('links', '友情链接', ICON.link) +
            '<div class="sidebar-label">客户</div>' +
            navItem('inquiries', '询盘管理', ICON.inbox, pending) +
            navItem('forms', '自定义表单', ICON.inbox) +
            '<div class="sidebar-label">系统</div>' +
            navItem('templates', '模板与标签', ICON.dash) +
            navItem('settings', '站点设置', ICON.settings) +
          '</nav>' +
          '<div class="sidebar-foot">' +
            '<a class="site-link" href="/" target="_blank" rel="noopener">' + ICON.external + ' 查看官网</a>' +
            '<a class="site-link" href="#" data-act="logout">' + ICON.logout + ' 退出登录</a>' +
          '</div>' +
        '</aside>' +
        '<div class="scrim" data-act="close-nav"></div>' +
        '<div class="main">' +
          '<header class="topbar">' +
            '<button class="icon-btn menu-btn" type="button" data-act="open-nav" aria-label="菜单">' + ICON.menu + '</button>' +
            '<div><h1>' + routeTitle(state.route) + '</h1><div class="crumb">后台管理 / ' + routeTitle(state.route) + '</div></div>' +
            '<div class="topbar-right">' +
              '<a class="btn btn--ghost btn--sm" href="/" target="_blank" rel="noopener">' + ICON.eye + ' 前台</a>' +
              '<div class="user-chip"><span class="avatar">' + esc((state.user.name || state.user.username || 'A').slice(0, 1)) + '</span>' +
                '<span>' + esc(state.user.name || state.user.username) + '</span></div>' +
            '</div>' +
          '</header>' +
          '<div class="content" id="view"></div>' +
        '</div>' +
      '</div>';
  }

  function loadingBlock() {
    return '<div class="card"><div class="card-body" style="display:grid;gap:14px">' +
      '<div class="skeleton" style="width:30%;height:20px"></div>' +
      '<div class="skeleton" style="width:100%"></div>' +
      '<div class="skeleton" style="width:86%"></div>' +
      '<div class="skeleton" style="width:64%"></div></div></div>';
  }

  /* ------------------------------ 路由 ------------------------------ */
  const VIEWS = ['dashboard', 'cases', 'news', 'products', 'categories', 'navs', 'links', 'inquiries', 'forms', 'templates', 'settings'];

  function parseRoute() {
    const raw = (location.hash || '').replace(/^#\/?/, '');
    const name = raw.split('?')[0];
    // 整页编辑：#/news/new、#/news/edit/<id>；案例与产品同理
    if (name === 'news/new' || name === 'news/edit' || name.indexOf('news/edit/') === 0) return 'news-edit';
    if (name === 'cases/new' || name === 'cases/edit' || name.indexOf('cases/edit/') === 0) return 'case-edit';
    if (name === 'products/new' || name === 'products/edit' || name.indexOf('products/edit/') === 0) return 'product-edit';
    // 自定义内容类型：#/content/<类型标识>，编辑页 #/content/<类型>/new 或 /edit/<id>
    if (name.indexOf('content/') === 0) {
      const seg = name.slice(8).split('/');
      const id = seg[0];
      if (!/^[a-z][a-z0-9-]{1,39}$/.test(id)) return 'dashboard';
      if (seg.length === 1) return 'content:' + id;
      if (seg[1] === 'new' || seg[1] === 'edit') return 'content-edit';
      return 'content:' + id;
    }
    return VIEWS.includes(name) ? name : 'dashboard';
  }

  /** 从地址里取正在编辑的条目 ID（新建为空串） */
  function editIdFromHash() {
    const name = (location.hash || '').replace(/^#\/?/, '').split('?')[0];
    const m = name.match(/(?:^|\/)(?:news|cases|products|content\/[a-z0-9-]+)\/edit\/(.+)$/);
    return m ? decodeURIComponent(m[1]) : '';
  }

  /** 从地址里取自定义内容类型标识（仅 #/content/... 有值） */
  function editTypeFromHash() {
    const name = (location.hash || '').replace(/^#\/?/, '').split('?')[0];
    const m = name.match(/^content\/([a-z][a-z0-9-]{1,39})\//);
    return m ? m[1] : '';
  }

  /** 取 hash 里的查询参数（如 #/news?tab=seo） */
  function hashQuery() {
    const raw = (location.hash || '').replace(/^#\/?/, '');
    const q = raw.split('?')[1] || '';
    const out = {};
    q.split('&').forEach((pair) => {
      if (!pair) return;
      const i = pair.indexOf('=');
      const k = decodeURIComponent(i < 0 ? pair : pair.slice(0, i));
      const v = i < 0 ? '' : decodeURIComponent(pair.slice(i + 1));
      if (k) out[k] = v;
    });
    return out;
  }

  /** 当前路由的标题（自定义内容类型用后台填写的入口名） */
  function routeTitle(route) {
    if (route === 'news-edit') return state.editId ? '编辑文章' : '新建文章';
    if (route === 'case-edit') return state.editId ? '编辑案例' : '新建案例';
    if (route === 'product-edit') return state.editId ? '编辑产品' : '新建产品';
    if (route === 'content-edit') {
      const ct = (state.contentTypes || []).find((t) => t.id === state.editType);
      const label = ct ? (ct.titleLabel || ct.name) : '内容';
      return (state.editId ? '编辑' : '新建') + label;
    }
    if (route.indexOf('content:') === 0) {
      const id = route.slice(8);
      const ct = (state.contentTypes || []).find((t) => t.id === id);
      return ct ? ct.name : '内容管理';
    }
    return TITLES[route] || '管理后台';
  }

  async function renderView() {
    if (!state.user) return renderLogin();
    const nextRoute = parseRoute();
    // 列表 ↔ 编辑页之间往返时保留搜索词与页码
    const editRoutes = ['news-edit', 'case-edit', 'product-edit', 'content-edit'];
    const keepEditState = (nextRoute === state.route) ||
      (editRoutes.indexOf(state.route) >= 0 && ['cases', 'news', 'products'].indexOf(nextRoute) >= 0) ||
      (editRoutes.indexOf(nextRoute) >= 0 && ['cases', 'news', 'products'].indexOf(state.route) >= 0) ||
      (editRoutes.indexOf(state.route) >= 0 && editRoutes.indexOf(nextRoute) >= 0);
    if (nextRoute !== state.route && !keepEditState) {
      state.search = '';       // 切换模块时清空搜索词
      resetSelection();        // 以及跨模块残留的勾选
      state.casePage = 1;
      state.newsPage = 1;
      state.contentPage = 1;
      state.contentCat = 'all';
    }
    state.route = nextRoute;
    if (editRoutes.indexOf(nextRoute) >= 0) {
      state.editId = editIdFromHash();
      state.editType = editTypeFromHash();
    }
    document.title = routeTitle(state.route) + ' · WZCMS 管理后台';

    try {
      state.stats = await api.get('/api/admin/stats');
    } catch (err) {
      if (err.status === 401) return renderLogin('登录已过期，请重新登录');
    }

    // 自定义内容类型入口要动态渲染：侧边栏始终要显示最新的类型清单
    // （loadContentTypes 内部有缓存，清单没变时不会重复请求）
    if (state.needsTypes) { state.contentTypes = null; state.needsTypes = false; }
    await loadContentTypes();

    renderShell();
    const view = $('#view');
    view.innerHTML = loadingBlock();

    try {
      if (state.route === 'dashboard') await viewDashboard(view);
      else if (state.route === 'cases') await viewCases(view);
      else if (state.route === 'case-edit') await viewCaseEditor(view);
      else if (state.route === 'news') await viewNews(view);
      else if (state.route === 'news-edit') await viewNewsEditor(view);
      else if (state.route === 'products') await viewProducts(view);
      else if (state.route === 'product-edit') await viewProductEditor(view);
      else if (state.route === 'content-edit') await viewContentView(view);
      else if (state.route === 'pages') { state.route = 'navs'; await viewNavs(view); }
      else if (state.route.indexOf('content:') === 0) await viewContents(view, state.route.slice(8));
      else if (state.route === 'categories') { state.menuTab = 'cat'; await viewNavs(view); }
      else if (state.route === 'navs') await viewNavs(view);
      else if (state.route === 'links') await viewLinks(view);
      else if (state.route === 'inquiries') await viewInquiries(view);
      else if (state.route === 'forms') await viewCustomForms(view);
      else if (state.route === 'templates') await viewTemplates(view);
      else if (state.route === 'settings') await viewSettings(view);
    } catch (err) {
      if (err.status === 401) return renderLogin('登录已过期，请重新登录');
      view.innerHTML = '<div class="card"><div class="empty">' + ICON.alert +
        '<h3>加载失败</h3><p>' + esc(err.message) + '</p></div></div>';
    }
  }

  /* ------------------------------ 仪表盘 ------------------------------ */
  /* 近 7 天询盘柱状图（内联 SVG，避免布局差异） */
  function chartSVG(days) {
    const W = 700;
    const H = 132;
    const BASE = H - 2;
    const max = Math.max.apply(null, days.map((d) => d.count).concat([1]));
    const slot = W / days.length;
    const barW = 46;

    const bars = days.map((d, i) => {
      const h = d.count === 0 ? 3 : Math.max(12, Math.round((d.count / max) * 96));
      const x = Math.round(i * slot + (slot - barW) / 2);
      const y = BASE - h;
      const fill = d.count === 0 ? '#eef2f7' : 'url(#wzBar)';
      return '<rect x="' + x + '" y="' + y + '" width="' + barW + '" height="' + h + '" rx="6" fill="' + fill + '"/>';
    }).join('');

    const values = days.map((d, i) => {
      if (!d.count) return '';
      const h = Math.max(12, Math.round((d.count / max) * 96));
      const left = ((i * slot + slot / 2) / W * 100).toFixed(2);
      return '<span class="chart-val" style="left:' + left + '%;bottom:' + (h + 10) + 'px">' + d.count + '</span>';
    }).join('');

    return '<div class="chart-plot">' +
      '<svg viewBox="0 0 ' + W + ' ' + H + '" preserveAspectRatio="none" aria-hidden="true">' +
        '<defs><linearGradient id="wzBar" x1="0" y1="0" x2="0" y2="1">' +
          '<stop offset="0" stop-color="#4f8cff"/><stop offset="1" stop-color="#165dff"/>' +
        '</linearGradient></defs>' +
        '<line x1="0" y1="' + BASE + '" x2="' + W + '" y2="' + BASE + '" stroke="#eef2f7" stroke-width="2"/>' +
        bars +
      '</svg>' + values + '</div>' +
      '<div class="chart-labels">' + days.map((d) => '<span>' + esc(d.label) + '</span>').join('') + '</div>';
  }

  async function viewDashboard(view) {
    const s = state.stats;
    const chart = chartSVG(s.byDay);

    const rows = s.recent.length
      ? s.recent.map((q) => inquiryRow(q)).join('')
      : '<tr><td colspan="5"><div class="empty" style="padding:32px 0">' + ICON.inboxEmpty + '<p>还没有客户询盘</p></div></td></tr>';

    view.innerHTML =
      '<div class="page-head"><div><h2>你好，' + esc(state.user.name || state.user.username) + '</h2>' +
        '<p>这是官网最新情况，数据来自前台表单与内容库。</p></div>' +
        '<div class="actions"><a class="btn btn--ghost" href="/" target="_blank" rel="noopener">' + ICON.eye + ' 打开官网</a>' +
        '<button class="btn" data-act="new-news">' + ICON.plus + ' 发布资讯</button></div></div>' +

      '<div class="stat-grid">' +
        '<div class="stat"><div class="ico amber">' + ICON.inbox + '</div>' +
          '<div class="num">' + s.newInquiries + '<small>条</small></div><div class="label">待处理询盘</div></div>' +
        '<div class="stat"><div class="ico">' + ICON.inbox + '</div>' +
          '<div class="num">' + s.weekInquiries + '<small>条</small></div><div class="label">近 7 天询盘</div></div>' +
        '<div class="stat"><div class="ico cyan">' + ICON.cases + '</div>' +
          '<div class="num">' + s.publishedCases + '<small>/ ' + s.totalCases + '</small></div><div class="label">已发布案例</div></div>' +
        '<div class="stat"><div class="ico green">' + ICON.news + '</div>' +
          '<div class="num">' + s.publishedNews + '<small>/ ' + s.totalNews + '</small></div><div class="label">已发布资讯</div></div>' +
      '</div>' +

      '<div class="dash-grid">' +
        '<div class="card"><div class="card-head"><h2>近 7 天询盘</h2>' +
          '<span class="sub">每天提交的表单数量</span>' +
          '<div class="actions"><a class="btn btn--ghost btn--sm" href="#/inquiries">查看全部</a></div></div>' +
          '<div class="card-body">' + chart + '</div></div>' +

        '<div class="card"><div class="card-head"><h2>最新询盘</h2><div class="actions">' +
          '<a class="btn btn--ghost btn--sm" href="#/inquiries">全部</a></div></div>' +
          '<div class="table-wrap"><table><thead><tr><th>客户</th><th class="nowrap">需求</th><th class="nowrap">状态</th></tr></thead>' +
          '<tbody>' + rows + '</tbody></table></div></div>' +
      '</div>';
  }

  function inquiryRow(q) {
    return '<tr data-act="open-inquiry" data-id="' + esc(q.id) + '" style="cursor:pointer">' +
      '<td><div class="cell-title" style="min-width:auto"><div><div class="t">' + esc(q.name) + '</div>' +
        '<div class="s">' + esc(q.phone) + '</div></div></div></td>' +
      '<td class="nowrap"><span class="tag tag--blue">' + esc(q.type) + '</span></td>' +
      '<td class="nowrap"><span class="status ' + esc(q.status) + '"><i></i>' + STATUS_MAP[q.status] + '</span></td></tr>';
  }

  /* ------------------------------ 列表分页与批量 ------------------------------ */
  function adminPager(kind, page, pages, total) {
    if (pages <= 1) return '';
    const nums = [];
    const pushNum = (n) => nums.push(
      '<button type="button" class="pg-num' + (n === page ? ' is-active' : '') +
      '" data-act="go-page" data-scope="' + kind + '" data-page="' + n + '">' + n + '</button>'
    );
    if (pages <= 7) {
      for (let i = 1; i <= pages; i++) pushNum(i);
    } else {
      pushNum(1);
      const s = Math.max(2, page - 1), e = Math.min(pages - 1, page + 1);
      if (s > 2) nums.push('<span class="pg-gap">…</span>');
      for (let i = s; i <= e; i++) pushNum(i);
      if (e < pages - 1) nums.push('<span class="pg-gap">…</span>');
      pushNum(pages);
    }
    return '<div class="pager-bar">' +
      '<span class="pg-total">共 ' + total + ' 条 · 第 ' + page + '/' + pages + ' 页</span>' +
      '<div class="pg-btns">' +
        '<button type="button" class="pg-btn" data-act="go-page" data-scope="' + kind +
          '" data-page="' + (page - 1) + '"' + (page <= 1 ? ' disabled' : '') + '>上一页</button>' +
        nums.join('') +
        '<button type="button" class="pg-btn" data-act="go-page" data-scope="' + kind +
          '" data-page="' + (page + 1) + '"' + (page >= pages ? ' disabled' : '') + '>下一页</button>' +
      '</div></div>';
  }

  function batchBar(kind) {
    const n = (state.selected[kind] || []).length;
    let extra;
    if (kind === 'news' || kind === 'products') {
      extra = '<button type="button" class="btn btn--sm btn--ghost" data-act="batch-move">移动到' + (kind === 'products' ? '分类' : '栏目') + '</button>';
    } else {
      extra = '<button type="button" class="btn btn--sm btn--ghost" data-act="batch-feature">设为推荐</button>' +
        '<button type="button" class="btn btn--sm btn--ghost" data-act="batch-unfeature">取消推荐</button>';
    }
    return '<div class="batch-bar' + (n ? ' is-on' : '') + '" data-batch="' + kind + '">' +
      '<span class="batch-count">已选 <b>' + n + '</b> 项</span>' +
      '<div class="batch-acts">' +
        '<button type="button" class="btn btn--sm btn--ghost" data-act="batch-publish">发布</button>' +
        '<button type="button" class="btn btn--sm btn--ghost" data-act="batch-unpublish">转草稿</button>' +
        extra +
        '<button type="button" class="btn btn--sm btn--danger" data-act="batch-delete">删除</button>' +
        '<button type="button" class="btn btn--sm btn--ghost" data-act="batch-clear">取消选择</button>' +
      '</div></div>';
  }

  /* 勾选后即时同步：批量栏、行高亮与复选框、全选框三态 */
  function syncBatchUI(kind) {
    const bar = document.querySelector('[data-batch="' + kind + '"]');
    if (bar) bar.outerHTML = batchBar(kind);

    const rows = document.querySelectorAll('tr[data-row="' + kind + '"]');
    const picked = state.selected[kind] || [];
    rows.forEach((tr) => {
      const on = picked.indexOf(tr.getAttribute('data-id')) >= 0;
      tr.classList.toggle('is-selected', on);
      const box = tr.querySelector('[data-act="check-row"]');
      if (box) box.checked = on;
    });

    const all = document.querySelector('[data-act="check-all"][data-scope="' + kind + '"]');
    if (all) {
      all.checked = rows.length > 0 && picked.length === rows.length;
      all.indeterminate = picked.length > 0 && picked.length < rows.length;
    }
  }

  function resetSelection(kind) {
    if (kind) state.selected[kind] = [];
    else { state.selected.cases = []; state.selected.news = []; state.selected.products = []; state.selected.contents = []; }
  }

  async function runBatch(kind, action, extra) {
    const ids = state.selected[kind] || [];
    if (!ids.length) { toast('请先选择要操作的内容'); return; }
    try {
      const res = await api.post('/api/admin/' + kind + '/batch', Object.assign({ ids, action }, extra || {}));
      resetSelection(kind);
      toast('已处理 ' + ((res && res.affected) || ids.length) + ' 条');
      await renderView();
    } catch (err) {
      toast(err.message, 'err');
    }
  }

  async function batchDelete(kind) {
    const ids = state.selected[kind] || [];
    if (!ids.length) { toast('请先选择要操作的内容'); return; }
    const label = kind === 'news' ? '文章' : (kind === 'products' ? '产品' : (kind === 'contents' ? '内容' : '案例'));
    const sure = await confirmDialog({
      title: '批量删除' + label,
      danger: true,
      okText: '删除 ' + ids.length + ' 条',
      message: '将删除选中的 ' + ids.length + ' 条内容，删除后前台立即消失且无法恢复。确定继续吗？'
    });
    if (!sure) return;
    await runBatch(kind, 'delete');
  }

  /* 移动栏目：对资讯 / 产品有效 */
  function batchMove() {
    const kind = state.selected.news && state.selected.news.length ? 'news' : 'products';
    const ids = state.selected[kind] || [];
    if (!ids.length) { toast('请先选择要操作的内容'); return; }
    const cats = kind === 'products' ? productCats() : newsCats();
    let done = false;
    const mask = openModal({
      title: kind === 'products' ? '移动到分类' : '移动到栏目',
      sub: '已选 ' + ids.length + ' 篇，选择目标' + (kind === 'products' ? '分类' : '栏目') + '后立即生效',
      size: 'sm',
      body: '<div class="move-list">' + cats.map((c, i) =>
        '<label class="move-item"><input type="radio" name="move-cat" value="' + esc(c.id) + '"' +
        (i === 0 ? ' checked' : '') + '><span>' + esc(c.name) + '</span></label>'
      ).join('') + '</div>',
      footer: '<div class="right">' +
        '<button class="btn btn--ghost" type="button" data-act="cancel">取消</button>' +
        '<button class="btn" type="button" data-act="ok">移动</button></div>'
    });
    mask.addEventListener('click', async (e) => {
      if (e.target.closest('[data-act="cancel"]') || e.target.closest('[data-close]')) { closeModal(); return; }
      if (!e.target.closest('[data-act="ok"]') || done) return;
      done = true;
      const picked = mask.querySelector('[name="move-cat"]:checked');
      const cat = picked ? picked.value : '';
      closeModal();
      if (cat) await runBatch(kind, 'move', { cat });
    });
  }

  /* ------------------------------ 案例 ------------------------------ */
  function coverSwatch(cover, mono) {
    return '<div class="cell-title"><div class="thumb ' + esc(cover) + '">' + esc((mono || '').slice(0, 8)) + '</div></div>';
  }

  async function viewCases(view) {
    const qs = 'page=' + state.casePage + '&pageSize=' + PAGE_SIZE +
      (state.search ? '&q=' + encodeURIComponent(state.search) : '');
    const payload = await api.getFull('/api/admin/cases?' + qs);
    state.cases = payload.data || [];
    const meta = payload.meta || {};
    state.casePages = meta.pages || 1;
    state.caseTotal = meta.total === undefined ? state.cases.length : meta.total;
    if (state.casePage > state.casePages) {
      state.casePage = state.casePages;
      return viewCases(view);
    }

    const picked = state.selected.cases || [];
    const body = state.cases.length
      ? state.cases.map((c) => {
        const on = picked.indexOf(c.id) >= 0;
        return '<tr data-row="cases" data-id="' + esc(c.id) + '"' + (on ? ' class="is-selected"' : '') + '>' +
          '<td class="col-check"><input type="checkbox" data-act="check-row" data-scope="cases" data-id="' +
            esc(c.id) + '"' + (on ? ' checked' : '') + ' aria-label="选择"></td>' +
          '<td><div class="cell-title">' +
            thumbHTML(c, c.cover, c.mono) +
            '<div><div class="t">' + esc(c.title) + idChip(c) + '</div><div class="s">' + esc(c.type) + ' · ' + esc(c.date) + '</div></div>' +
          '</div></td>' +
          '<td class="nowrap"><span class="tag">' + esc(c.tag) + '</span></td>' +
          '<td class="nowrap">' + (c.published ? '<span class="tag tag--green">已发布</span>' : '<span class="tag tag--gray">草稿</span>') +
            (c.featured ? ' <span class="tag tag--amber">首页推荐</span>' : '') + '</td>' +
          '<td class="nowrap cell-muted">' + fmtDate(c.updatedAt || c.date) + '</td>' +
          '<td class="nowrap"><div class="row-actions">' +
            '<button class="icon-btn" data-act="edit-case" data-id="' + esc(c.id) + '" title="编辑">' + ICON.edit + '</button>' +
            '<button class="icon-btn danger" data-act="del-case" data-id="' + esc(c.id) + '" title="删除">' + ICON.trash + '</button>' +
          '</div></td>' +
        '</tr>';
      }).join('')
      : '<tr><td colspan="6"><div class="empty">' + ICON.cases +
        '<h3>' + (state.search ? '没有匹配的案例' : '还没有案例') + '</h3>' +
        '<p>' + (state.search ? '换个关键词试试，或清空搜索框。' : '点击右上角「新建案例」添加第一条。') + '</p></div></td></tr>';

    view.innerHTML =
      '<div class="page-head"><div><h2>案例管理</h2><p>共 ' + state.caseTotal + ' 条，前台案例页与首页推荐位同步展示。</p></div>' +
        '<div class="actions"><button class="btn" data-act="new-case">' + ICON.plus + ' 新建案例</button></div></div>' +
      '<div class="card">' +
        '<div class="toolbar">' +
          '<div class="search">' + ICON.search +
            '<input class="input" placeholder="搜索标题、行业或类型" value="' + esc(state.search) + '" data-act="search" data-scope="cases"></div>' +
          '<span class="cell-muted">' + (state.search
            ? '匹配 ' + state.caseTotal + ' 条'
            : '共 ' + state.caseTotal + ' 条') + '</span>' +
        '</div>' +
        batchBar('cases') +
        '<div class="table-wrap"><table>' +
          '<thead><tr>' +
            '<th class="col-check"><input type="checkbox" data-act="check-all" data-scope="cases" aria-label="全选"></th>' +
            '<th>案例</th><th class="nowrap">行业</th><th class="nowrap">状态</th>' +
            '<th class="nowrap">更新时间</th><th style="width:100px"></th>' +
          '</tr></thead>' +
          '<tbody>' + body + '</tbody></table></div>' +
        adminPager('cases', state.casePage, state.casePages, state.caseTotal) +
      '</div>';
  }

  function caseForm(item) {
    const c = item || { cover: 'cv-1', date: today(), published: true, featured: false, tags: [] };
    return '<form data-form="case" data-id="' + esc(c.id || '') + '" class="form-stack" novalidate>' +
      formTabsHTML() +
      '<div data-form-panel="basic"' + basicPanelHidden() + '>' +
        articleIdBox(c) +
        '<div class="field"><label>案例标题<span class="req">*</span></label>' +
          '<input class="input" name="title" value="' + esc(c.title || '') + '" placeholder="例如：PCB 制造企业官网案例" maxlength="120"></div>' +
        '<div class="form-grid">' +
          '<div class="field"><label>行业标签<span class="req">*</span></label>' +
            '<input class="input" name="tag" value="' + esc(c.tag || '') + '" placeholder="制造业 / 电商 / 文化" maxlength="20"></div>' +
          '<div class="field"><label>项目类型</label>' +
            '<input class="input" name="type" value="' + esc(c.type || '企业官网') + '" placeholder="企业官网 / 商城系统" maxlength="20"></div>' +
          '<div class="field"><label>所属栏目</label>' +
            '<select class="select" name="cat">' +
              '<option value=""' + (c.cat ? '' : ' selected') + '>未归类</option>' +
              caseCats().map((k) => '<option value="' + esc(k.id) + '"' + (c.cat === k.id ? ' selected' : '') + '>' + esc(k.name) + '</option>').join('') +
            '</select>' +
            '<div class="hint">栏目在「导航栏目」里建，内容模型选「案例模型」</div></div>' +
          '<div class="field"><label>完成日期</label>' +
            '<input class="input" type="date" name="date" value="' + esc(c.date || today()) + '"></div>' +
          '<div class="field"><label>封面文字（英文）</label>' +
            '<input class="input" name="mono" value="' + esc(c.mono || '') + '" placeholder="PCB / B2B" maxlength="20">' +
            '<div class="hint">显示在封面上的简短标识，建议 6–10 个字符。</div></div>' +
        '</div>' +
        imageFieldHTML(c.image) +
        '<div class="field"><label>封面配色（未上传图片时使用）</label><div class="cover-picker">' +
          COVERS.map((cv, i) => (
            '<label><input type="radio" name="cover" value="' + cv + '"' + (c.cover === cv ? ' checked' : '') + '>' +
            '<span class="sw ' + cv + '">0' + (i + 1) + '</span></label>'
          )).join('') +
        '</div></div>' +
        '<div class="field"><label>卡片摘要<span class="req">*</span></label>' +
          '<textarea class="textarea" name="summary" rows="2" maxlength="200" placeholder="显示在案例卡片上的一句话说明">' + esc(c.summary || '') + '</textarea></div>' +
        '<div class="field"><label>详情简介</label>' +
          '<textarea class="textarea" name="intro" rows="3" maxlength="800" placeholder="弹层中标题下方的第一段介绍">' + esc(c.intro || '') + '</textarea></div>' +
        '<div class="field full"><label>正文<span class="hint-inline">支持插入图片</span></label>' +
          richEditorHTML(c.bodyHtml || bodyToHtml(c.body)) +
        '</div>' +
        '<div class="field"><label>项目要点</label>' +
          '<textarea class="textarea" name="points" rows="4" placeholder="每行一条，前方会自动加圆点">' + esc(textLines(c.points)) + '</textarea></div>' +
        '<div class="field"><label>弹层标签</label>' +
          '<input class="input" name="tags" value="' + esc((c.tags || []).join('、')) + '" placeholder="制造业、企业官网、中英双语">' +
          '<div class="hint">用中文顿号或逗号分隔，最多 8 个。</div></div>' +
        '<div style="display:flex;gap:26px;flex-wrap:wrap;padding-top:4px">' +
          '<label class="switch"><input type="checkbox" name="published"' + (c.published !== false ? ' checked' : '') + '><span class="track"></span>发布到前台</label>' +
          '<label class="switch"><input type="checkbox" name="featured"' + (c.featured ? ' checked' : '') + '><span class="track"></span>首页推荐</label>' +
        '</div>' +
      '</div>' +
      seoPanelHTML(c, { title: c.title, desc: c.summary, keywords: c.tag }) +
      editorFootHTML('#/cases', '保存案例') +
    '</form>';
  }

  /* 案例编辑：整页（#/cases/new、#/cases/edit/<id>） */
  function openCaseEditor(item) {
    location.hash = item ? '#/cases/edit/' + encodeURIComponent(item.id) : '#/cases/new';
  }

  async function viewCaseEditor(view) {
    await loadCategories();
    const id = state.editId || '';
    let item = null;
    if (id) {
      try {
        item = await api.get('/api/admin/cases/' + encodeURIComponent(id));
      } catch (err) {
        view.innerHTML = editorMissingHTML('案例不存在', err.message, '#/cases', '返回案例管理');
        return;
      }
    }

    view.innerHTML = editorShellHTML(
      id ? '编辑案例' : '新建案例',
      id ? esc(item.title) : '填写后可在前台案例页展示。',
      '#/cases', '返回列表',
      caseForm(item)
    );
    $$('[data-rich-editor] [data-rich-body]', view).forEach(bindRichImageEvents);
  }

  async function saveCase(form) {
    // 先把富文本内容同步到隐藏字段
    syncRichEditor(form);
    const fd = new FormData(form);
    const payload = {
      title: fd.get('title'),
      tag: fd.get('tag'),
      type: fd.get('type'),
      cat: fd.get('cat') || '',
      date: fd.get('date'),
      mono: fd.get('mono'),
      cover: fd.get('cover'),
      image: fd.get('image'),
      summary: fd.get('summary'),
      intro: fd.get('intro'),
      bodyHtml: fd.get('bodyHtml'),
      body: lines(fd.get('body')),
      points: lines(fd.get('points')),
      tags: String(fd.get('tags') || '').split(/[、,，]/).map((s) => s.trim()).filter(Boolean),
      seoTitle: fd.get('seoTitle'),
      seoDescription: fd.get('seoDescription'),
      seoKeywords: fd.get('seoKeywords'),
      published: form.querySelector('[name="published"]').checked,
      featured: form.querySelector('[name="featured"]').checked
    };
    if (!payload.title.trim()) return toast('请填写案例标题', 'err');
    if (!payload.summary.trim()) return toast('请填写卡片摘要', 'err');

    const id = form.getAttribute('data-id');
    const btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = '保存中…';
    try {
      if (id) await api.put('/api/admin/cases/' + encodeURIComponent(id), payload);
      else await api.post('/api/admin/cases', payload);
      toast(id ? '案例已更新' : '案例已创建');
      location.hash = '#/cases';
    } catch (err) {
      toast(err.message, 'err');
      btn.disabled = false;
      btn.textContent = '保存案例';
    }
  }

  /* ------------------------------ 资讯 ------------------------------ */
  /* ------------------------------ 专题内容（page 模型） ------------------------------
     专题内容没有独立管理页：在「导航栏目」里把内容模型设为专题模型后，
     点该行的「专题」按钮直接打开编辑弹窗（标题/副标题/缩略图/SEO/正文/发布时间）。 */

  function pageForm(p) {
    const cats = (state.categories || []).filter((c) => c.type === 'page');
    const catOpts = ['<option value="">请选择专题栏目</option>'].concat(
      cats.map((c) => '<option value="' + esc(c.id) + '"' + (p.cat === c.id ? ' selected' : '') + '>' +
        esc(c.name) + (c.template ? '（' + esc(c.template) + '）' : '') + '</option>')
    ).join('');
    // 专题与所属导航栏目一一对应：编辑时栏目锁定，避免改栏目后导航找不到专题
    const curCat = cats.find((c) => c.id === p.cat);
    const catField = (p.id && p.cat)
      ? '<div class="field"><label>所属专题栏目</label>' +
          '<input type="hidden" name="cat" value="' + esc(p.cat) + '">' +
          '<div style="padding:8px 0"><b>' + esc((curCat && curCat.name) || p.catName || p.cat) + '</b>' +
            (curCat && curCat.template ? ' <span class="cell-muted">（前台模板：' + esc(curCat.template) + '）</span>' : '') + '</div>' +
          '<div class="hint">专题与导航栏目一一对应，改名、换模板请到「导航栏目」里编辑该导航</div></div>'
      : '<div class="field"><label>所属专题栏目<span class="req">*</span></label>' +
          '<select class="select" name="cat">' + catOpts + '</select>' +
          '<div class="hint">只有「专题模型」的栏目能选；一个栏目只能有一篇专题内容</div></div>';
    return '<form data-form="page" data-id="' + esc(p.id || '') + '" class="form-stack" novalidate>' +
      articleIdBox(p) +
      catField +
      '<div class="form-grid">' +
        '<div class="field"><label>标题<span class="req">*</span></label>' +
          '<input class="input" name="title" value="' + esc(p.title || '') + '" maxlength="200"></div>' +
        '<div class="field"><label>副标题</label>' +
          '<input class="input" name="subtitle" value="' + esc(p.subtitle || '') + '" maxlength="200" placeholder="一句话补充说明"></div>' +
      '</div>' +
      '<div class="form-grid">' +
        '<div class="field"><label>标识（slug）</label>' +
          '<input class="input" name="slug" value="' + esc(p.slug || '') + '" maxlength="60" placeholder="about">' +
          '<div class="hint">前台用 {wzcms:page slug="about"} 调用</div></div>' +
        '<div class="field"><label>发布时间</label>' +
          '<input class="input" type="date" name="date" value="' + esc(p.date || '') + '"></div>' +
      '</div>' +
      imageFieldHTML(p.image || '', { name: 'image', label: '缩略图', hint: '专题页封面/缩略图，未上传时可用模板默认样式' }) +
      '<div class="field"><label>摘要</label>' +
        '<textarea class="textarea" name="summary" rows="2" maxlength="400">' + esc(p.summary || '') + '</textarea></div>' +
      '<div class="field full"><label>正文（超文本）</label>' +
        richEditorHTML(p.content || '') +
        '<input type="hidden" name="content" value="' + esc(p.content || '') + '"></div>' +
      '<div class="form-grid">' +
        '<div class="field"><label>SEO 标题</label><input class="input" name="seoTitle" value="' + esc(p.seoTitle || '') + '" maxlength="300"></div>' +
        '<div class="field"><label>SEO 描述</label><input class="input" name="seoDescription" value="' + esc(p.seoDescription || '') + '" maxlength="600"></div>' +
      '</div>' +
      '<div class="field"><label>关键词</label><input class="input" name="keywords" value="' + esc(p.keywords || '') + '" maxlength="300" placeholder="多个关键词用逗号分隔"></div>' +
      '<label class="switch"><input type="checkbox" name="visible"' + (p.visible !== false ? ' checked' : '') +
        '><span class="track"></span>在前台显示</label>' +
      '<div class="modal-foot" style="padding:16px 0 0;margin-top:4px"><div class="note">保存后前台即时生效</div>' +
        '<div class="right"><button class="btn btn--ghost" type="button" data-close>取消</button>' +
        '<button class="btn" type="submit">保存专题</button></div></div>' +
    '</form>';
  }

  function openPageEditor(p) {
    openModal({
      title: p ? '编辑专题' : '新建专题',
      sub: p ? p.title : '一个栏目一篇文章',
      body: pageForm(p || { visible: true })
    });
  }

  async function savePage(form) {
    syncRichEditor(form);
    const fd = new FormData(form);
    const payload = {
      cat: fd.get('cat') || '',
      slug: fd.get('slug') || '',
      title: fd.get('title') || '',
      subtitle: fd.get('subtitle') || '',
      summary: fd.get('summary') || '',
      content: fd.get('content') || '',
      image: fd.get('image') || '',
      date: fd.get('date') || '',
      seoTitle: fd.get('seoTitle') || '',
      seoDescription: fd.get('seoDescription') || '',
      keywords: fd.get('keywords') || '',
      visible: form.querySelector('[name="visible"]').checked
    };
    if (!payload.title.trim()) return toast('请填写标题', 'err');
    if (!payload.cat) return toast('请选择专题栏目', 'err');
    const id = form.getAttribute('data-id');
    const btn = form.querySelector('button[type="submit"]');
    btn.disabled = true; btn.textContent = '保存中…';
    try {
      if (id) await api.put('/api/admin/pages/' + encodeURIComponent(id), payload);
      else await api.post('/api/admin/pages', payload);
      closeModal();
      toast(id ? '专题已更新' : '专题已创建');
      await renderView();
    } catch (err) {
      toast(err.message, 'err');
      btn.disabled = false; btn.textContent = '保存专题';
    }
  }

  /** 编辑页顶部页签：基本内容 / 高级管理（支持 #/...?tab=seo 直接打开高级管理） */
  function basicPanelHidden() {
    return hashQuery().tab === 'seo' ? ' hidden' : '';
  }

  function formTabsHTML() {
    const seo = hashQuery().tab === 'seo';
    return '<div class="form-tabs" data-form-tabs>' +
      '<button type="button" class="ftab' + (seo ? '' : ' active') + '" data-act="form-tab" data-tab="basic">基本内容</button>' +
      '<button type="button" class="ftab' + (seo ? ' active' : '') + '" data-act="form-tab" data-tab="seo">高级管理</button>' +
      '</div>';
  }

  /** 高级管理面板：这条内容自己的 SEO，留空自动回退 */
  function seoPanelHTML(item, fallback) {
    const it = item || {};
    const fb = fallback || {};
    const seo = hashQuery().tab === 'seo';
    return '<div data-form-panel="seo"' + (seo ? '' : ' hidden') + '>' +
      '<div class="seo-intro">这里配的是这条内容自己的 SEO，只影响详情页的 &lt;title&gt;、description 与 keywords，不改正文。</div>' +
      '<div class="field"><label>SEO 标题</label>' +
        '<input class="input" name="seoTitle" maxlength="300" value="' + esc(it.seoTitle || '') +
          '" placeholder="' + esc(fb.title || '默认用内容标题') + '">' +
        '<div class="hint">留空 = 用内容标题。</div></div>' +
      '<div class="field"><label>SEO 描述</label>' +
        '<textarea class="textarea" name="seoDescription" rows="3" maxlength="600" placeholder="' +
          esc(fb.desc || '默认用卡片摘要') + '">' + esc(it.seoDescription || '') + '</textarea>' +
        '<div class="hint">留空 = 用卡片摘要。</div></div>' +
      '<div class="field"><label>SEO 关键词</label>' +
        '<input class="input" name="seoKeywords" maxlength="300" value="' + esc(it.seoKeywords || '') +
          '" placeholder="' + esc(fb.keywords || '例：企业邮箱,邮件安全') + '">' +
        '<div class="hint">多个关键词用英文逗号分隔。留空 = 用内容标签。</div></div>' +
      '</div>';
  }

  /** 整页编辑的外壳：标题 + 返回列表 + 表单卡片 */
  function editorShellHTML(title, sub, backHref, backText, formHTML) {
    return '<div class="page-head"><div><h2>' + esc(title) + '</h2><p>' + sub + '</p></div>' +
        '<div class="actions"><a class="btn btn--ghost" href="' + backHref + '">' + esc(backText) + '</a></div></div>' +
      '<div class="card page-form">' + formHTML + '</div>';
  }

  /** 整页编辑底部操作条 */
  function editorFootHTML(backHref, saveText) {
    return '<div class="page-form-foot"><div class="note">保存后前台即时生效</div>' +
      '<div class="right"><a class="btn btn--ghost" href="' + backHref + '">取消</a>' +
      '<button class="btn" type="submit">' + esc(saveText) + '</button></div></div>';
  }

  /** 编辑页渲染失败时的提示卡片 */
  function editorMissingHTML(title, msg, backHref, backText) {
    return '<div class="card"><div class="empty">' + ICON.alert +
      '<h3>' + esc(title) + '</h3><p>' + esc(msg) + '</p>' +
      '<p style="margin-top:14px"><a class="btn btn--ghost" href="' + backHref + '">' + esc(backText) + '</a></p></div></div>';
  }

  async function viewNews(view) {
    await loadCategories();
    const qs = 'page=' + state.newsPage + '&pageSize=' + PAGE_SIZE +
      (state.search ? '&q=' + encodeURIComponent(state.search) : '') +
      (state.newsCat && state.newsCat !== 'all' ? '&cat=' + encodeURIComponent(state.newsCat) : '');
    const payload = await api.getFull('/api/admin/news?' + qs);
    state.news = payload.data || [];
    const meta = payload.meta || {};
    state.newsPages = meta.pages || 1;
    state.newsTotal = meta.total === undefined ? state.news.length : meta.total;
    if (state.newsPage > state.newsPages) {
      state.newsPage = state.newsPages;
      return viewNews(view);
    }

    const picked = state.selected.news || [];
    const body = state.news.length
      ? state.news.map((n) => {
        const on = picked.indexOf(n.id) >= 0;
        return '<tr data-row="news" data-id="' + esc(n.id) + '"' + (on ? ' class="is-selected"' : '') + '>' +
          '<td class="col-check"><input type="checkbox" data-act="check-row" data-scope="news" data-id="' +
            esc(n.id) + '"' + (on ? ' checked' : '') + ' aria-label="选择"></td>' +
          '<td><div class="cell-title">' + thumbHTML(n, coverOfCat(n.cat), n.mono) +
            '<div><div class="t">' + esc(n.title) + idChip(n) + '</div><div class="s">' + esc(n.date) + ' · ' + esc(n.catLabel) + '</div></div></div></td>' +
          '<td class="nowrap"><span class="tag tag--blue">' + esc(n.catLabel) + '</span></td>' +
          '<td class="nowrap">' + (n.published ? '<span class="tag tag--green">已发布</span>' : '<span class="tag tag--gray">草稿</span>') + '</td>' +
          '<td class="nowrap cell-muted">' + fmtDate(n.updatedAt || n.date) + '</td>' +
          '<td class="nowrap"><div class="row-actions">' +
            '<button class="icon-btn" data-act="edit-news" data-id="' + esc(n.id) + '" title="编辑">' + ICON.edit + '</button>' +
            '<button class="icon-btn danger" data-act="del-news" data-id="' + esc(n.id) + '" title="删除">' + ICON.trash + '</button>' +
          '</div></td>' +
        '</tr>';
      }).join('')
      : '<tr><td colspan="6"><div class="empty">' + ICON.news +
        '<h3>' + (state.search || state.newsCat !== 'all' ? '没有匹配的文章' : '还没有文章') + '</h3>' +
        '<p>' + (state.search || state.newsCat !== 'all' ? '换个关键词或切回「全部栏目」试试。' : '点击右上角「新建文章」开始写作。') + '</p></div></td></tr>';

    const catOptions = '<option value="all"' + (state.newsCat === 'all' ? ' selected' : '') + '>全部栏目</option>' +
      newsCats().map((c) => '<option value="' + esc(c.id) + '"' +
        (state.newsCat === c.id ? ' selected' : '') + '>' + esc(c.name) + '</option>').join('');

    view.innerHTML =
      '<div class="page-head"><div><h2>资讯管理</h2><p>共 ' + state.newsTotal + ' 篇，发布后同步到前台资讯页与首页。</p></div>' +
        '<div class="actions"><button class="btn" data-act="new-news">' + ICON.plus + ' 新建文章</button></div></div>' +
      '<div class="card">' +
        '<div class="toolbar">' +
          '<div class="search">' + ICON.search +
            '<input class="input" placeholder="搜索标题或栏目" value="' + esc(state.search) + '" data-act="search" data-scope="news"></div>' +
          '<select class="select" data-act="filter-news-cat" aria-label="按栏目筛选">' + catOptions + '</select>' +
          '<span class="cell-muted">' + (state.search || state.newsCat !== 'all'
            ? '匹配 ' + state.newsTotal + ' 条'
            : '共 ' + state.newsTotal + ' 条') + '</span>' +
        '</div>' +
        batchBar('news') +
        '<div class="table-wrap"><table>' +
          '<thead><tr>' +
            '<th class="col-check"><input type="checkbox" data-act="check-all" data-scope="news" aria-label="全选"></th>' +
            '<th>标题</th><th class="nowrap">栏目</th><th class="nowrap">状态</th>' +
            '<th class="nowrap">更新时间</th><th style="width:100px"></th>' +
          '</tr></thead>' +
          '<tbody>' + body + '</tbody></table></div>' +
        adminPager('news', state.newsPage, state.newsPages, state.newsTotal) +
      '</div>';
  }

  const CAT_COVER = { hangye: 'cv-2', baike: 'cv-7', dongtai: 'cv-1', cjwt: 'cv-6' };
  const coverOfCat = (cat) => CAT_COVER[cat] || 'cv-1';

  function safeCssUrl(url) {
    return String(url || '').replace(/["'()\\\s]/g, '');
  }

  function thumbHTML(item, coverClass, label) {
    if (item.image) {
      return '<div class="thumb" style="background-image:url(' + safeCssUrl(item.image) +
        ');background-size:cover;background-position:center;color:transparent"></div>';
    }
    return '<div class="thumb ' + esc(coverClass) + '">' + esc(label) + '</div>';
  }

  function newsForm(item) {
    const n = item || { cat: 'dongtai', date: today(), published: true };
    return '<form data-form="news" data-id="' + esc(n.id || '') + '" class="form-stack" novalidate>' +
      formTabsHTML() +
      '<div data-form-panel="basic"' + basicPanelHidden() + '>' +
        articleIdBox(n) +
        '<div class="field"><label>文章标题<span class="req">*</span></label>' +
          '<input class="input" name="title" value="' + esc(n.title || '') + '" maxlength="120" placeholder="例如：企业邮箱基础版和专业版功能对比"></div>' +
        '<div class="form-grid">' +
          '<div class="field"><label>所属栏目</label><select class="select" name="cat">' +
            newsCats().map((c) => '<option value="' + esc(c.id) + '"' + (n.cat === c.id ? ' selected' : '') + '>' + esc(c.name) + '</option>').join('') +
          '</select></div>' +
          '<div class="field"><label>发布日期</label><input class="input" type="date" name="date" value="' + esc(n.date || today()) + '"></div>' +
          '<div class="field"><label>封面文字（英文）</label>' +
            '<input class="input" name="mono" value="' + esc(n.mono || '') + '" maxlength="20" placeholder="MAIL / HTTPS">' +
            '<div class="hint">显示在资讯封面上的短标识。</div></div>' +
          '<div class="field"><label>&nbsp;</label>' +
            '<label class="switch" style="height:40px"><input type="checkbox" name="published"' + (n.published !== false ? ' checked' : '') + '><span class="track"></span>发布到前台</label></div>' +
        '</div>' +
        imageFieldHTML(n.image) +
        '<div class="field"><label>卡片摘要<span class="req">*</span></label>' +
          '<textarea class="textarea" name="summary" rows="2" maxlength="200" placeholder="显示在资讯卡片上的一段话">' + esc(n.summary || '') + '</textarea></div>' +
        '<div class="field"><label>详情简介</label>' +
          '<textarea class="textarea" name="intro" rows="3" maxlength="800">' + esc(n.intro || '') + '</textarea></div>' +
        '<div class="field full"><label>正文<span class="hint-inline">支持插入图片</span></label>' +
          richEditorHTML(n.bodyHtml || bodyToHtml(n.body)) +
        '</div>' +
        '<div class="field"><label>要点</label>' +
          '<textarea class="textarea" name="points" rows="4" placeholder="每行一条">' + esc(textLines(n.points)) + '</textarea></div>' +
      '</div>' +
      seoPanelHTML(n, { title: n.title, desc: n.summary, keywords: '' }) +
      editorFootHTML('#/news', '保存文章') +
    '</form>';
  }

  /* 文章编辑：整页（#/news/new、#/news/edit/<id>），不再用弹窗 */
  function openNewsEditor(item) {
    location.hash = item ? '#/news/edit/' + encodeURIComponent(item.id) : '#/news/new';
  }

  async function viewNewsEditor(view) {
    await loadCategories();
    const id = state.editId || '';
    let item = null;
    if (id) {
      try {
        item = await api.get('/api/admin/news/' + encodeURIComponent(id));
      } catch (err) {
        view.innerHTML = editorMissingHTML('文章不存在', err.message, '#/news', '返回资讯管理');
        return;
      }
    }

    view.innerHTML = editorShellHTML(
      id ? '编辑文章' : '新建文章',
      id ? esc(item.title) : '填写内容后点击「保存文章」，发布状态在「基本内容」里切换。',
      '#/news', '返回列表',
      newsForm(item)
    );

    // 页面模式下富文本的图片选中/删除事件要手动绑定（弹窗里由 openModal 统一绑定）
    $$('[data-rich-editor] [data-rich-body]', view).forEach(bindRichImageEvents);
  }

  async function saveNews(form) {
    // 先把富文本内容同步到隐藏字段
    syncRichEditor(form);
    const fd = new FormData(form);
    const payload = {
      title: fd.get('title'),
      cat: fd.get('cat'),
      image: fd.get('image'),
      date: fd.get('date'),
      mono: fd.get('mono'),
      summary: fd.get('summary'),
      intro: fd.get('intro'),
      bodyHtml: fd.get('bodyHtml'),
      body: lines(fd.get('body')),
      points: lines(fd.get('points')),
      seoTitle: fd.get('seoTitle'),
      seoDescription: fd.get('seoDescription'),
      seoKeywords: fd.get('seoKeywords'),
      published: form.querySelector('[name="published"]').checked
    };
    if (!payload.title.trim()) return toast('请填写文章标题', 'err');
    if (!payload.summary.trim()) return toast('请填写卡片摘要', 'err');

    const id = form.getAttribute('data-id');
    const btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = '保存中…';
    try {
      if (id) await api.put('/api/admin/news/' + encodeURIComponent(id), payload);
      else await api.post('/api/admin/news', payload);
      toast(id ? '文章已更新' : '文章已发布');
      location.hash = '#/news';
    } catch (err) {
      toast(err.message, 'err');
      btn.disabled = false;
      btn.textContent = '保存文章';
    }
  }

  /* ------------------------------ 产品 ------------------------------ */
  async function viewProducts(view) {
    await loadCategories();
    const qs = 'page=' + state.productPage + '&pageSize=' + PAGE_SIZE +
      (state.search ? '&q=' + encodeURIComponent(state.search) : '') +
      (state.productCat && state.productCat !== 'all' ? '&cat=' + encodeURIComponent(state.productCat) : '');
    const payload = await api.getFull('/api/admin/products?' + qs);
    state.products = payload.data || [];
    const meta = payload.meta || {};
    state.productPages = meta.pages || 1;
    state.productTotal = meta.total === undefined ? state.products.length : meta.total;
    if (state.productPage > state.productPages) {
      state.productPage = state.productPages;
      return viewProducts(view);
    }

    const picked = state.selected.products || [];
    const body = state.products.length
      ? state.products.map((p) => {
        const on = picked.indexOf(p.id) >= 0;
        return '<tr data-row="products" data-id="' + esc(p.id) + '"' + (on ? ' class="is-selected"' : '') + '>' +
          '<td class="col-check"><input type="checkbox" data-act="check-row" data-scope="products" data-id="' +
            esc(p.id) + '"' + (on ? ' checked' : '') + ' aria-label="选择"></td>' +
          '<td><div class="cell-title">' + thumbHTML(p, p.cover, p.mono) +
            '<div><div class="t">' + esc(p.title) + idChip(p) + '</div><div class="s">' + esc(p.catLabel || '未分类') + '</div></div></div></td>' +
          '<td class="nowrap"><span class="tag tag--blue">' + esc(p.catLabel || '未分类') + '</span></td>' +
          '<td class="nowrap">' + (p.price ? '<span class="cell-title" style="font-weight:600">' + esc(p.price) + (p.unit ? ' <span class="cell-muted" style="font-weight:400">/' + esc(p.unit) + '</span>' : '') + '</span>' : '<span class="cell-muted">—</span>') + '</td>' +
          '<td class="nowrap">' + (p.published ? '<span class="tag tag--green">已发布</span>' : '<span class="tag tag--gray">草稿</span>') +
            (p.featured ? ' <span class="tag tag--amber">推荐</span>' : '') + '</td>' +
          '<td class="nowrap cell-muted">' + fmtDate(p.updatedAt || p.createdAt) + '</td>' +
          '<td class="nowrap"><div class="row-actions">' +
            '<button class="icon-btn" data-act="edit-product" data-id="' + esc(p.id) + '" title="编辑">' + ICON.edit + '</button>' +
            '<button class="icon-btn danger" data-act="del-product" data-id="' + esc(p.id) + '" title="删除">' + ICON.trash + '</button>' +
          '</div></td>' +
        '</tr>';
      }).join('')
      : '<tr><td colspan="7"><div class="empty">' + ICON.products +
        '<h3>' + (state.search ? '没有匹配的产品' : '还没有产品') + '</h3>' +
        '<p>' + (state.search ? '换个关键词试试，或清空搜索框。' : '点击右上角「新建产品」添加第一条。') + '</p></div></td></tr>';

    const cats = productCats();
    view.innerHTML =
      '<div class="page-head"><div><h2>产品管理</h2><p>共 ' + state.productTotal + ' 条，用于产品的展示与维护，可挂分类。</p></div>' +
        '<div class="actions"><button class="btn" data-act="new-product">' + ICON.plus + ' 新建产品</button></div></div>' +
      '<div class="card">' +
        '<div class="toolbar">' +
          '<div class="search">' + ICON.search +
            '<input class="input" placeholder="搜索产品名称、分类或简介" value="' + esc(state.search) + '" data-act="search" data-scope="products"></div>' +
          '<select class="select" style="max-width:160px" data-act="filter-product-cat">' +
            '<option value="all"' + (state.productCat === 'all' ? ' selected' : '') + '>全部分类</option>' +
            cats.map((c) => '<option value="' + esc(c.id) + '"' + (state.productCat === c.id ? ' selected' : '') + '>' + esc(c.name) + '</option>').join('') +
          '</select>' +
          '<span class="cell-muted" style="margin-left:auto">' + (state.search
            ? '匹配 ' + state.productTotal + ' 条'
            : '共 ' + state.productTotal + ' 条') + '</span>' +
        '</div>' +
        batchBar('products') +
        '<div class="table-wrap"><table>' +
          '<thead><tr>' +
            '<th class="col-check"><input type="checkbox" data-act="check-all" data-scope="products" aria-label="全选"></th>' +
            '<th>产品</th><th class="nowrap">分类</th><th class="nowrap">价格</th><th class="nowrap">状态</th>' +
            '<th class="nowrap">更新时间</th><th style="width:100px"></th>' +
          '</tr></thead>' +
          '<tbody>' + body + '</tbody></table></div>' +
        adminPager('products', state.productPage, state.productPages, state.productTotal) +
      '</div>';
  }

  function productForm(item) {
    const p = item || { cover: 'cv-1', published: true, featured: false };
    return '<form data-form="product" data-id="' + esc(p.id || '') + '" class="form-stack" novalidate>' +
      formTabsHTML() +
      '<div data-form-panel="basic"' + basicPanelHidden() + '>' +
        articleIdBox(p) +
        '<div class="field"><label>产品名称<span class="req">*</span></label>' +
          '<input class="input" name="title" value="' + esc(p.title || '') + '" placeholder="例如：企业官网建设服务" maxlength="120"></div>' +
        '<div class="form-grid">' +
          '<div class="field"><label>所属分类</label><select class="select" name="cat">' +
            productCats().map((c) => '<option value="' + esc(c.id) + '"' + (p.cat === c.id ? ' selected' : '') + '>' + esc(c.name) + '</option>').join('') +
          '</select><div class="hint">分类在「导航栏目」里维护，内容模型选「产品模型」</div></div>' +
          '<div class="field"><label>价格</label>' +
            '<input class="input" name="price" value="' + esc(p.price || '') + '" placeholder="如 9800 或 面议" maxlength="40"></div>' +
          '<div class="field"><label>价格单位</label>' +
            '<input class="input" name="unit" value="' + esc(p.unit || '') + '" placeholder="元 / 套 / 年" maxlength="20"></div>' +
          '<div class="field"><label>封面文字（英文）</label>' +
            '<input class="input" name="mono" value="' + esc(p.mono || '') + '" placeholder="WEB / ERP" maxlength="20">' +
            '<div class="hint">显示在封面上的短标识。</div></div>' +
        '</div>' +
        imageFieldHTML(p.image) +
        '<div class="field"><label>封面配色（未上传图片时使用）</label><div class="cover-picker">' +
          COVERS.map((cv, i) => (
            '<label><input type="radio" name="cover" value="' + cv + '"' + (p.cover === cv ? ' checked' : '') + '>' +
            '<span class="sw ' + cv + '">0' + (i + 1) + '</span></label>'
          )).join('') +
        '</div></div>' +
        '<div class="field"><label>产品简介<span class="req">*</span></label>' +
          '<textarea class="textarea" name="summary" rows="2" maxlength="200" placeholder="显示在产品卡片上的一句话说明">' + esc(p.summary || '') + '</textarea></div>' +
        '<div class="field"><label>详细说明</label>' +
          '<textarea class="textarea" name="intro" rows="3" maxlength="800" placeholder="产品详细页的引导介绍">' + esc(p.intro || '') + '</textarea></div>' +
        '<div class="field full"><label>正文<span class="hint-inline">支持插入图片</span></label>' +
          richEditorHTML(p.bodyHtml || bodyToHtml(p.body)) +
        '</div>' +
        '<div class="field"><label>产品亮点</label>' +
          '<textarea class="textarea" name="points" rows="4" placeholder="每行一条，前方会自动加圆点">' + esc(textLines(p.points)) + '</textarea></div>' +
        '<div style="display:flex;gap:26px;flex-wrap:wrap;padding-top:4px">' +
          '<label class="switch"><input type="checkbox" name="published"' + (p.published !== false ? ' checked' : '') + '><span class="track"></span>发布到前台</label>' +
          '<label class="switch"><input type="checkbox" name="featured"' + (p.featured ? ' checked' : '') + '><span class="track"></span>设为推荐</label>' +
        '</div>' +
      '</div>' +
      seoPanelHTML(p, { title: p.title, desc: p.summary, keywords: '' }) +
      editorFootHTML('#/products', '保存产品') +
    '</form>';
  }

  /* 产品编辑：整页（#/products/new、#/products/edit/<id>） */
  function openProductEditor(item) {
    location.hash = item ? '#/products/edit/' + encodeURIComponent(item.id) : '#/products/new';
  }

  async function viewProductEditor(view) {
    await loadCategories();
    const id = state.editId || '';
    let item = null;
    if (id) {
      try {
        item = await api.get('/api/admin/products/' + encodeURIComponent(id));
      } catch (err) {
        view.innerHTML = editorMissingHTML('产品不存在', err.message, '#/products', '返回产品管理');
        return;
      }
    }

    view.innerHTML = editorShellHTML(
      id ? '编辑产品' : '新建产品',
      id ? esc(item.title) : '填写后可在前台产品页展示。',
      '#/products', '返回列表',
      productForm(item)
    );
    $$('[data-rich-editor] [data-rich-body]', view).forEach(bindRichImageEvents);
  }

  async function saveProduct(form) {
    syncRichEditor(form);
    const fd = new FormData(form);
    const payload = {
      title: fd.get('title'),
      cat: fd.get('cat'),
      price: fd.get('price'),
      unit: fd.get('unit'),
      mono: fd.get('mono'),
      cover: fd.get('cover'),
      image: fd.get('image'),
      summary: fd.get('summary'),
      intro: fd.get('intro'),
      bodyHtml: fd.get('bodyHtml'),
      body: lines(fd.get('body')),
      points: lines(fd.get('points')),
      seoTitle: fd.get('seoTitle'),
      seoDescription: fd.get('seoDescription'),
      seoKeywords: fd.get('seoKeywords'),
      published: form.querySelector('[name="published"]').checked,
      featured: form.querySelector('[name="featured"]').checked
    };
    if (!payload.title.trim()) return toast('请填写产品名称', 'err');
    if (!payload.summary.trim()) return toast('请填写产品简介', 'err');

    const id = form.getAttribute('data-id');
    const btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = '保存中…';
    try {
      if (id) await api.put('/api/admin/products/' + encodeURIComponent(id), payload);
      else await api.post('/api/admin/products', payload);
      toast(id ? '产品已更新' : '产品已创建');
      location.hash = '#/products';
    } catch (err) {
      toast(err.message, 'err');
      btn.disabled = false;
      btn.textContent = '保存产品';
    }
  }

  /* ------------------ 自定义内容类型（通用模块） ------------------ */
  const CT_FIELD_META = {
    summary:  { label: '简介',     type: 'textarea' },
    intro:    { label: '详细介绍', type: 'textarea' },
    body:     { label: '正文',     type: 'rich' },
    points:   { label: '要点',     type: 'lines' },
    price:    { label: '价格',     type: 'text' },
    unit:     { label: '单位',     type: 'text' },
    mono:     { label: '编号',     type: 'text' },
    image:    { label: '图片',     type: 'image' },
    featured: { label: '推荐',     type: 'bool' },
    date:     { label: '日期',     type: 'date' }
  };

  async function viewContents(view, typeId) {
    await loadCategories();
    const ct = (state.contentTypes || []).find((t) => t.id === typeId);
    if (!ct) {
      view.innerHTML = '<div class="card"><div class="empty">' + ICON.alert +
        '<h3>模块不存在</h3><p>该内容管理入口已被删除。</p></div></div>';
      return;
    }
    const fields = ct.fields && ct.fields.length ? ct.fields : ['summary', 'intro', 'body', 'points', 'image'];
    const label = ct.titleLabel || ct.name;

    const qs = 'type=' + encodeURIComponent(typeId) +
      '&page=' + state.contentPage + '&pageSize=' + PAGE_SIZE +
      (state.search ? '&q=' + encodeURIComponent(state.search) : '') +
      (state.contentCat && state.contentCat !== 'all' ? '&cat=' + encodeURIComponent(state.contentCat) : '');
    const payload = await api.getFull('/api/admin/contents?' + qs);
    state.contents = payload.data || [];
    const meta = payload.meta || {};
    state.contentPages = meta.pages || 1;
    state.contentTotal = meta.total === undefined ? state.contents.length : meta.total;
    if (state.contentPage > state.contentPages) {
      state.contentPage = state.contentPages;
      return viewContents(view, typeId);
    }

    const picked = state.selected.contents || [];
    const hasField = (k) => fields.indexOf(k) >= 0;
    const body = state.contents.length
      ? state.contents.map((c) => {
        const on = picked.indexOf(c.id) >= 0;
        const sub = [];
        if (hasField('price') && c.price) sub.push(esc(c.price) + (c.unit ? ' / ' + esc(c.unit) : ''));
        if (hasField('mono') && c.mono) sub.push(esc(c.mono));
        if (c.catLabel) sub.push(esc(c.catLabel));
        return '<tr data-row="contents" data-id="' + esc(c.id) + '"' + (on ? ' class="is-selected"' : '') + '>' +
          '<td class="col-check"><input type="checkbox" data-act="check-row" data-scope="contents" data-id="' +
            esc(c.id) + '"' + (on ? ' checked' : '') + ' aria-label="选择"></td>' +
          '<td><div class="cell-title">' +
            thumbHTML(c, c.cover, c.mono) +
            '<div><div class="t">' + esc(c.title) + idChip(c) + '</div>' +
            '<div class="s">' + (sub.length ? sub.join(' · ') : esc(c.summary || '')) + '</div></div>' +
          '</div></td>' +
          '<td class="nowrap">' + (c.catLabel ? '<span class="tag tag--blue">' + esc(c.catLabel) + '</span>' : '<span class="cell-muted">—</span>') + '</td>' +
          '<td class="nowrap">' + (c.published ? '<span class="tag tag--green">已发布</span>' : '<span class="tag tag--gray">草稿</span>') +
            (c.featured ? ' <span class="tag tag--amber">推荐</span>' : '') + '</td>' +
          '<td class="nowrap cell-muted">' + fmtDate(c.updatedAt || c.createdAt) + '</td>' +
          '<td class="nowrap"><div class="row-actions">' +
            '<button class="icon-btn" data-act="edit-content" data-id="' + esc(c.id) + '" title="编辑">' + ICON.edit + '</button>' +
            '<button class="icon-btn danger" data-act="del-content" data-id="' + esc(c.id) + '" title="删除">' + ICON.trash + '</button>' +
          '</div></td>' +
        '</tr>';
      }).join('')
      : '<tr><td colspan="6"><div class="empty">' + ICON.news +
        '<h3>' + (state.search ? '没有匹配的内容' : '还没有内容') + '</h3>' +
        '<p>' + (state.search ? '换个关键词试试，或清空搜索框。' : '点击右上角「新建' + esc(label) + '」添加第一条。') + '</p></div></td></tr>';

    const cats = contentTypeCats(typeId);
    view.innerHTML =
      '<div class="page-head"><div><h2>' + esc(ct.name) + '</h2><p>共 ' + state.contentTotal + ' 条，前台用 <code>{wzcms:list type=' + esc(typeId) + '}</code> 调用。</p></div>' +
        '<div class="actions"><button class="btn" data-act="new-content" data-type="' + esc(typeId) + '">' + ICON.plus + ' 新建' + esc(label) + '</button></div></div>' +
      '<div class="card">' +
        '<div class="toolbar">' +
          '<div class="search">' + ICON.search +
            '<input class="input" placeholder="搜索标题或简介" value="' + esc(state.search) + '" data-act="search" data-scope="contents"></div>' +
          '<select class="select" style="max-width:160px" data-act="filter-content-cat" data-type="' + esc(typeId) + '">' +
            '<option value="all"' + (state.contentCat === 'all' ? ' selected' : '') + '>全部分类</option>' +
            cats.map((c) => '<option value="' + esc(c.id) + '"' + (state.contentCat === c.id ? ' selected' : '') + '>' + esc(c.name) + '</option>').join('') +
          '</select>' +
          '<span class="cell-muted" style="margin-left:auto">' + (state.search ? '匹配 ' + state.contentTotal + ' 条' : '共 ' + state.contentTotal + ' 条') + '</span>' +
        '</div>' +
        batchBar('contents') +
        '<div class="table-wrap"><table>' +
          '<thead><tr>' +
            '<th class="col-check"><input type="checkbox" data-act="check-all" data-scope="contents" aria-label="全选"></th>' +
            '<th>' + esc(label) + '</th><th class="nowrap">分类</th><th class="nowrap">状态</th>' +
            '<th class="nowrap">更新时间</th><th style="width:100px"></th>' +
          '</tr></thead>' +
          '<tbody>' + body + '</tbody></table></div>' +
        adminPager('contents', state.contentPage, state.contentPages, state.contentTotal) +
      '</div>';
  }

  /** 自定义内容的编辑表单：按类型启用的字段渲染对应输入项 */
  function contentForm(ct, item) {
    const c = item || { cover: 'cv-1', published: true, featured: false };
    const fields = ct.fields && ct.fields.length ? ct.fields : ['summary', 'intro', 'body', 'points', 'image'];
    const has = (k) => fields.indexOf(k) >= 0;
    const label = ct.titleLabel || ct.name;

    let h = '<form data-form="content" data-type="' + esc(ct.id) + '" data-id="' + esc(c.id || '') + '" class="form-stack" novalidate>' +
      formTabsHTML() +
      '<div data-form-panel="basic"' + basicPanelHidden() + '>' +
      articleIdBox(c) +
      '<div class="field"><label>' + esc(label) + '标题<span class="req">*</span></label>' +
        '<input class="input" name="title" value="' + esc(c.title || '') + '" placeholder="请输入' + esc(label) + '名称" maxlength="120"></div>';

    h += '<div class="form-grid">' +
      '<div class="field"><label>所属分类</label><select class="select" name="cat">' +
        contentTypeCats(ct.id).map((k) => '<option value="' + esc(k.id) + '"' + (c.cat === k.id ? ' selected' : '') + '>' + esc(k.name) + '</option>').join('') +
      '</select></div>';
    if (has('price')) {
      h += '<div class="field"><label>价格</label>' +
        '<input class="input" name="price" value="' + esc(c.price || '') + '" placeholder="如 9800 或 面议" maxlength="40"></div>';
    }
    if (has('unit')) {
      h += '<div class="field"><label>价格单位</label>' +
        '<input class="input" name="unit" value="' + esc(c.unit || '') + '" placeholder="元 / 套 / 年" maxlength="20"></div>';
    }
    if (has('mono')) {
      h += '<div class="field"><label>编号 / 型号</label>' +
        '<input class="input" name="mono" value="' + esc(c.mono || '') + '" placeholder="如 WEB / ERP" maxlength="20"></div>';
    }
    h += '</div>';

    if (has('image')) {
      h += imageFieldHTML(c.image);
    }
    h += '<div class="field"><label>封面配色（未上传图片时使用）</label><div class="cover-picker">' +
      COVERS.map((cv, i) => (
        '<label><input type="radio" name="cover" value="' + cv + '"' + (c.cover === cv ? ' checked' : '') + '>' +
        '<span class="sw ' + cv + '">0' + (i + 1) + '</span></label>'
      )).join('') +
    '</div></div>';
    if (has('summary')) {
      h += '<div class="field"><label>简介<span class="req">*</span></label>' +
        '<textarea class="textarea" name="summary" rows="2" maxlength="400" placeholder="显示在列表卡片上的一句话说明">' + esc(c.summary || '') + '</textarea></div>';
    }
    if (has('intro')) {
      h += '<div class="field"><label>详细介绍</label>' +
        '<textarea class="textarea" name="intro" rows="3" maxlength="1600" placeholder="详情页的引导介绍">' + esc(c.intro || '') + '</textarea></div>';
    }
    if (has('body')) {
      h += '<div class="field full"><label>正文<span class="hint-inline">支持插入图片</span></label>' +
        richEditorHTML(c.bodyHtml || bodyToHtml(c.body)) + '</div>';
    }
    if (has('points')) {
      h += '<div class="field"><label>要点</label>' +
        '<textarea class="textarea" name="points" rows="4" placeholder="每行一条，前方会自动加圆点">' + esc(textLines(c.points)) + '</textarea></div>';
    }

    h += '<div style="display:flex;gap:26px;flex-wrap:wrap;padding-top:4px">' +
      '<label class="switch"><input type="checkbox" name="published"' + (c.published !== false ? ' checked' : '') + '><span class="track"></span>发布到前台</label>';
    if (has('featured')) {
      h += '<label class="switch"><input type="checkbox" name="featured"' + (c.featured ? ' checked' : '') + '><span class="track"></span>设为推荐</label>';
    }
    h += '</div>';
    h += '</div>'; // 结束「基本内容」面板
    h += seoPanelHTML(c, { title: c.title, desc: c.summary, keywords: '' }) +
      editorFootHTML('#/content/' + ct.id, '保存') + '</form>';
    return h;
  }

  /* 自定义内容编辑：整页（#/content/<类型>/new、#/content/<类型>/edit/<id>） */
  function openContentEditor(typeId, item) {
    const ct = (state.contentTypes || []).find((t) => t.id === typeId);
    if (!ct) return toast('模块不存在', 'err');
    location.hash = item
      ? '#/content/' + typeId + '/edit/' + encodeURIComponent(item.id)
      : '#/content/' + typeId + '/new';
  }

  async function viewContentView(view) {
    await loadContentTypes();
    const typeId = state.editType || '';
    const ct = (state.contentTypes || []).find((t) => t.id === typeId);
    if (!ct) {
      view.innerHTML = editorMissingHTML('模块不存在', '该内容管理入口已被删除。', '#/dashboard', '返回仪表盘');
      return;
    }
    await loadCategories();
    const label = ct.titleLabel || ct.name;
    const id = state.editId || '';
    let item = null;
    if (id) {
      try {
        item = await api.get('/api/admin/contents/' + encodeURIComponent(id));
      } catch (err) {
        view.innerHTML = editorMissingHTML(label + '不存在', err.message, '#/content/' + typeId, '返回列表');
        return;
      }
    }

    view.innerHTML = editorShellHTML(
      id ? '编辑' + label : '新建' + label,
      id ? esc(item.title) : '填写后可在前台展示。',
      '#/content/' + typeId, '返回列表',
      contentForm(ct, item)
    );
    $$('[data-rich-editor] [data-rich-body]', view).forEach(bindRichImageEvents);
  }

  async function saveContent(form) {
    const typeId = form.getAttribute('data-type');
    const ct = (state.contentTypes || []).find((t) => t.id === typeId);
    if (!ct) return toast('模块不存在', 'err');
    syncRichEditor(form);
    const fd = new FormData(form);
    const payload = {
      type: typeId,
      title: fd.get('title'),
      cat: fd.get('cat'),
      price: fd.get('price'),
      unit: fd.get('unit'),
      mono: fd.get('mono'),
      cover: fd.get('cover'),
      image: fd.get('image'),
      summary: fd.get('summary'),
      intro: fd.get('intro'),
      bodyHtml: fd.get('bodyHtml'),
      body: lines(fd.get('body')),
      points: lines(fd.get('points')),
      seoTitle: fd.get('seoTitle'),
      seoDescription: fd.get('seoDescription'),
      seoKeywords: fd.get('seoKeywords'),
      published: form.querySelector('[name="published"]').checked
    };
    const feat = form.querySelector('[name="featured"]');
    if (feat) payload.featured = feat.checked;
    if (!payload.title.trim()) return toast('请填写标题', 'err');

    const id = form.getAttribute('data-id');
    const btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = '保存中…';
    try {
      if (id) await api.put('/api/admin/contents/' + encodeURIComponent(id), payload);
      else await api.post('/api/admin/contents', payload);
      toast(id ? '内容已更新' : '内容已创建');
      location.hash = '#/content/' + typeId;
    } catch (err) {
      toast(err.message, 'err');
      btn.disabled = false;
      btn.textContent = '保存';
    }
  }

  /* ------------------------------ 询盘 ------------------------------ */
  async function viewInquiries(view) {
    const filter = state.inquiryFilter;
    const formFilter = state.inquiryFormFilter || 'all';
    const q = state.search.trim();
    const query = [];
    if (filter !== 'all') query.push('status=' + encodeURIComponent(filter));
    if (formFilter !== 'all') query.push('form=' + encodeURIComponent(formFilter));
    if (q) query.push('q=' + encodeURIComponent(q));
    // 表单来源下拉需要自定义表单清单
    try { state.customForms = await api.get('/api/admin/custom-forms'); } catch (err) { /* 用旧数据兜底 */ }
    const items = await api.get('/api/admin/inquiries' + (query.length ? '?' + query.join('&') : ''));
    state.inquiries = items;

    const counts = { all: 0, new: 0, processing: 0, done: 0 };
    if (!state.stats) state.stats = await api.get('/api/admin/stats');
    const all = await api.get('/api/admin/inquiries');
    all.forEach((i) => { counts.all++; if (counts[i.status] !== undefined) counts[i.status]++; });

    state._allInquiries = all;
    const tabs = [['all', '全部'], ['new', '待处理'], ['processing', '跟进中'], ['done', '已完成']];

    // 表单来源下拉：内置询盘表单 + 后台自定义表单
    const formList = state.customForms || [];
    const formOptions = [
      ['all', '全部表单'],
      ['__default__', '内置询盘表单']
    ].concat(formList.map((f) => [f.id, f.name]));

    const rows = items.length
      ? items.map((i) => (
        '<tr data-act="open-inquiry" data-id="' + esc(i.id) + '" style="cursor:pointer">' +
          '<td><div class="cell-title" style="min-width:auto"><div><div class="t">' + esc(i.name) + '</div>' +
            '<div class="s">' + esc(i.phone) + '</div></div></div></td>' +
          '<td class="nowrap"><span class="tag tag--blue">' + esc(i.formName || i.type) + '</span></td>' +
          '<td class="nowrap cell-muted">' + esc(i.budget || '—') + '</td>' +
          '<td style="max-width:280px"><div class="cell-muted" style="overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical">' +
            esc(i.message || '（未填写留言）') + '</div></td>' +
          '<td class="nowrap"><span class="status ' + esc(i.status) + '"><i></i>' + STATUS_MAP[i.status] + '</span></td>' +
          '<td class="nowrap cell-muted">' + fmtTime(i.createdAt) + '</td>' +
        '</tr>'
      )).join('')
      : '<tr><td colspan="6"><div class="empty">' + ICON.inboxEmpty + '<h3>暂无询盘</h3><p>前台表单提交后会出现在这里。</p></div></td></tr>';

    view.innerHTML =
      '<div class="page-head"><div><h2>询盘管理</h2><p>客户通过官网表单提交的需求，建议 1 个工作日内跟进。</p></div>' +
        '<div class="actions"><a class="btn btn--ghost" href="/api/admin/inquiries-export">' + ICON.download + ' 导出 CSV</a></div></div>' +
      '<div class="card">' +
        '<div class="toolbar">' +
          '<div class="tabs-seg">' + tabs.map(([key, label]) =>
            '<button type="button" class="' + (filter === key ? 'active' : '') + '" data-act="filter-inquiry" data-filter="' + key + '">' +
            label + ' ' + (counts[key] || 0) + '</button>').join('') + '</div>' +
          '<select class="select" style="max-width:180px" data-act="filter-inquiry-form">' +
            formOptions.map(([k, l]) => '<option value="' + esc(k) + '"' + (formFilter === k ? ' selected' : '') + '>' + esc(l) + '</option>').join('') +
          '</select>' +
          '<div class="search" style="margin-left:auto">' + ICON.search +
            '<input class="input" placeholder="搜索姓名、电话或留言" value="' + esc(q) + '" data-act="search" data-scope="inquiries"></div>' +
        '</div>' +
        '<div class="table-wrap"><table>' +
          '<thead><tr><th>客户</th><th class="nowrap">来源表单</th><th class="nowrap">预算</th><th>留言</th><th class="nowrap">状态</th><th class="nowrap">提交时间</th></tr></thead>' +
          '<tbody>' + rows + '</tbody></table></div>' +
      '</div>';
  }

  function openInquiry(id) {
    const item = (state._allInquiries || state.inquiries || []).find((i) => i.id === id);
    if (!item) return toast('询盘不存在', 'err');

    // 自定义表单的填写内容：按字段标签展示
    let formRows = '';
    const fd = item.formData || {};
    if (item.formId && Object.keys(fd).length) {
      const form = (state.customForms || []).find((f) => f.id === item.formId);
      const labelOf = (key) => {
        if (form) {
          const f = (form.fields || []).find((x) => x.key === key);
          if (f) return f.label;
        }
        return key;
      };
      formRows = Object.keys(fd).filter((k) => String(fd[k] || '').trim() !== '').map((k) =>
        '<div class="detail-row"><dt>' + esc(labelOf(k)) + '</dt><dd>' + esc(fd[k]) + '</dd></div>'
      ).join('');
    }

    const mask = openModal({
      title: item.name + ' 的询盘',
      sub: fmtTime(item.createdAt) + ' · 来源 ' + (item.source || '官网'),
      size: 'sm',
      body:
        '<dl class="detail-list">' +
          '<div class="detail-row"><dt>联系电话</dt><dd><a href="tel:' + esc(item.phone) + '" style="color:var(--brand);font-weight:600">' + esc(item.phone) + '</a></dd></div>' +
          '<div class="detail-row"><dt>来源表单</dt><dd>' + esc(item.formName || item.type) + '</dd></div>' +
          (formRows || '') +
          '<div class="detail-row"><dt>需求类型</dt><dd>' + esc(item.type) + '</dd></div>' +
          '<div class="detail-row"><dt>预算范围</dt><dd>' + esc(item.budget || '未填写') + '</dd></div>' +
          '<div class="detail-row"><dt>留言</dt><dd class="msg">' + esc(item.message || '（未填写留言）') + '</dd></div>' +
          '<div class="detail-row"><dt>当前状态</dt><dd><span class="status ' + esc(item.status) + '"><i></i>' + STATUS_MAP[item.status] + '</span></dd></div>' +
        '</dl>' +
        '<div style="margin-top:20px"><div class="section-title">更新状态</div>' +
          '<div class="status-actions">' +
            '<button class="btn ' + (item.status === 'new' ? '' : 'btn--ghost') + '" data-act="set-status" data-id="' + esc(item.id) + '" data-status="new">待处理</button>' +
            '<button class="btn ' + (item.status === 'processing' ? '' : 'btn--ghost') + '" data-act="set-status" data-id="' + esc(item.id) + '" data-status="processing">跟进中</button>' +
            '<button class="btn ' + (item.status === 'done' ? '' : 'btn--ghost') + '" data-act="set-status" data-id="' + esc(item.id) + '" data-status="done">已完成</button>' +
          '</div></div>',
      footer: '<button class="btn btn--ghost" type="button" data-close>关闭</button>' +
        '<div class="right"><button class="btn btn--danger" data-act="del-inquiry" data-id="' + esc(item.id) + '">删除询盘</button></div>'
    });
    return mask;
  }

  /* ------------------------------ 自定义表单 ------------------------------ */
  const FORM_TYPE_LABEL = {
    text: '单行文本', textarea: '多行文本', tel: '手机号', email: '邮箱',
    number: '数字', select: '下拉选择', radio: '单选', checkbox: '多选', date: '日期'
  };

  async function viewCustomForms(view) {
    state.customForms = await api.get('/api/admin/custom-forms');
    const list = state.customForms || [];

    const rows = list.length
      ? list.map((f) => (
        '<tr data-row="forms" data-id="' + esc(f.id) + '">' +
          '<td><div class="cell-title" style="min-width:auto"><div><div class="t">' + esc(f.name) + '</div>' +
            '<div class="s">' + esc(f.id) + '</div></div></div></td>' +
          '<td class="cell-muted">' + (f.fields || []).length + ' 个字段</td>' +
          '<td class="nowrap">' + (f.visible ? '<span class="tag tag--green">启用</span>' : '<span class="tag tag--gray">停用</span>') + '</td>' +
          '<td class="nowrap cell-muted">' + (f.count || 0) + ' 条提交</td>' +
          '<td class="nowrap"><div class="row-actions">' +
            '<button class="icon-btn" data-act="edit-form" data-id="' + esc(f.id) + '" title="编辑">' + ICON.edit + '</button>' +
            '<button class="icon-btn danger" data-act="del-form" data-id="' + esc(f.id) + '" title="删除">' + ICON.trash + '</button>' +
          '</div></td>' +
        '</tr>'
      )).join('')
      : '<tr><td colspan="5"><div class="empty">' + ICON.news +
        '<h3>还没有自定义表单</h3><p>点击右上角「新建表单」，用可视化方式搭建一个表单，前台用标签即可输出。</p></div></td></tr>';

    view.innerHTML =
      '<div class="page-head"><div><h2>自定义表单</h2>' +
        '<p>在这里搭好表单，前台用 <code>{wzcms:form id="表单ID"}</code> 输出并收集，' +
        '收到的内容会进入「询盘管理」，可按表单名字筛选。</p></div>' +
        '<div class="actions"><button class="btn" data-act="new-form">' + ICON.plus + ' 新建表单</button></div></div>' +
      '<div class="card">' +
        '<div class="toolbar"><span class="cell-muted">共 ' + list.length + ' 个表单</span></div>' +
        '<div class="table-wrap"><table>' +
          '<thead><tr><th>表单名称</th><th class="nowrap">字段</th><th class="nowrap">状态</th><th class="nowrap">提交量</th><th style="width:100px"></th></tr></thead>' +
          '<tbody>' + rows + '</tbody></table></div>' +
      '</div>';
  }

  /** 表单构建器弹窗 */
  function openFormEditor(form) {
    const f = form || { id: '', name: '', fields: [], notice: '', visible: true };
    const fields = f.fields || [];
    const fieldRows = fields.map((fd, i) => (
      '<div class="form-field-row" data-field-row="' + i + '">' +
        '<input class="input" data-fld="label" value="' + esc(fd.label || '') + '" placeholder="字段名称，如「您的称呼」">' +
        '<select class="select" data-fld="type">' +
          Object.keys(FORM_TYPE_LABEL).map((t) =>
            '<option value="' + t + '"' + (fd.type === t ? ' selected' : '') + '>' + FORM_TYPE_LABEL[t] + '</option>').join('') +
        '</select>' +
        '<input class="input" data-fld="key" value="' + esc(fd.key || '') + '" placeholder="标识（英文）" maxlength="30">' +
        '<input class="input" data-fld="placeholder" value="' + esc(fd.placeholder || '') + '" placeholder="提示文字" maxlength="60">' +
        '<input class="input" data-fld="options" value="' + esc((fd.options || []).join('、')) + '" placeholder="选项（顿号分隔）">' +
        '<label class="chk"><input type="checkbox" data-fld="required"' + (fd.required ? ' checked' : '') + '><span>必填</span></label>' +
        '<button type="button" class="icon-btn danger" data-act="rm-form-field" data-index="' + i + '" title="删除">' + ICON.trash + '</button>' +
      '</div>'
    )).join('');

    openModal({
      title: f.id ? '编辑表单' : '新建表单',
      sub: f.id ? f.name : '搭好后前台用 {wzcms:form id="表单ID"} 调用',
      size: 'lg',
      body:
        '<form data-form="form" data-id="' + esc(f.id || '') + '" class="form-stack" novalidate>' +
          '<div class="field"><label>表单名称<span class="req">*</span></label>' +
            '<input class="input" name="name" value="' + esc(f.name || '') + '" maxlength="40" placeholder="例如：预约看厂"></div>' +
          '<div class="form-grid">' +
            '<div class="field"><label>表单标识（前台调用用）</label>' +
              '<input class="input" name="id" value="' + esc(f.id || '') + '" maxlength="40"' + (f.id ? ' disabled' : '') + ' placeholder="留空自动生成">' +
              '<div class="hint">前台：<code>{wzcms:form id="' + esc(f.id || '表单ID') + '"}</code></div></div>' +
            '<div class="field"><label>提示文字</label>' +
              '<input class="input" name="notice" value="' + esc(f.notice || '') + '" maxlength="80" placeholder="提交后显示在表单下方"></div>' +
          '</div>' +
          '<div class="field"><label>表单项</label>' +
            '<div class="hint" style="margin-bottom:8px">按需要增删。字段名称是给客户看的，标识是给程序用的（留空自动生成）。' +
            '「下拉 / 单选 / 多选」需要填选项，用顿号分隔。</div>' +
            '<div class="form-field-list" data-field-list>' + fieldRows + '</div>' +
            '<button type="button" class="btn btn--ghost btn--sm" data-act="add-form-field">' + ICON.plus + ' 添加字段</button>' +
          '</div>' +
          '<label class="switch"><input type="checkbox" name="visible"' + (f.visible !== false ? ' checked' : '') + '><span class="track"></span>在前台启用</label>' +
          '<div class="modal-foot" style="padding:16px 0 0;margin-top:4px"><div class="note">保存后前台即时生效</div>' +
            '<div class="right"><button class="btn btn--ghost" type="button" data-close>取消</button>' +
            '<button class="btn" type="submit">保存表单</button></div></div>' +
        '</form>'
    });
  }

  /** 收集构建器里的字段 */
  function collectFormFields(form) {
    const out = [];
    const list = form.querySelector('[data-field-list]');
    if (!list) return out;
    list.querySelectorAll('[data-field-row]').forEach((row) => {
      const label = row.querySelector('[data-fld="label"]').value.trim();
      if (!label) return;
      const opts = row.querySelector('[data-fld="options"]').value
        .split(/[、,，]/).map((s) => s.trim()).filter(Boolean);
      out.push({
        label: label,
        type: row.querySelector('[data-fld="type"]').value,
        key: row.querySelector('[data-fld="key"]').value.trim(),
        placeholder: row.querySelector('[data-fld="placeholder"]').value.trim(),
        options: opts,
        required: row.querySelector('[data-fld="required"]').checked
      });
    });
    return out;
  }

  async function saveCustomForm(form) {
    const id = form.getAttribute('data-id');
    const payload = {
      name: form.querySelector('[name="name"]').value.trim(),
      notice: form.querySelector('[name="notice"]').value.trim(),
      visible: form.querySelector('[name="visible"]').checked,
      fields: collectFormFields(form)
    };
    if (!payload.name) return toast('请填写表单名称', 'err');
    if (!payload.fields.length) return toast('请至少添加一个表单项', 'err');
    const idEl = form.querySelector('[name="id"]');
    if (!id && idEl && idEl.value.trim()) payload.id = idEl.value.trim();

    const btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = '保存中…';
    try {
      if (id) await api.put('/api/admin/custom-forms/' + encodeURIComponent(id), payload);
      else await api.post('/api/admin/custom-forms', payload);
      closeModal();
      toast(id ? '表单已更新' : '表单已创建');
      await renderView();
    } catch (err) {
      toast(err.message, 'err');
      btn.disabled = false;
      btn.textContent = '保存表单';
    }
  }

  /* ------------------------------ 设置 ------------------------------ */
  async function viewSettings(view) {
    const s = await api.get('/api/admin/settings');
    const m = s.mail || {};
    view.innerHTML =
      '<div class="page-head"><div><h2>站点设置</h2><p>这里的信息会同步到前台所有页面的页头、页脚与联系方式区块。</p></div></div>' +
      '<div class="settings-grid">' +
        '<form class="card" data-form="settings" novalidate>' +
          '<div class="card-head"><h2>基本信息</h2><span class="sub">前台展示用</span></div>' +
          '<div class="card-body form-stack">' +
            imageFieldHTML(s.logo, { name: 'logo', label: '站点 LOGO', hint: '建议正方形、透明底 PNG，宽高 160×160 以上；前台所有页面的页头、页脚与移动端菜单会同步显示。未上传则使用默认 LOGO。' }) +
            '<div class="qr-grid">' +
              imageFieldHTML(s.wechatQr, { name: 'wechatQr', label: '微信二维码', hint: '个人微信 / 客服微信的二维码图片，前台用 {wzcms:wechat_qr_img} 输出；建议正方形、留白充足，400×400 以上。' }) +
              imageFieldHTML(s.officialQr, { name: 'officialQr', label: '公众号二维码', hint: '微信公众号的二维码图片，前台用 {wzcms:official_qr_img} 输出；建议正方形，400×400 以上。' }) +
            '</div>' +
            '<div class="form-grid">' +
              '<div class="field"><label>品牌名</label><input class="input" name="siteName" value="' + esc(s.siteName) + '" maxlength="40"></div>' +
              '<div class="field"><label>公司全称</label><input class="input" name="company" value="' + esc(s.company) + '" maxlength="60"></div>' +
              '<div class="field"><label>品牌英文 / 副标题</label><input class="input" name="slogan" value="' + esc(s.slogan || '') + '" maxlength="120" placeholder="WEIZHAN NETWORK">' +
                '<div class="hint">前台 {wzcms:slogan} 输出，常用于 LOGO 下方小字。</div></div>' +
              '<div class="field"><label>联系电话<span class="req">*</span></label><input class="input" name="phone" value="' + esc(s.phone) + '" maxlength="20">' +
                '<div class="hint">11 位手机号，用于 tel: 链接与表单提示。</div></div>' +
              '<div class="field"><label>电话显示文案</label><input class="input" name="phoneDisplay" value="' + esc(s.phoneDisplay) + '" maxlength="30">' +
                '<div class="hint">例：400-000-1234（带横杠更易读）。</div></div>' +
              '<div class="field"><label>商务邮箱</label><input class="input" name="email" type="email" value="' + esc(s.email) + '" maxlength="80"></div>' +
              '<div class="field"><label>微信 / 同号</label><input class="input" name="wechat" value="' + esc(s.wechat) + '" maxlength="40"></div>' +
              '<div class="field full"><label>公司地址</label><input class="input" name="address" value="' + esc(s.address) + '" maxlength="120"></div>' +
              '<div class="field"><label>ICP 备案号</label><input class="input" name="icp" value="' + esc(s.icp) + '" maxlength="60"></div>' +
              '<div class="field"><label>在线时段文案</label><input class="input" name="hours" value="' + esc(s.hours) + '" maxlength="60"></div>' +
              '<div class="field full"><label>SEO 标题</label><input class="input" name="seoTitle" value="' + esc(s.seoTitle) + '" maxlength="200"></div>' +
              '<div class="field full"><label>SEO 描述</label><textarea class="textarea" name="seoDescription" rows="2" maxlength="400">' + esc(s.seoDescription) + '</textarea></div>' +
              '<div class="field full"><label>SEO 关键词</label><input class="input" name="keywords" value="' + esc(s.keywords || '') + '" maxlength="300" placeholder="网站建设,小程序开发,电商系统">' +
                '<div class="hint">前台 {wzcms:keywords} 输出，多个关键词用英文逗号分隔。</div></div>' +
              '<div class="field full"><label>版权信息</label><input class="input" name="copyright" value="' + esc(s.copyright || '') + '" maxlength="200" placeholder="© {year} {company} 版权所有">' +
                '<div class="hint">留空自动生成「© 年份 公司全称」。可用 {year} 与 {company} 占位。</div></div>' +
            '</div>' +
            '<div style="display:flex;justify-content:flex-end;gap:10px"><button class="btn" type="submit">保存设置</button></div>' +
          '</div>' +
        '</form>' +

        '<form class="card" data-form="mail" novalidate>' +
          '<div class="card-head"><h2>邮件通知</h2><span class="sub">有新询盘时自动发邮件</span></div>' +
          '<div class="card-body form-stack">' +
            '<label class="switch-row">' +
              '<input type="checkbox" name="mailEnabled"' + (m.enabled ? ' checked' : '') + '>' +
              '<span>启用询盘邮件通知</span>' +
            '</label>' +
            '<div class="form-grid">' +
              '<div class="field"><label>SMTP 服务器</label><input class="input" name="mailHost" value="' + esc(m.host) + '" placeholder="smtp.qq.com" maxlength="120"></div>' +
              '<div class="field"><label>端口</label><input class="input" name="mailPort" type="number" value="' + esc(m.port || 465) + '" min="1" max="65535"></div>' +
              '<div class="field"><label>加密方式</label><select class="input" name="mailSecure">' +
                '<option value="ssl"' + (m.secure === 'ssl' ? ' selected' : '') + '>SSL / TLS（端口 465）</option>' +
                '<option value="starttls"' + (m.secure === 'starttls' ? ' selected' : '') + '>STARTTLS（端口 587）</option>' +
                '<option value="none"' + (m.secure === 'none' ? ' selected' : '') + '>不加密（端口 25）</option>' +
              '</select></div>' +
              '<div class="field"><label>发件邮箱</label><input class="input" name="mailUser" value="' + esc(m.user) + '" placeholder="you@example.com" maxlength="120"></div>' +
              '<div class="field"><label>授权码 / 密码' + (m.hasPass ? '<span class="sub" style="margin-left:6px">已配置</span>' : '') + '</label>' +
                '<input class="input" name="mailPass" type="password" value="' + esc(m.pass || '') + '" autocomplete="new-password" placeholder="' + (m.hasPass ? '留空则不修改' : '邮箱 SMTP 授权码') + '">' +
                '<div class="hint">QQ / 163 邮箱请在设置中开启 SMTP 并获取授权码，不要用登录密码。</div></div>' +
              '<div class="field"><label>发件人显示名</label><input class="input" name="mailFrom" value="' + esc(m.from) + '" placeholder="WZCMS 通知" maxlength="60"></div>' +
              '<div class="field full"><label>收件邮箱</label><input class="input" name="mailTo" value="' + esc(m.to) + '" placeholder="team@example.com, boss@example.com" maxlength="300">' +
                '<div class="hint">多个邮箱用英文逗号分隔，询盘会同时发给这些人。</div></div>' +
              '<div class="field full"><label class="switch-row" style="font-weight:400">' +
                '<input type="checkbox" name="mailOnNewOnly"' + (m.onNewOnly !== false ? ' checked' : '') + '>' +
                '<span>仅当询盘为「待处理」新状态时发送</span></label></div>' +
            '</div>' +
            '<div style="display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap">' +
              '<button class="btn btn--ghost" type="button" data-act="test-mail">发送测试邮件</button>' +
              '<button class="btn" type="submit">保存设置</button>' +
            '</div>' +
          '</div>' +
        '</form>' +

        '<div style="display:grid;gap:16px">' +
          '<form class="card" data-form="password" novalidate>' +
            '<div class="card-head"><h2>修改密码</h2><span class="sub">账号 ' + esc(state.user.username) + '</span></div>' +
            '<div class="card-body form-stack">' +
              '<div class="field"><label>当前密码</label><input class="input" type="password" name="current" autocomplete="current-password" placeholder="请输入当前密码"></div>' +
              '<div class="field"><label>新密码</label><input class="input" type="password" name="next" autocomplete="new-password" placeholder="至少 6 位">' +
                '<div class="hint">建议包含字母与数字，不要与官网后台其他系统重复。</div></div>' +
              '<button class="btn btn--block" type="submit">更新密码</button>' +
            '</div>' +
          '</form>' +

          '<div class="card"><div class="card-head"><h2>发布说明</h2></div><div class="card-body">' +
            '<ul class="help-list">' +
              '<li>' + ICON.check + '<span>案例与资讯保存后立即生效，无需重启服务。</span></li>' +
              '<li>' + ICON.check + '<span>未勾选「发布」的内容只存在于后台，前台不展示。</span></li>' +
              '<li>' + ICON.check + '<span>数据保存在 MySQL 数据库，建议每周用 <code>deploy/备份数据库.bat</code> 备份一次。</span></li>' +
              '<li>' + ICON.check + '<span>前台表单提交会进入「询盘管理」，默认状态为待处理。</span></li>' +
            '</ul></div></div>' +
        '</div>' +
      '</div>';
  }

  function collectSettingsPayload() {
    const payload = {};
    const base = document.querySelector('form[data-form="settings"]');
    if (base) {
      const fd = new FormData(base);
      fd.forEach((v, k) => { payload[k] = v; });
    }
    // 邮件配置为独立表单，合并进同一个设置接口
    const mailForm = document.querySelector('form[data-form="mail"]');
    if (mailForm) {
      const fd = new FormData(mailForm);
      const f = (k) => String(fd.get(k) || '');
      payload.mail = {
        enabled: fd.has('mailEnabled'),
        host: f('mailHost'),
        port: Number(f('mailPort')) || 465,
        secure: f('mailSecure') || 'ssl',
        user: f('mailUser'),
        pass: f('mailPass'),
        from: f('mailFrom'),
        to: f('mailTo'),
        onNewOnly: fd.has('mailOnNewOnly')
      };
    }
    return payload;
  }

  async function saveSettings(form) {
    const payload = collectSettingsPayload();
    const btn = form.querySelector('button[type="submit"]');
    const original = btn.textContent;
    btn.disabled = true;
    btn.textContent = '保存中…';
    try {
      await api.put('/api/admin/settings', payload);
      toast('设置已保存' + (payload.mail && payload.mail.enabled ? '，邮件通知已生效' : ''));
      await renderView();
    } catch (err) {
      toast(err.message, 'err');
      btn.disabled = false;
      btn.textContent = original;
    }
  }

  async function sendTestMail() {
    // 先把当前表单里的邮件配置保存下来，再发测试邮件
    const payload = collectSettingsPayload();
    try {
      await api.put('/api/admin/settings', payload);
    } catch (err) {
      return toast(err.message, 'err');
    }
    const btn = document.querySelector('[data-act="test-mail"]');
    if (btn) { btn.disabled = true; btn.textContent = '发送中…'; }
    try {
      const res = await api.post('/api/admin/mail/test', {});
      toast('测试邮件已发送到 ' + (res && res.to ? res.to : '收件邮箱'));
    } catch (err) {
      toast(err.message, 'err');
    } finally {
      if (btn && btn.isConnected) { btn.disabled = false; btn.textContent = '发送测试邮件'; }
    }
  }

  async function changePassword(form) {
    const fd = new FormData(form);
    const current = String(fd.get('current') || '');
    const next = String(fd.get('next') || '');
    if (!current) return toast('请输入当前密码', 'err');
    if (next.length < 6) return toast('新密码至少 6 位', 'err');
    const btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = '更新中…';
    try {
      await api.post('/api/admin/password', { current, next });
      toast('密码已更新');
      form.reset();
    } catch (err) {
      toast(err.message, 'err');
    } finally {
      btn.disabled = false;
      btn.textContent = '更新密码';
    }
  }

  /* ------------------------------ 图片字段 ------------------------------ */
  /* 把旧的纯文本 body 数组转成 HTML（升级兼容） */
  function bodyToHtml(arr) {
    if (!Array.isArray(arr) || !arr.length) return '';
    return arr.map((p) => '<p>' + esc(p) + '</p>').join('');
  }

  /* 富文本编辑器：contenteditable + 工具栏 + 隐藏 textarea 承载 HTML */
  function richEditorHTML(value) {
    const html = value || '';
    return '<div class="rich-editor" data-rich-editor>' +
      '<div class="rich-toolbar" data-rich-toolbar>' +
        '<button type="button" data-rich-cmd="bold" title="加粗"><b>B</b></button>' +
        '<button type="button" data-rich-cmd="italic" title="斜体"><i>I</i></button>' +
        '<button type="button" data-rich-cmd="underline" title="下划线"><u>U</u></button>' +
        '<span class="sep"></span>' +
        '<button type="button" data-rich-cmd="formatBlock" data-value="h3" title="小标题">H3</button>' +
        '<button type="button" data-rich-cmd="formatBlock" data-value="p" title="正文">¶</button>' +
        '<span class="sep"></span>' +
        '<button type="button" data-rich-cmd="insertUnorderedList" title="项目符号">• 列表</button>' +
        '<button type="button" data-rich-cmd="insertOrderedList" title="编号列表">1. 列表</button>' +
        '<span class="sep"></span>' +
        '<button type="button" class="rich-img-btn" data-rich-img title="插入图片">' + ICON.image + ' 插图</button>' +
      '</div>' +
      '<div class="rich-body" data-rich-body contenteditable="true" data-placeholder="在此撰写正文，可直接粘贴文字，或点击「插图」在光标处插入图片…">' +
        html +
      '</div>' +
      '<textarea name="bodyHtml" data-rich-src hidden></textarea>' +
    '</div>';
  }
  function imageFieldHTML(value, opts) {
    const v = value || '';
    opts = opts || {};
    const name = opts.name || 'image';
    const labelText = opts.label || '封面图片';
    const hint = opts.hint || '建议 16:9（如 1200×675），单张不超过 4MB；上传后自动压缩到 1600px 宽';
    return '<div class="field full"><label>' + esc(labelText) + '</label>' +
      '<div class="image-field">' +
        '<div class="image-preview' + (v ? ' has-img' : '') + '" data-image-preview>' +
          (v ? '<img src="' + esc(v) + '" alt="">' : '<span>未上传</span>') +
        '</div>' +
        '<div class="image-controls">' +
          '<div style="display:flex;gap:8px;flex-wrap:wrap">' +
            '<label class="btn btn--ghost btn--sm">上传图片<input type="file" accept="image/*" data-act="pick-image" hidden></label>' +
            '<button class="btn btn--ghost btn--sm" type="button" data-act="clear-image">移除</button>' +
          '</div>' +
          '<input class="input" name="' + esc(name) + '" value="' + esc(v) + '" placeholder="或粘贴图片地址（/uploads/… 或 https://…）">' +
          '<div class="hint">' + esc(hint) + '</div>' +
        '</div>' +
      '</div></div>';
  }

  function updateImagePreview(field, url) {
    const box = field.querySelector('[data-image-preview]');
    if (!box) return;
    box.classList.toggle('has-img', !!url);
    box.innerHTML = url ? '<img src="' + esc(url) + '" alt="">' : '<span>未上传</span>';
  }

  function resizeImage(file) {
    return new Promise((resolve, reject) => {
      if (!/^image\//.test(file.type)) return reject(new Error('请选择图片文件'));
      if (file.size > 12 * 1024 * 1024) return reject(new Error('原图不能超过 12MB'));

      const img = new Image();
      const objectUrl = URL.createObjectURL(file);
      img.onload = () => {
        const maxW = 1600;
        const scale = Math.min(1, maxW / img.width);
        const w = Math.max(1, Math.round(img.width * scale));
        const h = Math.max(1, Math.round(img.height * scale));
        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, w, h);
        ctx.drawImage(img, 0, 0, w, h);
        URL.revokeObjectURL(objectUrl);
        resolve(canvas.toDataURL('image/jpeg', 0.86));
      };
      img.onerror = () => {
        URL.revokeObjectURL(objectUrl);
        reject(new Error('图片读取失败，请换一张试试'));
      };
      img.src = objectUrl;
    });
  }

  /* ------------------------------ 富文本编辑器 ------------------------------ */
  /* 把可编辑区内容同步到隐藏 textarea，并清理空段落 */
  function syncRichEditor(form) {
    const editors = $$('.rich-editor', form);
    editors.forEach((ed) => {
      const body = $('[data-rich-body]', ed);
      const src = $('[data-rich-src]', ed);
      if (!body || !src) return;
      let html = body.innerHTML;
      // 空段落清理
      html = html.replace(/<p>(?:\s|&nbsp;|<br\s*\/?>)*<\/p>/gi, '');
      // 纯空白即视为空
      if (html.replace(/<[^>]+>/g, '').replace(/&nbsp;/g, '').trim() === '') html = '';
      src.value = html;
    });
  }

  /* 记录当前光标所在的富文本编辑器（用于工具栏和插图） */
  let activeRichBody = null;

  function currentRichEditor() {
    return activeRichBody ? activeRichBody.closest('.rich-editor') : null;
  }

  function execRich(cmd, value) {
    const body = activeRichBody;
    if (!body) return;
    body.focus();
    document.execCommand(cmd, false, value);
  }

  /* 在光标处插入图片（上传后） */
  function insertImageIntoRich(url) {
    const body = activeRichBody;
    if (!body) return;
    body.focus();
    const img = document.createElement('img');
    img.src = url;
    img.alt = '';
    // 在光标处插入
    const sel = window.getSelection();
    if (sel && sel.rangeCount) {
      const range = sel.getRangeAt(0);
      if (body.contains(range.commonAncestorContainer) || range.commonAncestorContainer === body) {
        range.deleteContents();
        range.insertNode(img);
        // 插入后补一个空段落，方便继续输入
        const p = document.createElement('p');
        p.appendChild(document.createElement('br'));
        if (img.nextSibling) body.insertBefore(p, img.nextSibling);
        else body.appendChild(p);
        // 把光标移到新段落
        const r2 = document.createRange();
        r2.setStart(p, 0);
        r2.collapse(true);
        sel.removeAllRanges();
        sel.addRange(r2);
        return;
      }
    }
    // 兜底：直接追加
    body.appendChild(img);
  }

  /* 上传正文图片（复用 resizeImage + /api/admin/uploads） */
  async function uploadRichImage(file) {
    const dataUrl = await resizeImage(file);
    const res = await api.post('/api/admin/uploads', { data: dataUrl });
    return res.url;
  }

  /* 正文图片点击后选中、可删除 */
  function bindRichImageEvents(body) {
    body.addEventListener('click', (e) => {
      const img = e.target.closest('img');
      if (!img) return;
      $$('.rich-body img', body.closest('.rich-editor')).forEach((im) => im.classList.remove('rich-selected'));
      img.classList.add('rich-selected');
      showRichImagePopup(img, body);
    });
    body.addEventListener('keydown', (e) => {
      if ((e.key === 'Delete' || e.key === 'Backspace') && activeRichBody === body) {
        const sel = window.getSelection();
        if (sel && sel.rangeCount && sel.getRangeAt(0).commonAncestorContainer) {
          // 交给浏览器默认处理（选中图片时删除）
        }
      }
    });
  }

  function showRichImagePopup(img, body) {
    // 已有弹层则移除
    $$('.rich-img-pop').forEach((p) => p.remove());
    const pop = document.createElement('div');
    pop.className = 'rich-img-pop';
    pop.innerHTML =
      '<button type="button" data-rich-img-del>删除图片</button>' +
      '<button type="button" data-rich-img-keep>保留</button>';
    const rect = img.getBoundingClientRect();
    const mask = body.closest('.modal-mask');
    if (mask) {
      const maskRect = mask.getBoundingClientRect();
      pop.style.top = (rect.top - maskRect.top + 8) + 'px';
      pop.style.left = (rect.left - maskRect.left) + 'px';
      mask.appendChild(pop);
    } else {
      // 整页编辑（无弹层）：用 fixed 定位，避免随文档滚动错位
      pop.style.position = 'fixed';
      pop.style.top = (rect.top + 8) + 'px';
      pop.style.left = rect.left + 'px';
      document.body.appendChild(pop);
    }

    pop.addEventListener('click', (e) => {
      const del = e.target.closest('[data-rich-img-del]');
      if (del) {
        img.remove();
        pop.remove();
        return;
      }
      if (e.target.closest('[data-rich-img-keep]')) pop.remove();
    });
    // 点击其他区域关闭
    const onDoc = (e) => {
      if (!pop.contains(e.target) && e.target !== img) { pop.remove(); document.removeEventListener('mousedown', onDoc); }
    };
    setTimeout(() => document.addEventListener('mousedown', onDoc), 0);
  }

  /* ------------------------------ 栏目管理 ------------------------------ */
  const CAT_TYPE_LABEL = { news: '文章模型', case: '案例模型', product: '产品模型', page: '专题模型' };

  function catTypeLabel(type) {
    const m = (state.models || []).find((x) => x.id === type);
    if (m) return m.name;
    if (CAT_TYPE_LABEL[type]) return CAT_TYPE_LABEL[type];
    const ct = (state.contentTypes || []).find((t) => t.id === type);
    return ct ? ct.name : type;
  }

  /** 栏目按 parent_id 排成树形顺序（父在前，子紧随） */
  function categoryTree(list) {
    const byParent = {};
    (list || []).forEach((c) => {
      const pid = c.parentId || '';
      (byParent[pid] = byParent[pid] || []).push(c);
    });
    const order = [];
    const walk = (pid, depth, seen) => {
      (byParent[pid] || []).forEach((c) => {
        if (seen.has(c.id)) return;
        seen.add(c.id);
        order.push(Object.assign({}, c, { _depth: depth }));
        walk(c.id, depth + 1, seen);
      });
    };
    walk('', 0, new Set());
    // 孤立节点（父级被删或环形）兜底追加
    (list || []).forEach((c) => {
      if (!order.some((x) => x.id === c.id)) order.push(Object.assign({}, c, { _depth: 0 }));
    });
    return order;
  }

  /* 导航在前台的落地地址（与 php/lib/tags.php 的 wz_nav_link 保持一致） */
  function navPreviewUrl(n) {
    if (!n) return '';
    // 绑定了内容栏目 → /{栏目标识}/；专题走模板页
    if (n.catId && n.slug && n.model && n.model !== 'link') {
      if (n.model === 'page') return n.template ? '/' + n.template : '/' + n.slug + '/';
      return '/' + n.slug + '/';
    }
    const url = String(n.url || '').trim();
    if (url === '') return '/index.html';
    if (/^(https?:)?\/\//i.test(url) || /^(mailto|tel):/i.test(url)) return url;
    if (url.charAt(0) === '#') return '/index.html' + url;
    return url.charAt(0) === '/' ? url : '/' + url;
  }

  /* 栏目在前台的落地地址：/{栏目标识}/，专题走模板页 */
  function catPreviewUrl(c) {
    if (!c || !c.id) return '';
    if (c.type === 'page') return c.template ? '/' + c.template : (c.slug ? '/' + c.slug + '/' : '');
    if (c.slug) return '/' + c.slug + '/';
    const nav = (state.navs || []).find((n) => n.id === c.navId);
    if (nav) return navPreviewUrl(nav);
    return '/index.html';
  }

  /* 预览按钮：能定位到前台页面就开新窗口，定位不到就给个灰按钮说明原因 */
  /** 列表里的文章编号小标签 */
  const idChip = (it) => (it && Number(it.nid) > 0) ? '<span class="id-chip" title="文章 ID">#' + Number(it.nid) + '</span>' : '';

  /** 编辑弹窗顶部：文章 ID 与前台地址（只读） */
  function articleIdBox(item) {
    const nid = Number((item && item.nid) || 0);
    if (!nid) return '<div class="idbox idbox--new"><span class="k">文章 ID</span><b>保存后自动分配</b></div>';
    const url = (item && item.url) || '';
    return '<div class="idbox"><span class="k">文章 ID</span><b>#' + nid + '</b>' +
      (url ? '<span class="k">前台地址</span><a href="' + esc(url) + '" target="_blank" rel="noopener">' + esc(url) + '</a>'
           : '<span class="k">前台地址</span><span class="muted">文章还没归到栏目，保存栏目后生成</span>') +
    '</div>';
  }

  function previewBtn(url, tip) {
    if (!url) {
      return '<span class="btn btn--ghost btn--sm" title="' + esc(tip || '这个类型还没有对应的前台页面') +
        '" style="margin-right:4px;opacity:.45;cursor:not-allowed">' + ICON.external + ' 预览</span>';
    }
    return '<a class="btn btn--ghost btn--sm" href="' + esc(url) + '" target="_blank" rel="noopener" ' +
      'title="前台打开 ' + esc(url) + '" style="margin-right:4px">' + ICON.external + ' 预览</a>';
  }

  function categoryRows(list) {
    if (!list.length) {
      return '<tr><td colspan="8"><div class="empty">' + ICON.categories +
        '<h3>还没有栏目</h3><p>点击右上角「新建栏目」添加。</p></div></td></tr>';
    }
    return list.map((c) => (
      '<tr>' +
        '<td><div class="t" style="font-weight:600;color:var(--ink);padding-left:' + ((c._depth || 0) * 18) + 'px">' +
          ((c._depth || 0) ? '<span class="cell-muted" style="margin-right:6px">└</span>' : '') + esc(c.name) + '</div>' +
          '<div class="cell-muted" style="font-size:12px;padding-left:' + ((c._depth || 0) * 18) + 'px">' +
          (c.type === 'news' ? 'news.html#' : '#') + esc(c.slug || c.id) + '</div></td>' +
        '<td class="nowrap"><span class="tag' + (c.type === 'page' ? ' tag--amber' : '') + '">' + esc(catTypeLabel(c.type)) + '</span></td>' +
        '<td class="nowrap cell-muted">' + (c.parentId
          ? esc((state.categories || []).find((x) => x.id === c.parentId)?.name || '已失效')
          : '—') + '</td>' +
        '<td class="nowrap cell-muted">' + (c.navId
          ? esc((state.navs || []).find((n) => n.id === c.navId)?.name || '已关联')
          : '—') + '</td>' +
        '<td class="nowrap cell-muted">' + (c.count || 0) + ' 项</td>' +
        '<td class="nowrap">' + (c.visible === false
          ? '<span class="tag tag--gray">已隐藏</span>'
          : '<span class="tag tag--green">显示中</span>') + '</td>' +
        '<td class="nowrap">' +
          '<button class="icon-btn" data-act="move-cat" data-id="' + esc(c.id) + '" data-dir="-1" title="上移">↑</button>' +
          '<button class="icon-btn" data-act="move-cat" data-id="' + esc(c.id) + '" data-dir="1" title="下移">↓</button>' +
        '</td>' +
        '<td class="nowrap" style="text-align:right">' +
          previewBtn(catPreviewUrl(c),
            c.type === 'product' ? '产品分类还没有对应的前台页面' : '这个栏目还没有对应的前台页面') +
          '<button class="btn btn--ghost btn--sm" data-act="edit-cat" data-id="' + esc(c.id) + '">' + ICON.edit + ' 编辑</button>' +
          '<button class="icon-btn danger" data-act="del-cat" data-id="' + esc(c.id) + '" title="删除" style="margin-left:4px">' + ICON.trash + '</button>' +
        '</td>' +
      '</tr>'
    )).join('');
  }

  function categoryForm(c) {
    const isNew = !c.id;
    const cover = c.cover || 'cv-1';
    const navOpts = ['<option value="">不关联前台导航</option>'].concat(
      (state.navs || []).map((n) => '<option value="' + esc(n.id) + '"' + (c.navId === n.id ? ' selected' : '') + '>' + esc(n.name) + '</option>')
    ).join('');
    const modelOpts = (state.models || []).map((m) =>
      '<option value="' + esc(m.id) + '"' + (c.type === m.id ? ' selected' : '') + '>' + esc(m.name) + ' — ' + esc(m.desc) + '</option>').join('');
    const parentOpts = ['<option value="">作为顶级栏目</option>'].concat(
      (state.categories || []).filter((x) => x.id !== c.id && x.type === c.type)
        .map((x) => '<option value="' + esc(x.id) + '"' + (c.parentId === x.id ? ' selected' : '') + '>放在「' + esc(x.name) + '」下面</option>')
    ).join('');
    const tplOpts = ['<option value="">（不指定）</option>'].concat(
      ['about.html','contact.html','solutions.html','index.html'].map((f) =>
        '<option value="' + f + '"' + (c.template === f ? ' selected' : '') + '>' + f + '</option>')
    ).join('');
    return '<form data-form="category" data-id="' + esc(c.id || '') + '" class="form-stack" novalidate>' +
      '<div class="field"><label>栏目名称<span class="req">*</span></label>' +
        '<input class="input" name="name" value="' + esc(c.name || '') + '" maxlength="20" placeholder="例如：选型指南"></div>' +
      '<div class="form-grid">' +
        '<div class="field"><label>标识（slug）</label>' +
          '<input class="input" name="slug" value="' + esc(c.slug || '') + '" maxlength="30" placeholder="hangye">' +
          '<div class="hint">用于网址锚点，如 news.html#hangye，只允许小写字母、数字与短横线</div></div>' +
        '<div class="field"><label>内容模型</label>' +
          '<select class="select" name="type">' + modelOpts + '</select>' +
          '<div class="hint">模型决定这个栏目放什么内容、后台进哪个管理菜单；一个模型可被多个栏目共用</div>' +
        '</div>' +
        '<div class="field"><label>上级栏目</label>' +
          '<select class="select" name="parentId">' + parentOpts + '</select>' +
          '<div class="hint">可多级嵌套，如「案例 → 制造业 → PCB」</div></div>' +
        '<div class="field"><label>前台模板（专题专用）</label>' +
          '<select class="select" name="template">' + tplOpts + '</select>' +
          '<div class="hint">仅「专题模型」需要填：这个专题用哪个页面模板渲染，如 about.html</div></div>' +
        '<div class="field"><label>关联前台导航</label>' +
          '<select class="select" name="navId">' + navOpts + '</select>' +
          '<div class="hint">选一个前台菜单项，这个栏目就会挂到它下面</div></div>' +
      '</div>' +
      '<div class="field"><label>栏目简介</label>' +
        '<textarea class="textarea" name="description" rows="2" maxlength="200" placeholder="一句话说明这个栏目放什么内容">' + esc(c.description || '') + '</textarea>' +
        '<div class="hint">前台可作为栏目副标题，也是 SEO 描述的兜底。</div></div>' +
      '<div class="module-box"><div class="module-head">栏目文案<span class="sub">给前台模板输出用</span></div>' +
        '<div class="field"><label>栏目标题</label>' +
          '<input class="input" name="customTitle" value="' + esc(c.customTitle || '') + '" maxlength="200" placeholder="留空用栏目名">' +
          '<div class="hint">前台模板里用 <code>{wzcms:cat_title}</code> 输出，只影响正文，不影响 SEO。</div></div>' +
        '<div class="field"><label>栏目描述</label>' +
          '<textarea class="textarea" name="customDesc" rows="3" maxlength="600" placeholder="留空则不输出这一段">' + esc(c.customDesc || '') + '</textarea>' +
          '<div class="hint">前台模板里用 <code>{wzcms:cat_custom_desc}</code> 输出。</div></div>' +
      '</div>' +
      '<div class="module-box"><div class="module-head">栏目 SEO<span class="sub">不填就跟随模板与栏目名</span></div>' +
        '<div class="field"><label>SEO 标题</label>' +
          '<input class="input" name="seoTitle" value="' + esc(c.seoTitle || '') + '" maxlength="300" placeholder="留空跟随模板">' +
          '<div class="hint">这个栏目前台页面的 &lt;title&gt;。</div></div>' +
        '<div class="field"><label>SEO 描述</label>' +
          '<textarea class="textarea" name="seoDescription" rows="2" maxlength="600" placeholder="留空跟随模板">' + esc(c.seoDescription || '') + '</textarea></div>' +
        '<div class="field"><label>SEO 关键词</label>' +
          '<input class="input" name="seoKeywords" value="' + esc(c.seoKeywords || '') + '" maxlength="300" placeholder="行业资讯,建站动态">' +
          '<div class="hint">多个关键词用英文逗号分隔。</div></div>' +
      '</div>' +
      '<div class="field"><label>封面配色</label><div class="cover-picker">' +
        COVERS.map((cv, i) => (
          '<label><input type="radio" name="cover" value="' + cv + '"' + (cover === cv ? ' checked' : '') + '>' +
          '<span class="sw ' + cv + '">0' + (i + 1) + '</span></label>'
        )).join('') +
      '</div><div class="hint">列表卡片未上传图片时的封面颜色</div></div>' +
      (isNew ? '<div class="hint" style="margin-top:-4px">提示：栏目现在统一在「导航栏目」里管理，' +
        '新建导航栏目即可同时建好栏目。</div>' : '') +
      '<label class="switch"><input type="checkbox" name="visible"' + (c.visible !== false ? ' checked' : '') +
        '><span class="track"></span>在前台显示</label>' +
      '<div class="modal-foot" style="padding:16px 0 0;margin-top:4px"><div class="note">保存后前台即时生效</div>' +
        '<div class="right"><button class="btn btn--ghost" type="button" data-close>取消</button>' +
        '<button class="btn" type="submit">保存栏目</button></div></div>' +
    '</form>';
  }

  function openCategoryEditor(cat) {
    openModal({
      title: cat ? '编辑栏目' : '新建栏目',
      sub: cat ? catTypeLabel(cat.type) : '选择内容模型，栏目只负责分类与层级',
      body: categoryForm(cat || { type: 'news', visible: true, cover: 'cv-1' })
    });
  }

  async function saveCategory(form) {
    const typeEl = form.querySelector('[name="type"]');
    const navEl = form.querySelector('[name="navId"]');
    const payload = {
      name: form.querySelector('[name="name"]').value,
      slug: form.querySelector('[name="slug"]').value,
      type: typeEl ? typeEl.value : 'news',
      parentId: form.querySelector('[name="parentId"]')?.value || '',
      template: form.querySelector('[name="template"]')?.value || '',
      navId: navEl ? navEl.value : '',
      visible: form.querySelector('[name="visible"]').checked
    };
    ['seoTitle', 'seoDescription', 'seoKeywords'].forEach((k) => {
      const el = form.querySelector('[name="' + k + '"]');
      if (el) payload[k] = el.value.trim();
    });
    ['customTitle', 'customDesc'].forEach((k) => {
      const el = form.querySelector('[name="' + k + '"]');
      if (el) payload[k] = el.value.trim();
    });
    const descEl = form.querySelector('[name="description"]');
    if (descEl) payload.description = descEl.value.trim();
    const coverEl = form.querySelector('[name="cover"]:checked');
    if (coverEl) payload.cover = coverEl.value;
    if (!payload.name.trim()) return toast('请填写栏目名称', 'err');

    const id = form.getAttribute('data-id');
    const btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = '保存中…';
    try {
      if (id) await api.put('/api/admin/categories/' + encodeURIComponent(id), payload);
      else await api.post('/api/admin/categories', payload);
      closeModal();
      toast(id ? '栏目已更新' : '栏目已创建');
      await renderView();
    } catch (err) {
      toast(err.message, 'err');
      btn.disabled = false;
      btn.textContent = '保存栏目';
    }
  }

  async function moveCategory(id, dir) {
    const cat = (state.categories || []).find((c) => c.id === id);
    if (!cat) return;
    const sameType = (state.categories || [])
      .filter((c) => c.type === cat.type)
      .sort((a, b) => (a.order || 0) - (b.order || 0));
    const idx = sameType.findIndex((c) => c.id === id);
    const target = sameType[idx + dir];
    if (!target) return;

    const a = cat.order || 0;
    const b = target.order || 0;
    try {
      await api.put('/api/admin/categories/' + encodeURIComponent(cat.id), Object.assign({}, cat, { order: b }));
      await api.put('/api/admin/categories/' + encodeURIComponent(target.id), Object.assign({}, target, { order: a }));
      await viewNavs($('#view'));
    } catch (err) {
      toast(err.message, 'err');
    }
  }

  /* ------------------------------ 友情链接 ------------------------------ */
  function linkRows(list) {
    if (!list.length) {
      return '<tr><td colspan="5"><div class="empty">' + ICON.link +
        '<h3>还没有友情链接</h3><p>点击右上角「新建友链」添加，保存后首页底部即时展示。</p></div></td></tr>';
    }
    return list.map((l) => (
      '<tr>' +
        '<td><div class="cell-title" style="min-width:auto">' +
          (l.logo ? '<img class="fl-thumb" src="' + esc(l.logo) + '" alt="">' : '') +
          '<div><div class="t">' + esc(l.name) + '</div>' +
          '<div class="s">' + esc(l.url) + '</div></div>' +
        '</div></td>' +
        '<td class="cell-muted" style="max-width:260px">' + esc(l.desc || '—') + '</td>' +
        '<td class="nowrap">' +
          '<button type="button" class="tag ' + (l.visible ? 'tag--green' : 'tag--gray') + '" ' +
            'data-act="toggle-link" data-id="' + esc(l.id) + '" title="点击切换显示 / 隐藏" style="cursor:pointer">' +
            (l.visible ? '显示中' : '已隐藏') +
          '</button></td>' +
        '<td class="nowrap">' +
          '<button class="icon-btn" data-act="move-link" data-id="' + esc(l.id) + '" data-dir="-1" title="上移">↑</button>' +
          '<button class="icon-btn" data-act="move-link" data-id="' + esc(l.id) + '" data-dir="1" title="下移">↓</button>' +
        '</td>' +
        '<td class="nowrap" style="text-align:right">' +
          '<button class="btn btn--ghost btn--sm" data-act="edit-link" data-id="' + esc(l.id) + '">' + ICON.edit + ' 编辑</button>' +
          '<button class="icon-btn danger" data-act="del-link" data-id="' + esc(l.id) + '" title="删除" style="margin-left:4px">' + ICON.trash + '</button>' +
        '</td>' +
      '</tr>'
    )).join('');
  }

  async function viewLinks(view) {
    state.links = await api.get('/api/admin/links');
    const keyword = state.search.trim().toLowerCase();
    const list = keyword
      ? state.links.filter((l) => (l.name + ' ' + l.url + ' ' + (l.desc || '')).toLowerCase().includes(keyword))
      : state.links;

    const active = state.links.filter((l) => l.visible).length;

    view.innerHTML =
      '<div class="page-head"><div><h2>友情链接</h2>' +
        '<p>共 ' + state.links.length + ' 条，其中 ' + active + ' 条在首页显示。列表顺序即首页展示顺序。</p></div>' +
        '<div class="actions"><button class="btn" data-act="new-link">' + ICON.plus + ' 新建友链</button></div></div>' +
      '<div class="card">' +
        '<div class="toolbar">' +
          '<div class="search">' + ICON.search +
            '<input class="input" placeholder="搜索名称、网址或简介" value="' + esc(state.search) + '" data-act="search" data-scope="links"></div>' +
          '<span class="cell-muted">共 ' + list.length + ' 条结果</span>' +
        '</div>' +
        '<div class="table-wrap"><table>' +
          '<thead><tr><th>站点</th><th>简介</th><th class="nowrap">状态</th><th class="nowrap">排序</th><th style="width:170px"></th></tr></thead>' +
          '<tbody>' + linkRows(list) + '</tbody></table></div>' +
      '</div>';
  }

  function linkForm(l) {
    return '<form data-form="link" data-id="' + esc(l.id || '') + '" class="form-stack" novalidate>' +
      '<div class="field"><label>站点名称<span class="req">*</span></label>' +
        '<input class="input" name="name" value="' + esc(l.name || '') + '" maxlength="40" placeholder="例如：阿里云"></div>' +
      '<div class="field"><label>链接地址<span class="req">*</span></label>' +
        '<input class="input" name="url" value="' + esc(l.url || '') + '" maxlength="300" placeholder="https://www.example.com">' +
        '<div class="hint">只支持 http:// 或 https://，只填域名会自动补 https://；前台以新窗口打开并带 nofollow</div></div>' +
      '<div class="field"><label>一句话简介</label>' +
        '<input class="input" name="desc" value="' + esc(l.desc || '') + '" maxlength="100" placeholder="例如：云服务器 · 域名与 CDN"></div>' +
      imageFieldHTML(l.logo, {
        name: 'logo', label: '站点 LOGO（可选）',
        hint: '方形小图标，建议 64×64；留空则只显示名称与简介'
      }) +
      '<label class="switch"><input type="checkbox" name="visible"' + (l.visible !== false ? ' checked' : '') +
        '><span class="track"></span>在首页显示</label>' +
      '<div class="modal-foot" style="padding:16px 0 0;margin-top:4px"><div class="note">保存后首页即时生效</div>' +
        '<div class="right"><button class="btn btn--ghost" type="button" data-close>取消</button>' +
        '<button class="btn" type="submit">保存友链</button></div></div>' +
    '</form>';
  }

  function openLinkEditor(link) {
    openModal({
      title: link ? '编辑友情链接' : '新建友情链接',
      sub: link ? link.url : '首页底部「友情链接」栏',
      body: linkForm(link || { visible: true })
    });
  }

  async function saveLink(form) {
    const payload = {
      name: form.querySelector('[name="name"]').value.trim(),
      url: form.querySelector('[name="url"]').value.trim(),
      desc: form.querySelector('[name="desc"]').value.trim(),
      logo: form.querySelector('[name="logo"]').value.trim(),
      visible: form.querySelector('[name="visible"]').checked
    };
    if (!payload.name) return toast('请填写站点名称', 'err');
    if (!/^https?:\/\//i.test(payload.url) && !/^[\w.-]+\.[a-z]{2,}/i.test(payload.url)) {
      return toast('请填写以 http:// 或 https:// 开头的链接地址', 'err');
    }

    const id = form.getAttribute('data-id');
    const btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = '保存中…';
    try {
      if (id) await api.put('/api/admin/links/' + encodeURIComponent(id), payload);
      else await api.post('/api/admin/links', payload);
      closeModal();
      toast(id ? '友情链接已更新' : '友情链接已创建');
      await renderView();
    } catch (err) {
      toast(err.message, 'err');
      btn.disabled = false;
      btn.textContent = '保存友链';
    }
  }

  async function moveLink(id, dir) {
    const list = (state.links || []).slice().sort((a, b) => (a.order || 0) - (b.order || 0));
    const idx = list.findIndex((l) => l.id === id);
    const target = list[idx + dir];
    if (idx < 0 || !target) return;

    const a = list[idx].order || 0;
    const b = target.order || 0;
    try {
      await api.put('/api/admin/links/' + encodeURIComponent(list[idx].id), Object.assign({}, list[idx], { order: b }));
      await api.put('/api/admin/links/' + encodeURIComponent(target.id), Object.assign({}, target, { order: a }));
      await viewLinks($('#view'));
    } catch (err) {
      toast(err.message, 'err');
    }
  }

  async function toggleLink(id) {
    const link = (state.links || []).find((l) => l.id === id);
    if (!link) return;
    try {
      await api.put('/api/admin/links/' + encodeURIComponent(id), Object.assign({}, link, { visible: !link.visible }));
      toast(link.visible ? '已隐藏，前台不再显示' : '已启用，前台可见');
      await viewLinks($('#view'));
    } catch (err) {
      toast(err.message, 'err');
    }
  }

  /* ------------------------------ 导航管理 ------------------------------ */
  async function viewNavs(view) {
    await loadCategories();
    await loadModels();
    await loadContentTypes();
    await loadTplFiles();
    state.navs = await api.get('/api/admin/navs');
    const tops = state.navs.filter((n) => !n.parent).sort((a, b) => a.order - b.order);
    const kidsOf = (pid) => state.navs.filter((n) => n.parent === pid).sort((a, b) => a.order - b.order);
    const navRows = tops.map((n) => navRowHTML(n, false) + kidsOf(n.id).map((c) => navRowHTML(c, true)).join('')).join('');

    view.innerHTML =
      '<div class="page-head"><div><h2>导航栏目</h2>' +
        '<p>一条导航栏目 = 一个前台菜单 + 一个内容栏目。新建时可直接「＋ 新建内容模型」，保存后左侧「内容」里会出现该模型的管理入口；' +
        '每个栏目还可以单独指定<strong>列表页模板</strong>与<strong>详情页模板</strong>，同一个模型的多个栏目能用不同版式。' +
        '选「专题模型」会自动生成一篇专题，点行尾「专题」编辑标题、SEO、正文和发布时间。仅做跳转的菜单选「仅链接」即可。</p></div>' +
        '<div class="actions"><button class="btn" data-act="new-nav">' + ICON.plus + ' 新建导航栏目</button></div></div>' +
      '<div class="card"><div class="table-wrap"><table class="nav-table">' +
        '<colgroup><col style="width:242px"><col><col style="width:170px"><col style="width:96px"><col style="width:294px"></colgroup>' +
        '<thead><tr><th>名称</th><th>链接地址</th><th class="nowrap">内容模型</th><th class="nowrap">状态</th><th class="nav-th-actions">操作</th></tr></thead>' +
        '<tbody>' + (navRows || '<tr><td colspan="5"><div class="empty">还没有导航栏目，点右上角新建。</div></td></tr>') + '</tbody>' +
      '</table></div></div>';
  }

  function navRowHTML(n, isChild) {
    // 内容模型：仅链接 / 文章 / 案例 / 产品 / 专题 / 自定义模型
    const modelId = n.model || (n.isModule ? n.moduleId : (n.catId ? 'news' : 'link'));
    const modelName = modelId === 'link' ? '仅链接' : catTypeLabel(modelId);
    const tagClass = modelId === 'page' ? ' tag--amber' : (modelId === 'link' ? ' tag--gray' : ' tag--blue');
    // 每类模型配一个图标块，列表一眼能区分
    const icoMap = {
      link: ['link', ' nav-ico--link'], page: ['news', ' nav-ico--page'],
      news: ['news', ''], case: ['cases', ' nav-ico--case'], product: ['products', ' nav-ico--product']
    };
    const ico = icoMap[modelId] || ['categories', ' nav-ico--custom'];
    // 副行：层级 / 排序
    const meta = [];
    if (isChild) meta.push('子栏目');
    if (Number(n.order || 0) !== 0) meta.push('排序 ' + n.order);
    // 栏目下已有内容条数：有内容就不能删栏目，列表里先标出来
    const cntChip = (modelId !== 'page' && Number(n.count || 0) > 0)
      ? '<span class="cnt" title="栏目下已有 ' + n.count + ' 条内容，删除栏目前需先清空">' + n.count + ' 条</span>' : '';
    // 栏目模板：列表页 / 详情页（留空=跟随模型默认）
    const tplInfo = [];
    if (n.listTemplate) tplInfo.push('列表 ' + n.listTemplate);
    if (n.detailTemplate) tplInfo.push('详情 ' + n.detailTemplate);
    const previewUrl = navPreviewUrl(n);
    return '<tr class="nav-row' + (isChild ? ' is-child' : '') + (n.visible ? '' : ' is-off') + '">' +
      '<td><div class="nav-name">' +
        '<span class="nav-ico' + ico[1] + '">' + ICON[ico[0]] + '</span>' +
        '<span class="nav-name-txt"><b>' + esc(n.name) + '</b>' +
          (meta.length ? '<span class="s">' + meta.map((m) => '<span>' + esc(m) + '</span>').join('<i></i>') + '</span>' : '') +
        '</span></div></td>' +
      '<td><span class="nav-url" title="' + esc(n.url || '') + '">' + esc(n.url || '—') + '</span></td>' +
      '<td><div class="nav-model"><span class="nav-model-row"><span class="tag' + tagClass + '">' + esc(modelName) + '</span>' + cntChip + '</span>' +
        (modelId === 'page' && n.pageId ? '<span class="tpl">专题内容已生成</span>' : '') +
        (tplInfo.length ? '<span class="tpl" title="' + esc(tplInfo.join(' · ')) + '">' + esc(tplInfo.join(' · ')) + '</span>' : '') +
      '</div></td>' +
      '<td><span class="badge nav-toggle ' + (n.visible ? 'ok' : '') + '" data-act="toggle-nav" data-id="' + esc(n.id) +
        '" title="点击切换显示 / 隐藏">' + (n.visible ? '显示' : '隐藏') + '</span></td>' +
      '<td class="nav-cell-actions"><div class="nav-actions">' +
        '<span class="nav-seg" title="调整顺序">' +
          '<button class="icon-btn" data-act="move-nav" data-id="' + esc(n.id) + '" data-dir="-1" title="上移">' + ICON.arrowUp + '</button>' +
          '<button class="icon-btn" data-act="move-nav" data-id="' + esc(n.id) + '" data-dir="1" title="下移">' + ICON.arrowDown + '</button>' +
        '</span>' +
        (previewUrl
          ? '<a class="icon-btn" href="' + esc(previewUrl) + '" target="_blank" rel="noopener" title="前台预览">' + ICON.external + '</a>'
          : '<span class="icon-btn is-disabled" title="该类型暂无前台页面">' + ICON.external + '</span>') +
        '<span class="nav-sep"></span>' +
        (modelId === 'page' ? '<button type="button" class="btn btn--ghost btn--sm" data-act="edit-page" data-id="' + esc(n.pageId || '') +
          '" title="编辑专题内容">' + ICON.edit + '专题</button>' : '') +
        '<button class="btn btn--ghost btn--sm" data-act="edit-nav" data-id="' + esc(n.id) + '" title="编辑导航栏目">' + ICON.edit + '编辑</button>' +
        '<button class="icon-btn danger" data-act="del-nav" data-id="' + esc(n.id) + '" title="删除">' + ICON.trash + '</button>' +
      '</div></td></tr>';
  }

  /* 新建内容模型时可选：菜单图标 + 启用字段 */
  const NAV_MODEL_ICONS = [['news', '文章'], ['cases', '案例'], ['products', '产品'], ['image', '图片'], ['categories', '分类'], ['link', '链接']];
  const NEW_MODEL_FIELDS = [
    ['summary', '简介'], ['intro', '详细介绍'], ['body', '正文'], ['points', '要点'],
    ['price', '价格'], ['unit', '单位'], ['mono', '编号'], ['image', '图片'], ['featured', '推荐'], ['date', '日期']
  ];
  const NEW_MODEL_DEFAULT_FIELDS = ['summary', 'intro', 'body', 'points', 'image'];

  function navForm(n) {
    const tops = (state.navs || []).filter((x) => !x.parent && x.id !== n.id);
    const opts = ['<option value="">作为一级菜单</option>'].concat(
      tops.map((t) => '<option value="' + esc(t.id) + '"' + (n.parent === t.id ? ' selected' : '') + '>放在「' + esc(t.name) + '」下面</option>')
    ).join('');
    const isNew = !n.id;
    const curModel = n.model || 'link';

    const builtinOpts = ['news', 'case', 'product', 'page'].map((k) => {
      const m = (state.models || []).find((x) => x.id === k) || {};
      return '<option value="' + k + '"' + (curModel === k ? ' selected' : '') + '>' + esc(m.name || k) + ' — ' + esc(m.desc || '') + '</option>';
    }).join('');
    const customOpts = (state.contentTypes || []).map((t) =>
      '<option value="' + esc(t.id) + '"' + (curModel === t.id ? ' selected' : '') + '>' + esc(t.name) + ' — 自定义内容模型</option>').join('');
    const modelOpts =
      '<optgroup label="仅跳转"><option value="link"' + (curModel === 'link' ? ' selected' : '') + '>仅链接（不建栏目）</option></optgroup>' +
      '<optgroup label="内置内容模型">' + builtinOpts + '</optgroup>' +
      (customOpts ? '<optgroup label="自定义内容模型">' + customOpts + '</optgroup>' : '') +
      '<optgroup label="新建"><option value="__new__"' + (curModel === '__new__' ? ' selected' : '') + '>＋ 新建内容模型…</option></optgroup>';

    // 模板文件清单：优先取当前模板包，取不到时给常见文件名兜底
    const TPL_LABELS = {
      'news.html': '资讯列表', 'cases.html': '案例列表', 'products.html': '产品列表',
      'news-detail.html': '资讯详情', 'case-detail.html': '案例详情', 'content-detail.html': '通用详情',
      'about.html': '关于我们', 'contact.html': '联系我们', 'solutions.html': '解决方案',
      'index.html': '首页', 'website.html': '网站建设', 'wzcms.html': 'WZCMS 介绍'
    };
    const tplList = ((state.tplFiles && state.tplFiles.length) ? state.tplFiles
      : ['news.html', 'cases.html', 'products.html', 'news-detail.html', 'case-detail.html', 'content-detail.html', 'about.html', 'contact.html'])
      .filter((f) => f !== '404.html');
    const tplLabel = (f) => (TPL_LABELS[f] ? f + ' · ' + TPL_LABELS[f] : f);
    const tplSelect = (name, cur) => '<select class="select" name="' + name + '">' +
      '<option value="">（跟随模型默认）</option>' +
      tplList.map((f) => '<option value="' + esc(f) + '"' + ((cur || '') === f ? ' selected' : '') + '>' + esc(tplLabel(f)) + '</option>').join('') +
      '</select>';

    const iconOpts = NAV_MODEL_ICONS.map(([k, l]) =>
      '<option value="' + k + '"' + (k === 'news' ? ' selected' : '') + '>' + l + '</option>').join('');
    const fieldChecks = NEW_MODEL_FIELDS.map(([k, l]) =>
      '<label class="chk"><input type="checkbox" name="newModelField" value="' + k + '"' +
      (NEW_MODEL_DEFAULT_FIELDS.indexOf(k) >= 0 ? ' checked' : '') + '><span>' + l + '</span></label>').join('');

    const isLink = curModel === 'link';
    const isPage = curModel === 'page';
    const isNewModel = curModel === '__new__';
    const showListTpl = !isLink && !isPage;

    return '<form data-form="nav" data-id="' + esc(n.id || '') + '" class="form-stack" novalidate>' +
      '<div class="field"><label>名称<span class="req">*</span></label>' +
        '<input class="input" name="name" value="' + esc(n.name || '') + '" maxlength="30" placeholder="例如：服务项目"></div>' +
      '<div class="field" data-nav-url' + (isLink ? '' : ' hidden') + '><label>链接地址<span class="req">*</span></label>' +
        '<input class="input" name="url" value="' + esc(n.url || '') + '" maxlength="300" placeholder="index.html 或 https://example.com">' +
        '<div class="hint">站内页面直接填文件名（如 service.html），系统会自动补成根路径；支持 http(s)、mailto、tel 与 #锚点。' +
        '只有「仅链接」需要填，绑了内容模型的栏目地址由栏目标识自动生成。</div></div>' +
      '<div class="form-grid">' +
        '<div class="field"><label>上级菜单</label><select class="input" name="parent">' + opts + '</select>' +
          '<div class="hint">只支持两级菜单。</div></div>' +
        '<div class="field"><label>打开方式</label><select class="input" name="target">' +
          '<option value="_self"' + (n.target !== '_blank' ? ' selected' : '') + '>当前窗口</option>' +
          '<option value="_blank"' + (n.target === '_blank' ? ' selected' : '') + '>新窗口</option></select></div>' +
        '<div class="field"><label>排序</label><input class="input" name="order" type="number" value="' + esc(n.order || 0) + '">' +
          '<div class="hint">数字越小越靠前。</div></div>' +
      '</div>' +

      '<div class="field"><label>内容模型<span class="req">*</span></label>' +
        '<select class="select" name="model">' + modelOpts + '</select>' +
        '<div class="hint">选「仅链接」只做菜单跳转；选内置或自定义模型会自动建好对应栏目；' +
        '选「＋ 新建内容模型」会同时建一个内容模型，并出现在左侧「内容」里管理内容，无需再单独配置。</div></div>' +

      // 新建内容模型的设置
      '<div data-nav-newmodel' + (isNewModel ? '' : ' hidden') + '>' +
        '<div class="module-box"><div class="module-head">新内容模型</div>' +
          '<div class="form-grid">' +
            '<div class="field"><label>模型名称<span class="req">*</span></label>' +
              '<input class="input" name="newModelName" maxlength="60" placeholder="例如：服务项目"></div>' +
            '<div class="field"><label>英文标识</label>' +
              '<input class="input" name="newModelId" maxlength="40" placeholder="serve（留空自动生成）">' +
              '<div class="hint">用于前台标签：<code>{wzcms:list type=serve}</code></div></div>' +
          '</div>' +
          '<div class="field"><label>菜单图标</label><select class="select" name="newModelIcon">' + iconOpts + '</select></div>' +
          '<div class="field"><label>启用字段</label><div class="chk-grid">' + fieldChecks + '</div>' +
            '<div class="hint">勾选的字段会出现在该模型的内容编辑表单里。</div></div>' +
        '</div></div>' +

      '<div data-nav-cat-fields' + (isLink ? ' hidden' : '') + '>' +
        '<div class="form-grid">' +
          '<div class="field"><label>标识（slug）</label>' +
            '<input class="input" name="slug" value="' + esc(n.slug || '') + '" maxlength="60" placeholder="hangye（留空自动生成编码）">' +
            '<div class="hint">栏目的英文标识，决定前台地址：<code>/{标识}/</code> 与 <code>/{标识}/{文章ID}</code>。没填会自动生成一个编码；' +
              '栏目地址由这里的标识自动生成，不需要另填链接地址。</div></div>' +
          '<div class="field" data-nav-tpl' + (isPage ? '' : ' hidden') + '><label>专题页模板</label>' +
            tplSelect('template', n.template) +
            '<div class="hint">专题用哪个模板渲染，如 about.html；前台用 {wzcms:page slug="标识"} 调用</div></div>' +
        '</div>' +
        '<div class="form-grid">' +
          '<div class="field" data-nav-listtpl' + (showListTpl ? '' : ' hidden') + '><label>列表页模板</label>' +
            tplSelect('listTemplate', n.listTemplate) +
            '<div class="hint">留空跟随模型（文章 news.html / 案例 cases.html）。选了独立模板后，' +
              '栏目前台地址固定为 <code>/{栏目标识}/</code>，文章为 <code>/{栏目标识}/{文章ID}</code>。</div></div>' +
          '<div class="field" data-nav-detailtpl' + (showListTpl ? '' : ' hidden') + '><label>详情页模板</label>' +
            tplSelect('detailTemplate', n.detailTemplate) +
            '<div class="hint">该栏目下内容详情用哪个模板，留空跟随模型默认。</div></div>' +
        '</div>' +

        // 栏目自定义标题 / 描述：给前台通用模板输出用，与 SEO 分开
        '<div class="module-box"><div class="module-head">栏目文案<span class="sub">给前台模板输出用</span></div>' +
          '<div class="field"><label>栏目标题</label>' +
            '<input class="input" name="customTitle" value="' + esc(n.customTitle || '') + '" maxlength="200" placeholder="留空用栏目名">' +
            '<div class="hint">前台模板里用 <code>{wzcms:cat_title}</code> 或 <code>[curcat:title]</code> 输出；' +
              '几个栏目共用一个模板时，用它区分各自的标题。</div></div>' +
          '<div class="field"><label>栏目描述</label>' +
            '<textarea class="textarea" name="customDesc" rows="3" maxlength="600" placeholder="留空则不输出这一段">' + esc(n.customDesc || '') + '</textarea>' +
            '<div class="hint">前台模板里用 <code>{wzcms:cat_custom_desc}</code> 或 <code>[curcat:custom_desc]</code> 输出。' +
              '只影响正文输出，不会改 SEO。</div></div>' +
        '</div>' +

        // 栏目独立 SEO：留空则沿用模板里的静态文案 / 栏目名
        '<div class="module-box"><div class="module-head">栏目 SEO<span class="sub">不填就跟随模板与栏目名</span></div>' +
          '<div class="form-grid">' +
            '<div class="field"><label>SEO 标题</label>' +
              '<input class="input" name="seoTitle" value="' + esc(n.seoTitle || '') + '" maxlength="300" placeholder="留空跟随模板">' +
              '<div class="hint">这个栏目的列表页 / 专题页 &lt;title&gt;。建议 30–60 字，带上品牌词。</div></div>' +
            '<div class="field"><label>SEO 关键词</label>' +
              '<input class="input" name="seoKeywords" value="' + esc(n.seoKeywords || '') + '" maxlength="300" placeholder="行业资讯,建站动态">' +
              '<div class="hint">多个关键词用英文逗号分隔。</div></div>' +
          '</div>' +
          '<div class="field"><label>SEO 描述</label>' +
            '<textarea class="textarea" name="seoDescription" rows="3" maxlength="600" placeholder="留空跟随模板">' + esc(n.seoDescription || '') + '</textarea>' +
            '<div class="hint">建议 60–160 字，写清楚这个栏目有什么内容，搜索引擎与分享卡片都用它。</div></div>' +
        '</div>' +
      '</div>' +

      '<label class="switch"><input type="checkbox" name="visible"' + (n.visible !== false ? ' checked' : '') +
        '><span class="track"></span>在前台显示</label>' +
      '<div class="modal-foot" style="padding:16px 0 0;margin-top:4px"><div class="note">保存后前台刷新即生效</div>' +
        '<div class="right"><button class="btn btn--ghost" type="button" data-close>取消</button>' +
        '<button class="btn" type="submit">保存</button></div></div>' +
    '</form>';
  }

  function openNavEditor(nav) {
    openModal({
      title: nav ? '编辑导航' : '新建导航',
      sub: nav ? nav.url : '前台主导航菜单',
      body: navForm(nav || { visible: true, target: '_self', order: (state.navs || []).length })
    });
  }

  async function saveNav(form) {
    const payload = {
      name: form.querySelector('[name="name"]').value.trim(),
      url: form.querySelector('[name="url"]').value.trim(),
      parent: form.querySelector('[name="parent"]').value,
      target: form.querySelector('[name="target"]').value,
      order: Number(form.querySelector('[name="order"]').value) || 0,
      visible: form.querySelector('[name="visible"]').checked
    };
    if (!payload.name) return toast('请填写名称', 'err');

    // 统一内容模型：由后端按模型自动建栏目 / 专题 / 内容入口
    const modelEl = form.querySelector('[name="model"]');
    payload.model = modelEl ? modelEl.value : 'link';
    // 只有「仅链接」必须填地址；栏目型导航的地址由栏目标识自动生成 /{标识}/
    if (payload.model === 'link' && !payload.url) return toast('「仅链接」需要填写链接地址', 'err');
    if (payload.model !== 'link') payload.url = '';
    const slugEl = form.querySelector('[name="slug"]');
    const tplEl = form.querySelector('[name="template"]');
    const listTplEl = form.querySelector('[name="listTemplate"]');
    const detailTplEl = form.querySelector('[name="detailTemplate"]');
    payload.slug = slugEl ? slugEl.value.trim() : '';
    payload.template = tplEl ? tplEl.value : '';
    payload.listTemplate = listTplEl ? listTplEl.value : '';
    payload.detailTemplate = detailTplEl ? detailTplEl.value : '';
    // 栏目独立 SEO（仅链接没有栏目，提交空值即可）
    const seoTitleEl = form.querySelector('[name="seoTitle"]');
    const seoDescEl = form.querySelector('[name="seoDescription"]');
    const seoKeysEl = form.querySelector('[name="seoKeywords"]');
    payload.seoTitle = seoTitleEl ? seoTitleEl.value.trim() : '';
    payload.seoDescription = seoDescEl ? seoDescEl.value.trim() : '';
    payload.seoKeywords = seoKeysEl ? seoKeysEl.value.trim() : '';
    // 栏目自定义标题 / 描述（仅链接没有栏目，提交空值即可）
    const ctTitleEl = form.querySelector('[name="customTitle"]');
    const ctDescEl = form.querySelector('[name="customDesc"]');
    payload.customTitle = ctTitleEl ? ctTitleEl.value.trim() : '';
    payload.customDesc = ctDescEl ? ctDescEl.value.trim() : '';

    // 「＋ 新建内容模型」：把模型配置一起提交，后端先建模再建栏目
    if (payload.model === '__new__') {
      const nm = form.querySelector('[name="newModelName"]');
      const nid = form.querySelector('[name="newModelId"]');
      const nic = form.querySelector('[name="newModelIcon"]');
      payload.newModelName = nm ? nm.value.trim() : '';
      payload.newModelId = nid ? nid.value.trim() : '';
      payload.newModelIcon = nic ? nic.value : 'news';
      payload.newModelFields = Array.from(form.querySelectorAll('[name="newModelField"]:checked')).map((x) => x.value);
      if (!payload.newModelName) return toast('请填写新内容模型的名称', 'err');
    }

    const id = form.getAttribute('data-id');
    const btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = '保存中…';
    try {
      let saved;
      if (id) saved = await api.put('/api/admin/navs/' + encodeURIComponent(id), payload);
      else saved = await api.post('/api/admin/navs', payload);
      closeModal();
      const newModel = payload.model === '__new__';
      toast(id ? '已更新' : (newModel ? '已创建：导航栏目 + 内容模型，可在左侧「内容」里管理内容' : '已创建'));
      state.needsTypes = true;   // 让侧边栏刷新出新入口
      state.contentTypes = null; // 内容模型清单变了，下次重新拉
      state.categories = null;   // 可能顺带建了栏目，缓存要失效
      state.tplFiles = null;
      await renderView();
      // 新建内容模型后直接跳到它的内容列表，少点一次
      if (newModel && saved && saved.linked && saved.linked.model) {
        location.hash = '#/content/' + encodeURIComponent(saved.linked.model);
      }
    } catch (err) {
      toast(err.message, 'err');
      btn.disabled = false;
      btn.textContent = '保存';
    }
  }

  async function moveNav(id, dir) {
    const cur = (state.navs || []).find((n) => n.id === id);
    if (!cur) return;
    const group = (state.navs || []).filter((n) => (n.parent || '') === (cur.parent || '')).sort((a, b) => a.order - b.order);
    const idx = group.findIndex((n) => n.id === id);
    const target = group[idx + dir];
    if (!target) return;
    try {
      await api.put('/api/admin/navs/' + encodeURIComponent(cur.id), Object.assign({}, cur, { order: target.order }));
      await api.put('/api/admin/navs/' + encodeURIComponent(target.id), Object.assign({}, target, { order: cur.order }));
      await viewNavs($('#view'));
    } catch (err) {
      toast(err.message, 'err');
    }
  }

  async function toggleNav(id) {
    const nav = (state.navs || []).find((n) => n.id === id);
    if (!nav) return;
    try {
      await api.put('/api/admin/navs/' + encodeURIComponent(id), Object.assign({}, nav, { visible: !nav.visible }));
      toast(nav.visible ? '已隐藏，前台不再显示' : '已启用，前台可见');
      await viewNavs($('#view'));
    } catch (err) {
      toast(err.message, 'err');
    }
  }

  /* ------------------------------ 模板与标签 ------------------------------ */
  // 自定义标签呈现方式（与后端 CUSTOM_TAG_TYPES 对齐）
  const CUSTOM_TAG_TYPE_LABEL = { text: '文本', image: '图片', rich: '富文本', link: '链接', number: '数字' };
  const CUSTOM_TAG_TYPE_ORDER = ['text', 'image', 'rich', 'link', 'number'];

  function customTagPreview(c) {
    if (!c) return '';
    if (c.type === 'image') return c.value ? '图片：' + c.value : '（未设置）';
    if (c.type === 'link') return c.value ? '链接 → ' + c.value : '（未设置）';
    return c.value || '（未设置）';
  }

  async function saveCustomTags(list) {
    const res = await api.put('/api/admin/custom-tags', { list });
    return res.list || [];
  }

  function openCustomTagEditor(tag) {
    const isNew = !tag;
    const t = tag || { key: '', label: '', type: 'text', value: '' };
    const typeOptions = CUSTOM_TAG_TYPE_ORDER.map((k) =>
      '<option value="' + k + '"' + (t.type === k ? ' selected' : '') + '>' + CUSTOM_TAG_TYPE_LABEL[k] + '</option>'
    ).join('');
    openModal({
      title: isNew ? '新建自定义标签' : '编辑自定义标签',
      body:
        '<form class="form-stack" data-ctag-form novalidate>' +
          '<div class="field"><label>标签名（英文，前台照抄）<span class="req">*</span></label>' +
            '<input class="input" name="ctagKey" value="' + esc(t.key) + '" placeholder="例如 hotline / qrcode / partner" maxlength="40" ' + (isNew ? '' : 'readonly') + '>' +
            '<div class="hint">只能小写字母开头，可含字母、数字、下划线。前台写 <code>&#123;wzcms:' + (t.key || '标签名') + '&#125;</code>。</div></div>' +
          '<div class="field"><label>名称（备注，可不填）</label>' +
            '<input class="input" name="ctagLabel" value="' + esc(t.label) + '" placeholder="例如：客服热线" maxlength="40"></div>' +
          '<div class="field"><label>呈现方式</label>' +
            '<select class="input" name="ctagType" data-ctag-type>' + typeOptions + '</select>' +
            '<div class="hint" data-ctag-type-hint></div></div>' +
          '<div class="field"><label>内容</label>' +
            '<textarea class="textarea" name="ctagValue" rows="4" data-ctag-value>' + esc(t.value) + '</textarea>' +
            '<div class="hint" data-ctag-value-hint></div></div>' +
        '</form>',
      footer: '<div class="right"><button class="btn btn--ghost" type="button" data-close>取消</button>' +
        '<button class="btn" type="button" data-act="save-ctag">保存</button></div>'
    });

    // 根据类型动态更新提示
    const typeSel = activeModal.querySelector('select[name="ctagType"]');
    const valueBox = activeModal.querySelector('textarea[name="ctagValue"]');
    const typeHint = activeModal.querySelector('[data-ctag-type-hint]');
    const valueHint = activeModal.querySelector('[data-ctag-value-hint]');
    const typeHints = {
      text: '纯文字，前台按原样显示，适合电话、口号、服务时间等。',
      image: '填图片地址（/uploads/… 或 https://…），前台显示成一张图。',
      rich: '支持加粗、换行、链接等简单排版（p/strong/a/ul 等），前台渲染成富文本。',
      link: '填网址，前台显示成一个可点击的文字链接。',
      number: '纯数字，前台按原样显示，适合展示数量、年份等。'
    };
    const valueHints = {
      text: '例如：400-888-0000',
      image: '例如：/uploads/2026/12/xxx.png',
      rich: '例如：&lt;strong&gt;十年专注&lt;/strong&gt;&lt;br&gt;值得信赖',
      link: '例如：https://github.com/xxx/wzcms',
      number: '例如：2026'
    };
    function refreshHints() {
      const ty = typeSel.value;
      typeHint.textContent = typeHints[ty] || '';
      valueHint.textContent = valueHints[ty] || '';
    }
    typeSel.addEventListener('change', refreshHints);
    refreshHints();
  }

  async function saveCustomTagFromEditor() {
    const form = activeModal && activeModal.querySelector('[data-ctag-form]');
    if (!form) return;
    const key = String(form.querySelector('[name="ctagKey"]').value || '').trim();
    const label = String(form.querySelector('[name="ctagLabel"]').value || '').trim();
    const type = form.querySelector('[name="ctagType"]').value;
    const value = String(form.querySelector('[name="ctagValue"]').value || '').trim();
    if (!/^[a-z][a-z0-9_]{0,39}$/.test(key)) {
      toast('标签名只能小写字母开头，可含字母、数字、下划线', 'err');
      return;
    }
    // 取当前列表，替换或新增
    let list = [];
    try { list = (await api.get('/api/admin/custom-tags')).list || []; } catch (err) { list = []; }
    const idx = list.findIndex((c) => c.key === key);
    const item = { key, label: label || key, type, value };
    if (idx >= 0) list[idx] = item;
    else list.push(item);
    try {
      await saveCustomTags(list);
      toast('自定义标签已保存');
      closeModal();
      await viewTemplates($('#view'));
    } catch (err) { toast(err.message, 'err'); }
  }


  async function viewTemplates(view) {
    const t = await api.get('/api/admin/templates');
    let ct = { list: [] };
    try { ct = await api.get('/api/admin/custom-tags'); } catch (err) { ct = { list: [] }; }
    const packs = (t.list || []).map((p) =>
      '<tr>' +
        '<td><b>' + esc(p.name) + '</b>' + (p.current ? ' <span class="badge ok">使用中</span>' : '') + '</td>' +
        '<td class="cell-muted">' + p.pages + ' 个模板文件</td>' +
        '<td class="cell-muted">' + esc(p.updatedAt) + '</td>' +
        '<td class="right">' +
          (p.current
            ? '<button class="btn btn--ghost btn--sm" data-act="switch-tpl" data-name="">停用（回到根目录页面）</button>'
            : '<button class="btn btn--sm" data-act="switch-tpl" data-name="' + esc(p.name) + '">启用此模板</button>') +
        '</td></tr>'
    ).join('');

    const customRows = (ct.list || []).map((c) =>
      '<tr>' +
        '<td><code>&#123;wzcms:' + esc(c.key) + '&#125;</code></td>' +
        '<td>' + esc(c.label) + '</td>' +
        '<td><span class="badge">' + esc(CUSTOM_TAG_TYPE_LABEL[c.type] || '文本') + '</span></td>' +
        '<td class="cell-muted">' + esc(customTagPreview(c)) + '</td>' +
        '<td class="right">' +
          '<button class="icon-btn" data-act="edit-ctag" data-key="' + esc(c.key) + '" title="编辑">' + ICON.edit + '</button>' +
          '<button class="icon-btn danger" data-act="del-ctag" data-key="' + esc(c.key) + '" title="删除">' + ICON.trash + '</button>' +
        '</td></tr>'
    ).join('');

    view.innerHTML =
      '<div class="page-head"><div><h2>模板与标签</h2>' +
        '<p>模板包放在 <code>/templates/</code> 下，里面是纯 HTML + 标签，页面版块直接写在模板文件里。' +
        '启用后前台由模板包渲染，改文案改样式都在模板文件里改，改完刷新生效。</p></div></div>' +
      '<div class="card"><div class="card-head"><h2>模板包</h2><span class="sub">当前：' + (t.current ? esc(t.current) : '未启用（使用根目录页面）') + '</span></div>' +
        '<div class="table-wrap"><table><thead><tr><th>模板包</th><th>文件数</th><th>更新时间</th><th></th></tr></thead>' +
        '<tbody>' + (packs || '<tr><td colspan="4"><div class="empty">/templates 下还没有模板包</div></td></tr>') + '</tbody></table></div>' +
        '<div class="card-body" style="border-top:1px solid var(--line);display:flex;gap:10px;flex-wrap:wrap;align-items:center">' +
          '<button class="btn btn--ghost btn--sm" data-act="clear-tpl-cache">清空模板编译缓存</button>' +
          '<a class="btn btn--ghost btn--sm" href="/manual.html" target="_blank" rel="noopener">标签说明</a>' +
          '<span class="cell-muted">修改模板文件会自动失效缓存，只有在排查问题时才需要手动清。</span>' +
        '</div>' +
      '</div>' +
      '<div class="card"><div class="card-head"><h2>自定义标签</h2><span class="sub">自己定义新标签，前台用 &#123;wzcms:标签名&#125; 直接输出</span></div>' +
        '<div class="card-body">' +
          '<p class="cell-muted" style="margin:0 0 12px">给网站加一个「自定义字段」：起个英文名（标签名）、选个呈现方式（文本/图片/富文本/链接/数字），填上内容。保存后在前台任意位置写 <code>&#123;wzcms:标签名&#125;</code> 就能显示。</p>' +
          '<div class="table-wrap"><table><thead><tr><th style="width:26%">标签（前台照抄）</th><th style="width:20%">名称</th><th style="width:12%">呈现方式</th><th>内容预览</th><th style="width:96px"></th></tr></thead>' +
          '<tbody>' + (customRows || '<tr><td colspan="5"><div class="empty">还没有自定义标签，点右上角「新建自定义标签」开始</div></td></tr>') + '</tbody></table></div>' +
          '<div style="display:flex;justify-content:flex-end;margin-top:12px"><button class="btn" data-act="new-ctag">' + ICON.plus + ' 新建自定义标签</button></div>' +
        '</div>' +
      '</div>';
  }

  /* ------------------------------ 图片字段事件 ------------------------------ */
  let uploadBusy = false;

  document.addEventListener('change', async (e) => {
    const input = e.target.closest('input[data-act="pick-image"]');
    if (!input || !input.files || !input.files[0] || uploadBusy) return;

    const field = input.closest('.image-field');
    if (!field) return;

    const label = input.closest('label');
    const original = label ? label.innerHTML : '';
    uploadBusy = true;
    if (label) {
      label.textContent = '上传中…';
      label.style.pointerEvents = 'none';
    }

    try {
      const dataUrl = await resizeImage(input.files[0]);
      const res = await api.post('/api/admin/uploads', { data: dataUrl });
      const urlInput = field.querySelector('[name="image"], [name="logo"]');
      if (urlInput) urlInput.value = res.url;
      updateImagePreview(field, res.url);
      toast('图片已上传（' + Math.round(res.size / 1024) + 'KB）');
    } catch (err) {
      toast(err.message, 'err');
    } finally {
      uploadBusy = false;
      if (label) {
        label.innerHTML = original;
        label.style.pointerEvents = '';
      }
      input.value = '';
    }
  });

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-act="clear-image"]');
    if (!btn) return;
    const field = btn.closest('.image-field');
    if (!field) return;
    const urlInput = field.querySelector('[name="image"], [name="logo"]');
    if (urlInput) urlInput.value = '';
    updateImagePreview(field, '');
  });

  document.addEventListener('input', (e) => {
    const input = e.target.closest('.image-field input[name="image"], .image-field input[name="logo"]');
    if (!input) return;
    updateImagePreview(input.closest('.image-field'), input.value.trim());
  });

  /* ------------------------------ 富文本编辑器事件 ------------------------------ */
  // 记录焦点所在的可编辑区
  document.addEventListener('focusin', (e) => {
    const body = e.target.closest('[data-rich-body]');
    if (body) activeRichBody = body;
  });

  // 工具栏按钮
  document.addEventListener('mousedown', (e) => {
    const btn = e.target.closest('[data-rich-cmd]');
    if (!btn) return;
    e.preventDefault(); // 防止可编辑区失焦
    const cmd = btn.getAttribute('data-rich-cmd');
    const value = btn.getAttribute('data-value');
    execRich(cmd, value || null);
  });

  // 正文插图按钮：弹文件选择
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-rich-img]');
    if (!btn) return;
    const editor = btn.closest('.rich-editor');
    if (!editor) return;
    const body = $('[data-rich-body]', editor);
    if (body) { activeRichBody = body; body.focus(); }
    // 动态创建 file input 触发选择
    const fileInput = document.createElement('input');
    fileInput.type = 'file';
    fileInput.accept = 'image/*';
    fileInput.style.display = 'none';
    document.body.appendChild(fileInput);
    fileInput.addEventListener('change', async () => {
      const file = fileInput.files && fileInput.files[0];
      fileInput.remove();
      if (!file) return;
      const editorAtUpload = currentRichEditor();
      if (!editorAtUpload) return toast('请先点击正文区域再插图', 'err');
      try {
        const url = await uploadRichImage(file);
        insertImageIntoRich(url);
        toast('图片已插入正文');
      } catch (err) {
        toast(err.message, 'err');
      }
    });
    fileInput.click();
  });

  // 点击可编辑区图片时选中（绑定已通过 bindRichImageEvents 在渲染时处理）
  // 这里处理删除图片的弹层逻辑（由 showRichImagePopup 内部完成）

  /* ------------------------------ 全局事件 ------------------------------ */
  let searchTimer = null;

  document.addEventListener('submit', (e) => {
    const form = e.target.closest('form[data-form]');
    if (!form) return;
    e.preventDefault();
    const kind = form.getAttribute('data-form');
    if (kind === 'case') saveCase(form);
    else if (kind === 'news') saveNews(form);
    else if (kind === 'product') saveProduct(form);
    else if (kind === 'content') saveContent(form);
    else if (kind === 'form') saveCustomForm(form);
    else if (kind === 'category') saveCategory(form);
    else if (kind === 'page') savePage(form);
    else if (kind === 'link') saveLink(form);
    else if (kind === 'nav') saveNav(form);
    else if (kind === 'settings' || kind === 'mail') saveSettings(form);
    else if (kind === 'password') changePassword(form);
  });

  document.addEventListener('input', (e) => {
    const input = e.target.closest('[data-act="search"]');
    if (!input) return;
    clearTimeout(searchTimer);
    const value = input.value;
    searchTimer = setTimeout(async () => {
      state.search = value;
      if (state.route === 'cases') state.casePage = 1;
      if (state.route === 'news') state.newsPage = 1;
      if (state.route === 'products') state.productPage = 1;
      if (state.route.indexOf('content:') === 0) state.contentPage = 1;
      const view = $('#view');
      if (state.route === 'cases') await viewCases(view);
      else if (state.route === 'news') await viewNews(view);
      else if (state.route === 'products') await viewProducts(view);
      else if (state.route === 'pages') { state.route = 'navs'; await viewNavs(view); }
      else if (state.route.indexOf('content:') === 0) await viewContents(view, state.route.slice(8));
      else if (state.route === 'links') await viewLinks(view);
      else if (state.route === 'inquiries') await viewInquiries(view);
      else if (state.route === 'forms') await viewCustomForms(view);
      const next = $('[data-act="search"]');
      if (next) {
        next.focus();
        next.setSelectionRange(next.value.length, next.value.length);
      }
    }, 280);
  });

  document.addEventListener('change', async (e) => {
    const catSel = e.target.closest('[data-act="filter-cat-type"]');
    if (catSel) {
      state.catFilter = catSel.value;
      await viewNavs($('#view'));
      return;
    }
    const sel = e.target.closest('[data-act="filter-news-cat"]');
    if (sel) {
      state.newsCat = sel.value;
      state.newsPage = 1;
      resetSelection('news');
      await viewNews($('#view'));
      return;
    }
    const psel = e.target.closest('[data-act="filter-product-cat"]');
    if (psel) {
      state.productCat = psel.value;
      state.productPage = 1;
      resetSelection('products');
      await viewProducts($('#view'));
      return;
    }
    const csel = e.target.closest('[data-act="filter-content-cat"]');
    if (csel) {
      state.contentCat = csel.value;
      state.contentPage = 1;
      resetSelection('contents');
      await viewContents($('#view'), csel.getAttribute('data-type'));
      return;
    }
    const fsel = e.target.closest('[data-act="filter-inquiry-form"]');
    if (fsel) {
      state.inquiryFormFilter = fsel.value;
      await viewInquiries($('#view'));
      return;
    }
    // 新建栏目时勾选「同时创建内容管理入口」→ 展开入口设置
    const mod = e.target.closest('[name="createModule"]');
    if (mod) {
      const box = mod.closest('.module-box');
      const sub = box ? box.querySelector('[data-module-fields]') : null;
      if (sub) sub.hidden = !mod.checked;
      return;
    }
    // 导航栏目弹窗：切换内容模型 → 展开/收起栏目字段与模板选择，可顺手新建内容模型
    const modelSel = e.target.closest('[name="model"]');
    if (modelSel) {
      const form = modelSel.closest('form');
      if (!form || form.getAttribute('data-form') !== 'nav') return;
      const v = modelSel.value;
      const isNewModel = v === '__new__';
      const isLink = v === 'link';
      const isPage = v === 'page';
      const setHidden = (sel, hidden) => {
        const el = form.querySelector(sel);
        if (el) el.hidden = hidden;
      };
      setHidden('[data-nav-newmodel]', !isNewModel);
      setHidden('[data-nav-url]', !isLink);        // 只有「仅链接」才要填地址
      setHidden('[data-nav-cat-fields]', isLink);
      setHidden('[data-nav-tpl]', !isPage);
      setHidden('[data-nav-listtpl]', isLink || isPage);
      setHidden('[data-nav-detailtpl]', isLink || isPage);
      // 新建模型时默认用栏目名当模型名，省一次输入
      if (isNewModel) {
        const nm = form.querySelector('[name="newModelName"]');
        const nameEl = form.querySelector('[name="name"]');
        if (nm && !nm.value.trim() && nameEl) nm.value = nameEl.value.trim();
      }
      return;
    }
  });

  document.addEventListener('click', async (e) => {
    const trigger = e.target.closest('[data-act]');
    if (!trigger) return;
    const act = trigger.getAttribute('data-act');

    // 登录页验证码刷新
    if (act === 'refresh-captcha') {
      await refreshCaptcha();
      return;
    }

    /* 列表多选与分页 */
    if (act === 'check-all') {
      const kind = trigger.getAttribute('data-scope');
      const rows = document.querySelectorAll('tr[data-row="' + kind + '"]');
      state.selected[kind] = trigger.checked
        ? Array.prototype.map.call(rows, (tr) => tr.getAttribute('data-id'))
        : [];
      syncBatchUI(kind);
      return;
    }
    if (act === 'check-row') {
      const kind = trigger.getAttribute('data-scope');
      const id = trigger.getAttribute('data-id');
      const arr = state.selected[kind] || (state.selected[kind] = []);
      const i = arr.indexOf(id);
      if (trigger.checked && i < 0) arr.push(id);
      if (!trigger.checked && i >= 0) arr.splice(i, 1);
      syncBatchUI(kind);
      return;
    }
    if (act === 'go-page') {
      const kind = trigger.getAttribute('data-scope');
      const target = Number(trigger.getAttribute('data-page'));
      const pages = kind === 'news' ? state.newsPages
        : (kind === 'products' ? state.productPages
        : (kind === 'contents' ? state.contentPages : state.casePages));
      if (!target || target < 1 || target > pages) return;
      if (kind === 'news') state.newsPage = target;
      else if (kind === 'products') state.productPage = target;
      else if (kind === 'contents') state.contentPage = target;
      else state.casePage = target;
      resetSelection(kind); // 翻页后只操作当前页，避免误删上一页选中项
      await renderView();
      return;
    }
    if (act === 'batch-clear') {
      resetSelection(trigger.closest('[data-batch]').getAttribute('data-batch'));
      await renderView();
      return;
    }
    if (act.indexOf('batch-') === 0) {
      const kind = trigger.closest('[data-batch]').getAttribute('data-batch');
      const op = act.slice(6);
      if (op === 'delete') { await batchDelete(kind); return; }
      if (op === 'move') { batchMove(); return; }
      if (op === 'publish' || op === 'unpublish' || op === 'feature' || op === 'unfeature') {
        await runBatch(kind, op);
        return;
      }
    }

    if (act === 'test-mail') { sendTestMail(); return; }
    if (act === 'open-nav') { document.body.classList.add('nav-open'); return; }
    if (act === 'close-nav') { document.body.classList.remove('nav-open'); return; }

    if (act === 'logout') {
      e.preventDefault();
      const sure = await confirmDialog({ title: '退出登录', message: '确定要退出当前账号吗？', okText: '退出' });
      if (!sure) return;
      try { await api.post('/api/admin/logout'); } catch (err) { /* ignore */ }
      state.user = null;
      location.hash = '';
      renderLogin();
      return;
    }

    if (act === 'new-case') { openCaseEditor(null); return; }
    if (act === 'new-news') { openNewsEditor(null); return; }
    if (act === 'new-product') { openProductEditor(null); return; }
    if (act === 'new-cat') { openCategoryEditor(null); return; }
    if (act === 'new-link') { openLinkEditor(null); return; }

    // 导航与栏目：前台导航 / 内容栏目 两个页签
    if (act === 'menu-tab') {
      state.menuTab = trigger.getAttribute('data-tab');
      await viewNavs($('#view'));
      return;
    }

    // 编辑页页签：基本内容 / 高级管理（SEO）
    if (act === 'form-tab') {
      const form = trigger.closest('form[data-form]');
      const tab = trigger.getAttribute('data-tab') === 'seo' ? 'seo' : 'basic';
      if (form) {
        $$('[data-form-tabs] .ftab', form).forEach((b) => {
          b.classList.toggle('active', b.getAttribute('data-tab') === tab);
        });
        $$('[data-form-panel]', form).forEach((p) => {
          p.hidden = p.getAttribute('data-form-panel') !== tab;
        });
      }
      // 记住页签：刷新或收藏后仍停在同一个页签
      const base = (location.hash || '').replace(/^#\/?/, '').split('?')[0];
      const next = '#/' + base + (tab === 'seo' ? '?tab=seo' : '');
      if (location.hash !== next) history.replaceState(null, '', next);
      return;
    }

    /* 自定义表单：新建 / 编辑 / 删除 / 字段增删 */
    if (act === 'new-form') { openFormEditor(null); return; }
    if (act === 'edit-form') {
      const f = (state.customForms || []).find((x) => x.id === trigger.getAttribute('data-id'));
      if (f) openFormEditor(f);
      return;
    }
    if (act === 'del-form') {
      const id = trigger.getAttribute('data-id');
      const f = (state.customForms || []).find((x) => x.id === id);
      const sure = await confirmDialog({
        title: '删除表单',
        danger: true,
        okText: '删除',
        message: '确定要删除表单「' + ((f && f.name) || id) + '」吗？删除后前台调用该表单的位置将不再显示内容。'
      });
      if (!sure) return;
      try {
        await api.del('/api/admin/custom-forms/' + encodeURIComponent(id));
        toast('表单已删除');
        await renderView();
      } catch (err) { toast(err.message, 'err'); }
      return;
    }
    if (act === 'add-form-field') {
      const list = trigger.closest('.form-stack').querySelector('[data-field-list]');
      if (!list) return;
      const row = document.createElement('div');
      row.className = 'form-field-row';
      row.setAttribute('data-field-row', 'new');
      row.innerHTML =
        '<input class="input" data-fld="label" placeholder="字段名称，如「您的称呼」">' +
        '<select class="select" data-fld="type">' +
          Object.keys(FORM_TYPE_LABEL).map((t) => '<option value="' + t + '">' + FORM_TYPE_LABEL[t] + '</option>').join('') +
        '</select>' +
        '<input class="input" data-fld="key" placeholder="标识（英文）" maxlength="30">' +
        '<input class="input" data-fld="placeholder" placeholder="提示文字" maxlength="60">' +
        '<input class="input" data-fld="options" placeholder="选项（顿号分隔）">' +
        '<label class="chk"><input type="checkbox" data-fld="required"><span>必填</span></label>' +
        '<button type="button" class="icon-btn danger" data-act="rm-form-field" title="删除">' + ICON.trash + '</button>';
      list.appendChild(row);
      const first = row.querySelector('[data-fld="label"]');
      if (first) first.focus();
      return;
    }
    if (act === 'rm-form-field') {
      const row = trigger.closest('[data-field-row]');
      if (row) row.remove();
      return;
    }

    if (act === 'new-content') {
      openContentEditor(trigger.getAttribute('data-type'), null);
      return;
    }    if (act === 'edit-content') {
      const item = (state.contents || []).find((c) => c.id === trigger.getAttribute('data-id'));
      if (item) openContentEditor(item.type, item);
      return;
    }
    if (act === 'del-content') {
      const id = trigger.getAttribute('data-id');
      const item = (state.contents || []).find((c) => c.id === id);
      const sure = await confirmDialog({
        title: '删除内容',
        danger: true,
        okText: '删除',
        message: '确定要删除「' + ((item && item.title) || id) + '」吗？删除后前台立即消失且无法恢复。'
      });
      if (!sure) return;
      try {
        await api.del('/api/admin/contents/' + encodeURIComponent(id));
        toast('已删除');
        await renderView();
      } catch (err) { toast(err.message, 'err'); }
      return;
    }

    if (act === 'edit-product') {
      const item = (state.products || []).find((p) => p.id === trigger.getAttribute('data-id'));
      if (item) openProductEditor(item);
      return;
    }

    if (act === 'del-product') {
      const id = trigger.getAttribute('data-id');
      const item = (state.products || []).find((p) => p.id === id);
      const sure = await confirmDialog({
        title: '删除产品', danger: true, okText: '删除',
        message: '确定删除「' + (item ? item.title : '该产品') + '」吗？删除后无法恢复。'
      });
      if (!sure) return;
      try {
        await api.del('/api/admin/products/' + encodeURIComponent(id));
        toast('产品已删除');
        await viewProducts($('#view'));
      } catch (err) {
        toast(err.message, 'err');
      }
      return;
    }

    if (act === 'edit-link') {
      const item = (state.links || []).find((l) => l.id === trigger.getAttribute('data-id'));
      if (item) openLinkEditor(item);
      return;
    }

    if (act === 'toggle-link') { toggleLink(trigger.getAttribute('data-id')); return; }

    if (act === 'move-link') {
      await moveLink(trigger.getAttribute('data-id'), Number(trigger.getAttribute('data-dir')));
      return;
    }

    if (act === 'del-link') {
      const id = trigger.getAttribute('data-id');
      const item = (state.links || []).find((l) => l.id === id);
      const sure = await confirmDialog({
        title: '删除友情链接', danger: true, okText: '删除',
        message: '确定删除「' + (item ? item.name : '该链接') + '」吗？删除后首页不再展示，且无法恢复。'
      });
      if (!sure) return;
      try {
        await api.del('/api/admin/links/' + encodeURIComponent(id));
        toast('友情链接已删除');
        await viewLinks($('#view'));
      } catch (err) {
        toast(err.message, 'err');
      }
      return;
    }

    if (act === 'new-nav') { openNavEditor(null); return; }

    if (act === 'edit-nav') {
      const item = (state.navs || []).find((n) => n.id === trigger.getAttribute('data-id'));
      if (item) openNavEditor(item);
      return;
    }
    if (act === 'toggle-nav') { toggleNav(trigger.getAttribute('data-id')); return; }
    if (act === 'move-nav') {
      await moveNav(trigger.getAttribute('data-id'), Number(trigger.getAttribute('data-dir')));
      return;
    }
    if (act === 'del-nav') {
      const id = trigger.getAttribute('data-id');
      const item = (state.navs || []).find((n) => n.id === id);
      const kids = (state.navs || []).filter((n) => n.parent === id).length;
      const name = item ? item.name : '该导航';
      // 栏目下还有内容：直接拦住，不弹「确定删除」（专题模型除外，它就一篇专题）
      if (item && item.model !== 'page' && Number(item.count || 0) > 0) {
        await alertDialog({
          title: '不能删除「' + name + '」',
          message: '这个栏目下还有 ' + item.count + ' 条内容。',
          hint: '内容不会随着栏目一起被删。请先到左侧「内容」里把这几条内容删掉，或者在编辑内容时把它们改到别的栏目，然后再来删栏目。',
          okText: '知道了'
        });
        return;
      }
      const isPage = item && item.model === 'page' && item.pageId;
      const hasCat = item && item.catId;
      const sure = await confirmDialog({
        title: '删除导航栏目', danger: true, okText: '删除',
        message: '确定删除「' + name + '」吗？' + (kids ? '它下面的 ' + kids + ' 个子菜单也会一起删除。' : '') +
          (isPage ? '这篇专题内容会一起删除。' : '') +
          (hasCat ? '该栏目会从导航和栏目列表里一并移除，左侧「内容」里对应的入口也会清掉。' : '')
      });
      if (!sure) return;
      try {
        const cleaned = await api.del('/api/admin/navs/' + encodeURIComponent(id));
        const extra = (cleaned || []).filter((c) => c && c.action === 'deleted').map((c) => c.catName);
        toast(extra.length ? '已删除，同时清理栏目「' + extra.join('」「') + '」' : '导航已删除');
        // 左侧「内容」里可能少了一项，强制重载类型清单再整体重绘
        await loadContentTypes(true);
        await renderView();
      } catch (err) {
        if (err.status === 409) {
          await alertDialog({ title: '不能删除', message: err.message });
          await viewNavs($('#view'));
        } else {
          toast(err.message, 'err');
        }
      }
      return;
    }

    if (act === 'switch-tpl') {
      const name = trigger.getAttribute('data-name') || '';
      const sure = await confirmDialog({
        title: name ? '启用模板包' : '停用模板包',
        okText: name ? '启用' : '停用',
        message: name
          ? '启用「' + name + '」后，前台所有页面都会改用该模板包渲染，请确认模板里的标签与当前数据字段匹配。'
          : '停用后前台回到根目录的 .html 页面（老站点）。'
      });
      if (!sure) return;
      try {
        await api.post('/api/admin/templates/switch', { name });
        toast(name ? '已启用模板包 ' + name : '已停用模板包');
        await viewTemplates($('#view'));
      } catch (err) { toast(err.message, 'err'); }
      return;
    }
    if (act === 'clear-tpl-cache') {
      try {
        const r = await api.post('/api/admin/cache/clear');
        toast('已清空 ' + (r.removed || 0) + ' 个编译缓存文件');
      } catch (err) { toast(err.message, 'err'); }
      return;
    }

    if (act === 'new-ctag') {
      openCustomTagEditor(null);
      return;
    }
    if (act === 'edit-ctag') {
      const key = trigger.getAttribute('data-key');
      let list = [];
      try { list = (await api.get('/api/admin/custom-tags')).list || []; } catch (err) { list = []; }
      const item = list.find((c) => c.key === key);
      if (item) openCustomTagEditor(item);
      return;
    }
    if (act === 'del-ctag') {
      const key = trigger.getAttribute('data-key');
      const sure = await confirmDialog({
        title: '删除自定义标签', danger: true, okText: '删除',
        message: '确定删除标签 {wzcms:' + key + '} 吗？删除后前台引用它的地方会显示为空。'
      });
      if (!sure) return;
      try {
        let list = (await api.get('/api/admin/custom-tags')).list || [];
        list = list.filter((c) => c.key !== key);
        await saveCustomTags(list);
        toast('自定义标签已删除');
        await viewTemplates($('#view'));
      } catch (err) { toast(err.message, 'err'); }
      return;
    }
    if (act === 'save-ctag') {
      await saveCustomTagFromEditor();
      return;
    }

    if (act === 'edit-page') {
      const pid = trigger.getAttribute('data-id');
      let item = (state.pages || []).find((x) => x.id === pid);
      if (!item && pid) {
        try {
          state.pages = await api.get('/api/admin/pages');
          item = state.pages.find((x) => x.id === pid);
        } catch (err) { /* 忽略，走下面的提示 */ }
      }
      if (item) openPageEditor(item);
      else toast('专题内容未找到，请重新保存该导航栏目以生成专题', 'err');
      return;
    }

    if (act === 'edit-cat') {
      const item = (state.categories || []).find((c) => c.id === trigger.getAttribute('data-id'));
      if (item) openCategoryEditor(item);
      return;
    }

    if (act === 'move-cat') {
      await moveCategory(trigger.getAttribute('data-id'), Number(trigger.getAttribute('data-dir')));
      return;
    }

    if (act === 'del-cat') {
      const id = trigger.getAttribute('data-id');
      const item = (state.categories || []).find((c) => c.id === id);
      // 专属内容管理入口：该栏目由「同时创建内容入口」生成，删除时连带移除入口及其中内容
      const linkedCt = (state.contentTypes || []).find((t) => t.catId === id);
      const extra = linkedCt
        ? '该栏目的专属内容管理入口「' + linkedCt.name + '」及其中内容会一并删除。'
        : '栏目下还有内容时无法删除。';
      const sure = await confirmDialog({
        title: '删除栏目', danger: true, okText: '删除',
        message: '确定删除「' + (item ? item.name : '该栏目') + '」吗？' + extra
      });
      if (!sure) return;
      try {
        await api.del('/api/admin/categories/' + encodeURIComponent(id));
        toast(linkedCt ? '栏目及其内容管理入口已删除' : '栏目已删除');
        // 内容类型清单变了，强制刷新侧边栏再重绘当前视图
        await loadContentTypes(true);
        renderShell();
        await viewNavs($('#view'));
      } catch (err) {
        toast(err.message, 'err');
      }
      return;
    }

    if (act === 'edit-case') {
      const item = state.cases.find((c) => c.id === trigger.getAttribute('data-id'));
      if (item) openCaseEditor(item);
      return;
    }
    if (act === 'edit-news') {
      const nid = trigger.getAttribute('data-id');
      if (nid) location.hash = '#/news/edit/' + encodeURIComponent(nid);
      return;
    }

    if (act === 'del-case') {
      const id = trigger.getAttribute('data-id');
      const item = state.cases.find((c) => c.id === id);
      const sure = await confirmDialog({
        title: '删除案例', danger: true, okText: '删除',
        message: '确定删除「' + (item ? item.title : '该案例') + '」吗？删除后前台将不再展示，且无法恢复。'
      });
      if (!sure) return;
      try {
        await api.del('/api/admin/cases/' + encodeURIComponent(id));
        toast('案例已删除');
        await renderView();
      } catch (err) { toast(err.message, 'err'); }
      return;
    }

    if (act === 'del-news') {
      const id = trigger.getAttribute('data-id');
      const item = state.news.find((n) => n.id === id);
      const sure = await confirmDialog({
        title: '删除文章', danger: true, okText: '删除',
        message: '确定删除「' + (item ? item.title : '该文章') + '」吗？删除后不可恢复。'
      });
      if (!sure) return;
      try {
        await api.del('/api/admin/news/' + encodeURIComponent(id));
        toast('文章已删除');
        await renderView();
      } catch (err) { toast(err.message, 'err'); }
      return;
    }

    if (act === 'filter-inquiry') {
      state.inquiryFilter = trigger.getAttribute('data-filter');
      await viewInquiries($('#view'));
      return;
    }

    if (act === 'open-inquiry') {
      openInquiry(trigger.getAttribute('data-id'));
      return;
    }

    if (act === 'set-status') {
      const id = trigger.getAttribute('data-id');
      const status = trigger.getAttribute('data-status');
      try {
        await api.patch('/api/admin/inquiries/' + encodeURIComponent(id), { status });
        toast('状态已更新为「' + STATUS_MAP[status] + '」');
        closeModal();
        await renderView();
      } catch (err) { toast(err.message, 'err'); }
      return;
    }

    if (act === 'del-inquiry') {
      const id = trigger.getAttribute('data-id');
      const sure = await confirmDialog({
        title: '删除询盘', danger: true, okText: '删除',
        message: '确定删除这条询盘吗？删除后不可恢复。'
      });
      if (!sure) return;
      try {
        await api.del('/api/admin/inquiries/' + encodeURIComponent(id));
        toast('询盘已删除');
        closeModal();
        await renderView();
      } catch (err) { toast(err.message, 'err'); }
      return;
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && activeModal) closeModal();
  });

  window.addEventListener('hashchange', () => {
    if (!state.user) return;
    document.body.classList.remove('nav-open');
    renderView();
  });

  /* ------------------------------ 启动 ------------------------------ */
  (async function boot() {
    try {
      state.user = await api.get('/api/admin/me');
    } catch (err) {
      if (err.status === 401) return renderLogin();
      if (err.status === 0) {
        return renderLogin('无法连接后端服务，请先执行 node server/server.js');
      }
      return renderLogin(err.message);
    }
    if (!location.hash) location.hash = '#/dashboard';
    await renderView();
  })();
})();
