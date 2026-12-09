(() => {
  'use strict';
  const C = window.TLKTR_CONFIG || { brand: 'Tống Liêu Kỳ Truyện', sects: [] };
  const SITE = window.JX2_SITE_CONFIG || { links: {}, downloadLinks: {}, communityLinks: [] };
  const $ = (s, p = document) => p.querySelector(s);
  const $$ = (s, p = document) => [...p.querySelectorAll(s)];
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const paths = {
    arrow: '<path d="M4 12h16M14 6l6 6-6 6"/>',
    download: '<path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>',
    user: '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
    shield: '<path d="M12 3 4 6v6c0 5 8 9 8 9s8-4 8-9V6l-8-3Z"/><path d="m8 12 3 3 5-6"/>',
    wallet: '<path d="M20 8V4H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h15V8H5a2 2 0 0 1 0-4"/><path d="M15 12h6v5h-6z"/>',
    help: '<circle cx="12" cy="12" r="9"/><path d="M9 9a3 3 0 1 1 4 3c-1 .5-1 1-1 2m0 3v.1"/>',
    search: '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
    chevron: '<path d="m9 5 7 7-7 7"/>',
    close: '<path d="m6 6 12 12M18 6 6 18"/>',
    menu: '<path d="M4 6h16M4 12h16M4 18h16"/>',
    check: '<path d="m5 12 4 4L19 6"/>',
    book: '<path d="M12 5C8 2 3 4 3 4v15s5-2 9 1c4-3 9-1 9-1V4s-5-2-9 1v15"/>',
    flag: '<path d="M5 22V3m0 1c5-4 9 4 14 0v11c-5 4-9-4-14 0"/>',
    swords: '<path d="m4 3 3 1 12 12-3 3L4 7 4 3ZM15 14l6 6M13 19l6-6M20 3l-3 1-4 4M9 12l-5 4 3 3 4-4M9 19l-4-4M3 21l3-3"/>',
    compass: '<circle cx="12" cy="12" r="9"/><path d="m16 8-3 5-5 3 3-5 5-3Z"/>',
    group: '<path d="M3 21v-2a6 6 0 0 1 12 0v2m2-12a3 3 0 1 0-1-6m2 10a5 5 0 0 1 4 5v3"/><circle cx="9" cy="7" r="4"/>',
    bank: '<path d="m3 8 9-5 9 5H3Zm2 4v6m5-6v6m5-6v6m5-6v6M3 22h18M3 18h18"/>',
    card: '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="M2 9h20M6 15h4"/>',
    lock: '<rect x="5" y="10" width="14" height="12" rx="2"/><path d="M8 10V6a4 4 0 0 1 8 0v4m-4 5v3"/>',
    mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/>',
    up: '<path d="m5 14 7-7 7 7M12 7v14"/>',
    leaf: '<path d="M20 3C9 1 2 7 4 14c2 7 14 8 16-11Z"/><path d="M4 21 16 8m-8 8-1-6m4 3 6 1"/>'
  };

  const icon = (name, cls = '') => `<svg class="icon ${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths[name] || paths.arrow}</svg>`;
  window.tlIcon = icon;
  $$('[data-icon]').forEach(el => { el.innerHTML = icon(el.dataset.icon); });

  const header = $('#site-header');
  const mobileToggle = $('.menu-toggle');
  const mobileNav = $('#mobile-nav');

  if (mobileToggle && mobileNav) {
    mobileToggle.addEventListener('click', () => {
      const expanded = mobileToggle.getAttribute('aria-expanded') === 'true';
      mobileToggle.setAttribute('aria-expanded', String(!expanded));
      mobileToggle.setAttribute('aria-label', expanded ? 'Mở menu' : 'Đóng menu');
      mobileToggle.innerHTML = icon(expanded ? 'menu' : 'close');
      mobileNav.hidden = expanded;
    });
    mobileNav.addEventListener('click', (e) => {
      if (e.target.closest('.mobile-nav-group-toggle')) return;
      if (e.target.closest('a,button')) {
        mobileToggle.setAttribute('aria-expanded', 'false');
        mobileToggle.setAttribute('aria-label', 'Mở menu');
        mobileToggle.innerHTML = icon('menu');
        mobileNav.hidden = true;
      }
    });
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && !mobileNav.hidden) {
        mobileNav.hidden = true;
        mobileToggle.setAttribute('aria-expanded', 'false');
        mobileToggle.setAttribute('aria-label', 'Mở menu');
        mobileToggle.innerHTML = icon('menu');
        mobileToggle.focus();
      }
    });
  }

  // Desktop & mobile community dropdown toggles
  $$('.nav-dropdown').forEach(dd => {
    const toggle = $('.nav-dropdown-toggle', dd);
    if (!toggle) return;
    toggle.addEventListener('click', e => {
      e.stopPropagation();
      const open = dd.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', String(open));
    });
  });
  document.addEventListener('click', e => {
    if (!e.target.closest('.nav-dropdown')) {
      $$('.nav-dropdown.is-open').forEach(dd => {
        dd.classList.remove('is-open');
        $('.nav-dropdown-toggle', dd)?.setAttribute('aria-expanded', 'false');
      });
    }
  });
  $$('.mobile-nav-group-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
      const sub = btn.nextElementSibling;
      if (!sub) return;
      const expanded = btn.getAttribute('aria-expanded') === 'true';
      btn.setAttribute('aria-expanded', String(!expanded));
      sub.hidden = expanded;
    });
  });

  const backTop = $('#back-to-top');
  const navHome = $('.desktop-nav a[data-nav="home"]');
  const navSects = $('.desktop-nav a[data-nav="sects"]');
  const sectsSection = $('#mon-phai');

  function syncHomeNavActive() {
    if (!navHome || !navSects || !sectsSection) return;
    const rect = sectsSection.getBoundingClientRect();
    const inSects = location.hash === '#mon-phai'
      ? rect.bottom > 100 && rect.top < window.innerHeight * 0.65
      : rect.top <= 120 && rect.bottom > 120;
    navHome.classList.toggle('active', !inSects);
    navSects.classList.toggle('active', inSects);
  }

  function onScroll() {
    if (header) header.classList.toggle('scrolled', window.scrollY > 30);
    if (backTop) backTop.classList.toggle('visible', window.scrollY > 600);
    syncHomeNavActive();
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('hashchange', syncHomeNavActive);
  onScroll();
  backTop?.addEventListener('click', () => window.scrollTo({
    top: 0,
    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
  }));

  // Dialog for Download, Community, Support
  const modal = document.createElement('dialog');
  modal.className = 'modal';
  modal.id = 'site-dialog';
  modal.setAttribute('aria-labelledby', 'dialog-title');
  document.body.appendChild(modal);
  let lastFocus = null;

  function closeDialog() {
    modal.close();
    lastFocus?.focus();
    document.body.classList.remove('modal-open');
  }

  function renderDownloadDialog() {
    const dl = SITE.downloadLinks || {};
    const items = [
      { label: 'App Store (iOS)', url: dl.appstore || '', icon: 'download' },
      { label: 'Google Play (Android)', url: dl.ggplay || '', icon: 'download' },
      { label: 'Tải file APK trực tiếp', url: dl.apk || '', icon: 'download' },
      { label: 'Bản PC / Giả lập', url: dl.emulator || '', icon: 'download' }
    ].filter(x => x.url);

    const listHtml = items.length
      ? `<div style="display:flex;flex-direction:column;gap:10px;margin:16px 0;">
          ${items.map(i => `<a class="button button-gold full-width" href="${esc(i.url)}" target="_blank" rel="noopener">${icon(i.icon)}<span>${esc(i.label)}</span></a>`).join('')}
        </div>`
      : `<p class="dialog-description">Liên kết tải game sẽ được cập nhật khi có thông tin phát hành chính thức.</p>`;

    return `<button class="dialog-close icon-button" aria-label="Đóng hộp thoại">${icon('close')}</button>
      <div class="dialog-symbol">${icon('download')}</div>
      <span class="eyebrow">BƯỚC VÀO VÕ LÂM</span>
      <h2 id="dialog-title">Tải game ${esc(C.brand)}</h2>
      ${listHtml}
      <button class="text-button dialog-dismiss">Đóng</button>`;
  }

  function renderCommunityDialog() {
    const links = Array.isArray(SITE.communityLinks) ? SITE.communityLinks : [];
    const listHtml = links.length
      ? `<div style="display:flex;flex-direction:column;gap:10px;margin:16px 0;">
          ${links.map(l => `<a class="button button-gold full-width" href="${esc(l.url)}" target="_blank" rel="noopener">${icon('group')}<span>${esc(l.label)}</span>${icon('arrow')}</a>`).join('')}
        </div>`
      : `<p class="dialog-description">Các kênh cộng đồng chính thức đang được cập nhật.</p>
         <a class="button button-gold full-width" href="${esc(SITE.links.news || '/tin-tuc')}">Xem tin tức${icon('arrow')}</a>`;

    return `<button class="dialog-close icon-button" aria-label="Đóng hộp thoại">${icon('close')}</button>
      <div class="dialog-symbol">${icon('group')}</div>
      <span class="eyebrow">BẰNG HỮU TỨ PHƯƠNG</span>
      <h2 id="dialog-title">Kết nối cộng đồng</h2>
      ${listHtml}
      <button class="text-button dialog-dismiss">Tiếp tục khám phá</button>`;
  }

  function renderSupportDialog() {
    const supportUrl = SITE.links.support || SITE.links.fanpage || '';
    const actionBtn = supportUrl
      ? `<a class="button button-gold full-width" href="${esc(supportUrl)}" target="_blank" rel="noopener">Liên hệ hỗ trợ${icon('arrow')}</a>`
      : `<a class="button button-gold full-width" href="${esc(SITE.links.news || '/tin-tuc')}">Xem tin tức &amp; hướng dẫn${icon('arrow')}</a>`;

    return `<button class="dialog-close icon-button" aria-label="Đóng hộp thoại">${icon('close')}</button>
      <div class="dialog-symbol">${icon('help')}</div>
      <span class="eyebrow">ĐỒNG HÀNH CÙNG BẠN</span>
      <h2 id="dialog-title">Trung tâm hỗ trợ</h2>
      <p class="dialog-description">Cần hỗ trợ tài khoản, nạp thẻ hoặc báo lỗi trong game? Kết nối trực tiếp với đội ngũ vận hành.</p>
      ${actionBtn}
      <button class="text-button dialog-dismiss">Tiếp tục khám phá</button>`;
  }

  function openDialog(action) {
    if (!modal.open) lastFocus = document.activeElement;
    if (action === 'download') {
      modal.innerHTML = renderDownloadDialog();
    } else if (action === 'community') {
      modal.innerHTML = renderCommunityDialog();
    } else {
      modal.innerHTML = renderSupportDialog();
    }
    if (!modal.open) modal.showModal();
    document.body.classList.add('modal-open');
    $('.dialog-close', modal)?.focus();
  }

  modal.addEventListener('click', e => {
    if (e.target === modal || e.target.closest('.dialog-close,.dialog-dismiss')) closeDialog();
  });
  modal.addEventListener('close', () => document.body.classList.remove('modal-open'));
  modal.addEventListener('cancel', e => { e.preventDefault(); closeDialog(); });
  window.addEventListener('pageshow', () => document.body.classList.remove('modal-open'));
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-action]');
    if (b) {
      e.preventDefault();
      openDialog(b.dataset.action);
    }
  });

  // Home news banner slider
  const newsSlider = $('#home-news-slider');
  if (newsSlider) {
    const slides = $$('.news-slide', newsSlider);
    const dots = $$('.news-slider-dot', newsSlider);
    let currentSlide = 0;
    let timer = null;

    function goSlide(idx) {
      if (!slides.length) return;
      currentSlide = (idx + slides.length) % slides.length;
      slides.forEach((s, i) => s.classList.toggle('is-active', i === currentSlide));
      dots.forEach((d, i) => d.classList.toggle('is-active', i === currentSlide));
    }

    function startAuto() {
      if (slides.length <= 1) return;
      stopAuto();
      timer = setInterval(() => goSlide(currentSlide + 1), 4500);
    }

    function stopAuto() {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
    }

    $('.news-slider-btn.prev', newsSlider)?.addEventListener('click', () => { goSlide(currentSlide - 1); startAuto(); });
    $('.news-slider-btn.next', newsSlider)?.addEventListener('click', () => { goSlide(currentSlide + 1); startAuto(); });
    dots.forEach(d => d.addEventListener('click', () => { goSlide(Number(d.dataset.slideTo || 0)); startAuto(); }));
    newsSlider.addEventListener('mouseenter', stopAuto);
    newsSlider.addEventListener('mouseleave', startAuto);
    startAuto();
  }

  // Home news category tabs (SSR panels)
  const homeTabs = $$('#home-news-tabs button');
  if (homeTabs.length) {
    homeTabs.forEach(btn => {
      btn.addEventListener('click', () => {
        const cat = btn.dataset.category;
        homeTabs.forEach(x => {
          const active = x === btn;
          x.classList.toggle('active', active);
          x.setAttribute('aria-pressed', String(active));
        });
        $$('.home-news-panel').forEach(panel => {
          panel.hidden = panel.dataset.category !== cat;
        });
      });
    });
  }

  // 7 Sects showcase
  const sectSymbol = s => s.id === 'vo-dang'
    ? '<svg viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="44" fill="none" stroke="currentColor" stroke-width="3"/><path d="M50 6A44 44 0 0 1 50 94A22 22 0 0 1 50 50A22 22 0 0 0 50 6Z" fill="currentColor"/><circle cx="50" cy="28" r="7" fill="currentColor"/><circle cx="50" cy="72" r="7" fill="#061e1b"/></svg>'
    : esc(s.symbol);

  if ($('#sect-stage') && Array.isArray(C.sects) && C.sects.length) {
    let selected = 0;
    const tabs = $('#sect-tabs');
    const imgBase = SITE.sectImageBase || '/jx2-assets/images/sects/';
    const newsUrl = SITE.links.news || '/tin-tuc';

    tabs.innerHTML = C.sects.map((s, i) =>
      `<button id="sect-tab-${s.id}" class="sect-tab ${i === 0 ? 'active' : ''}" role="tab" aria-controls="sect-stage" aria-selected="${i === 0}" tabindex="${i === 0 ? '0' : '-1'}" data-sect="${i}">
        <span class="sect-tab-symbol">${sectSymbol(s)}</span><span>${esc(s.name)}</span>
      </button>`
    ).join('');

    function showSect(n, focus = false) {
      selected = (n + C.sects.length) % C.sects.length;
      const s = C.sects[selected];
      $$('.sect-tab').forEach((b, i) => {
        b.classList.toggle('active', i === selected);
        b.setAttribute('aria-selected', String(i === selected));
        b.tabIndex = i === selected ? 0 : -1;
      });
      $('#sect-stage').setAttribute('aria-labelledby', `sect-tab-${s.id}`);
      $('#sect-stage').innerHTML = `
        <div class="sect-copy">
          <div class="sect-number"><span>${String(selected + 1).padStart(2, '0')}</span><i></i>TẠO HÌNH MÔN PHÁI</div>
          <span class="eyebrow">${esc(s.motto)}</span>
          <h3>${esc(s.name)}</h3>
          <p class="sect-quote">“${esc(s.quote)}”</p>
          <p class="sect-description">${esc(s.description)}</p>
          <div class="sect-motifs">${s.motifs.map(m => `<span>${esc(m)}</span>`).join('')}</div>
          <a href="${esc(newsUrl)}" class="inline-link light">Khám phá tin tức võ lâm ${icon('arrow')}</a>
        </div>
        <div class="sect-visual">
          <span class="sect-large-symbol" aria-hidden="true">${sectSymbol(s)}</span>
          <div class="sect-orbit" aria-hidden="true"></div>
          <img src="${esc(imgBase + s.id)}.webp" alt="Tạo hình minh họa ${esc(s.name)}" width="1024" height="1536" loading="lazy">
          <span class="sect-image-caption">TẠO HÌNH MINH HỌA</span>
        </div>`;
      if (focus) $$('.sect-tab')[selected]?.focus();
    }

    tabs.addEventListener('click', e => {
      const b = e.target.closest('[data-sect]');
      if (b) showSect(Number(b.dataset.sect));
    });
    tabs.addEventListener('keydown', e => {
      if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
        e.preventDefault();
        showSect(selected + (e.key === 'ArrowRight' ? 1 : -1), true);
      }
      if (e.key === 'Home' || e.key === 'End') {
        e.preventDefault();
        showSect(e.key === 'Home' ? 0 : C.sects.length - 1, true);
      }
    });
    $('#sect-prev')?.addEventListener('click', () => showSect(selected - 1));
    $('#sect-next')?.addEventListener('click', () => showSect(selected + 1));
    showSect(0);
  }

  // Copy article link
  $('#copy-article')?.addEventListener('click', async e => {
    const b = e.currentTarget;
    try {
      await navigator.clipboard.writeText(location.href);
      b.textContent = 'Đã sao chép liên kết';
    } catch {
      b.textContent = 'Sao chép địa chỉ trên trình duyệt';
    }
  });

  // Convert CKEditor YouTube oembed in article
  $$('.article-body oembed[url]').forEach(el => {
    const url = el.getAttribute('url') || '';
    const m = url.match(/(?:youtube(?:-nocookie)?\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|\S*?[?&]v=)|youtu\.be\/|youtube\.com\/shorts\/)([a-zA-Z0-9_-]{11})/i);
    if (m && m[1]) {
      const wrapper = document.createElement('div');
      wrapper.className = 'video-embed-wrapper';
      wrapper.innerHTML = `<iframe src="https://www.youtube.com/embed/${encodeURIComponent(m[1])}" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen loading="lazy"></iframe>`;
      const fig = el.closest('figure.media');
      (fig || el).replaceWith(wrapper);
    }
  });

  // Scroll reveal
  if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const obs = new IntersectionObserver(entries => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          e.target.classList.add('in-view');
          obs.unobserve(e.target);
        }
      });
    }, { threshold: 0.08 });
    $$('.reveal').forEach(el => obs.observe(el));
  } else {
    $$('.reveal').forEach(el => el.classList.add('in-view'));
  }
})();

