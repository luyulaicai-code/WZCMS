/* ==========================================================
   WZCMS Demo · 模板包脚本
   只保留演示需要的交互：移动端菜单、进场动画、询盘表单、提示条。
   ========================================================== */
(function () {
  'use strict';

  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ---------- 移动端菜单 ---------- */
  var toggle = $('.menu-toggle');
  var menu = $('.nav-menu');
  if (toggle && menu) {
    toggle.addEventListener('click', function () {
      menu.classList.toggle('is-open');
    });
  }

  /* ---------- 进场动画 ---------- */
  var reveals = $$('[data-reveal]');
  if (reveals.length) {
    if (!('IntersectionObserver' in window)) {
      reveals.forEach(function (el) { el.classList.add('is-in'); });
    } else {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-in');
            io.unobserve(entry.target);
          }
        });
      }, { threshold: 0.08 });
      reveals.forEach(function (el) { io.observe(el); });
    }
  }

  /* ---------- 提示条 ---------- */
  var toast = $('#toast');
  function showToast(text) {
    if (!toast) return;
    toast.textContent = text;
    toast.classList.add('is-on');
    setTimeout(function () { toast.classList.remove('is-on'); }, 2600);
  }

  /* ---------- 询盘表单 ---------- */
  $$('form[data-validate]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();

      var ok = true;
      var firstBad = null;
      $$('[data-required]', form).forEach(function (input) {
        var field = input.closest('.field');
        var val = (input.value || '').trim();
        var bad = !val;
        if (!bad && input.type === 'tel') bad = !/^[0-9+\-\s]{6,20}$/.test(val);
        if (field) field.classList.toggle('is-error', bad);
        if (bad) { ok = false; if (!firstBad) firstBad = input; }
      });
      if (!ok) { if (firstBad) firstBad.focus(); return; }

      var btn = form.querySelector('button[type="submit"]');
      var origin = btn ? btn.textContent : '';
      if (btn) { btn.disabled = true; btn.textContent = '提交中…'; }

      var data = {};
      $$('input, select, textarea', form).forEach(function (el) {
        if (!el.name) return;
        data[el.name] = (el.value || '').trim();
      });
      data.source = location.pathname;

      fetch('/api/inquiries', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      })
        .then(function (res) {
          return res.json().catch(function () { return {}; }).then(function (body) {
            if (!res.ok || body.ok === false) throw new Error(body.error || '提交失败（' + res.status + '）');
            return body;
          });
        })
        .then(function () {
          form.reset();
          var ok = $('.form-success', form);
          if (ok) ok.classList.add('is-on');
          showToast('已收到，我们会尽快联系你');
        })
        .catch(function (err) {
          showToast((err.message || '提交失败') + '，请稍后再试');
        })
        .finally(function () {
          if (btn) { btn.disabled = false; btn.textContent = origin; }
        });
    });
  });
})();
