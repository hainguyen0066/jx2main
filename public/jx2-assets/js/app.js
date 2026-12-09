(() => {
  'use strict';
  const C = window.TLKTR_CONFIG;
  const $ = (s, p = document) => p.querySelector(s);
  const $$ = (s, p = document) => [...p.querySelectorAll(s)];
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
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
  $$('[data-icon]').forEach(el => el.innerHTML = icon(el.dataset.icon));
  const page = document.body.dataset.page || 'home';
  const header = $('#site-header');
  header.innerHTML = `<div class="nav-shell"><a class="brand" href="index.html" aria-label="Tống Liêu Kỳ Truyện — Trang chủ"><img src="assets/images/logo.webp" alt="Tống Liêu Kỳ Truyện — LohiGame" width="1536" height="1024"><span><b>TỐNG LIÊU</b><small>KỲ TRUYỆN</small></span></a><nav class="desktop-nav" aria-label="Điều hướng chính"><a href="index.html" ${page === 'home' ? 'class="active" aria-current="page"' : ''}>Trang chủ</a><a href="tintuc.html" ${page === 'news' || page === 'article' ? 'class="active" aria-current="page"' : ''}>Tin tức</a><a href="index.html#mon-phai">Môn phái</a><a href="tintuc.html?category=cam-nang">Cẩm nang</a><button type="button" data-action="community">Cộng đồng</button></nav><div class="nav-actions"><button class="icon-button account-button" data-action="login" aria-label="Đăng nhập">${icon('user')}</button><button class="button button-gold nav-download" data-action="download">${icon('download')}<span>Tải game</span></button><button class="icon-button menu-toggle" aria-label="Mở menu" aria-controls="mobile-nav" aria-expanded="false">${icon('menu')}</button></div></div><nav id="mobile-nav" class="mobile-nav" aria-label="Điều hướng trên điện thoại" hidden><a href="index.html">Trang chủ</a><a href="tintuc.html">Tin tức</a><a href="index.html#mon-phai">Môn phái</a><a href="tintuc.html?category=cam-nang">Cẩm nang</a><a href="napthe.html">Nạp thẻ</a><button data-action="community">Cộng đồng</button><button data-action="support">Hỗ trợ</button></nav>`;
  const footer = $('#site-footer');
  footer.innerHTML = `<div class="container footer-main"><a class="footer-brand" href="index.html"><img src="assets/images/logo.webp" alt="Tống Liêu Kỳ Truyện" width="1536" height="1024"></a><div class="footer-message"><span class="eyebrow">TỐNG LIÊU KỲ TRUYỆN</span><h2>Giang hồ có hẹn.<br>Bằng hữu có nhau.</h2></div><div class="footer-links"><a href="tintuc.html">Tin tức ${icon('arrow')}</a><a href="tintuc.html?category=cam-nang">Cẩm nang ${icon('arrow')}</a><button data-action="support">Trung tâm hỗ trợ ${icon('arrow')}</button></div></div><div class="container footer-bottom"><span>LOHIGAME <i>•</i> TỐNG LIÊU KỲ TRUYỆN</span><span>Bản xem trước giao diện</span></div>`;
  const modal = document.createElement('dialog');
  modal.className = 'modal'; modal.id = 'site-dialog'; modal.setAttribute('aria-labelledby', 'dialog-title');
  document.body.appendChild(modal);
  let lastFocus = null;
  function closeDialog() {modal.close(); lastFocus?.focus(); document.body.classList.remove('modal-open');}
  function openDialog(action) {
    if (C.links[action]) { window.open(C.links[action], '_blank', 'noopener,noreferrer'); return; }
    if (!modal.open) lastFocus = document.activeElement;
    const data = {
      download: { icon: 'download', tag: 'BƯỚC VÀO VÕ LÂM', title: 'Hẹn ngày hội ngộ', text: 'Liên kết tải game sẽ được cập nhật khi có thông tin phát hành chính thức.', button: 'Khám phá cẩm nang', href: 'tintuc.html?category=cam-nang' },
      community: {icon:'group',tag:'BẰNG HỮU TỨ PHƯƠNG',title:'Cùng nhau viết tiếp giang hồ',text:'Các kênh cộng đồng chính thức sẽ được cập nhật tại đây.',button:'Xem tin tức',href:'tintuc.html'},
      support: {icon:'help',tag:'ĐỒNG HÀNH CÙNG BẠN',title:'Trung tâm hỗ trợ',text:'Thông tin liên hệ chính thức đang được cập nhật. Bạn có thể xem trước cách tìm thông tin trong chuyên mục cẩm nang.',button:'Xem hướng dẫn',href:'chitiet-tintuc.html?post=theo-doi-thong-tin'}
    };
    if (action === 'login' || action === 'register') {
      const isReg = action === 'register';
      modal.innerHTML = `<button class="dialog-close icon-button" aria-label="Đóng hộp thoại">${icon('close')}</button><div class="dialog-symbol">${icon('user')}</div><span class="eyebrow">TÀI KHOẢN TỐNG LIÊU</span><h2 id="dialog-title">${isReg?'Kết duyên giang hồ':'Mừng bạn trở lại'}</h2><div class="auth-tabs"><button class="${isReg?'':'active'}" data-action="login">Đăng nhập</button><button class="${isReg?'active':''}" data-action="register">Đăng ký</button></div><div class="preview-notice">${icon('shield')}<p>Bản xem trước giao diện. Dịch vụ tài khoản chưa kết nối.</p></div><label class="field">Tên tài khoản<input type="text" placeholder="Tên tài khoản" disabled autocomplete="off"></label><label class="field">Mật khẩu<input type="password" placeholder="Mật khẩu" disabled autocomplete="off"></label>${isReg?'<label class="field">Xác nhận mật khẩu<input type="password" placeholder="Nhập lại mật khẩu" disabled autocomplete="off"></label>':''}<button class="button button-gold full-width" disabled>${isReg?'Đăng ký tài khoản':'Đăng nhập'}</button><p class="dialog-fine">Các ô nhập liệu sẽ mở khi dịch vụ chính thức được kết nối.</p>`;
    } else {
      const d = data[action] || data.support;
      modal.innerHTML = `<button class="dialog-close icon-button" aria-label="Đóng hộp thoại">${icon('close')}</button><div class="dialog-symbol">${icon(d.icon)}</div><span class="eyebrow">${d.tag}</span><h2 id="dialog-title">${d.title}</h2><p class="dialog-description">${d.text}</p><a class="button button-gold full-width" href="${d.href}">${d.button}${icon('arrow')}</a><button class="text-button dialog-dismiss">Tiếp tục khám phá</button>`;
    }
    if (!modal.open) modal.showModal();
    document.body.classList.add('modal-open');
    $('.dialog-close', modal).focus();
  }
  modal.addEventListener('click', e => { if (e.target === modal || e.target.closest('.dialog-close,.dialog-dismiss')) closeDialog(); });
  modal.addEventListener('cancel', e => {e.preventDefault(); closeDialog();});
  document.addEventListener('click', e => {const b = e.target.closest('[data-action]'); if(b){ e.preventDefault(); openDialog(b.dataset.action); }});
  const mobileToggle = $('.menu-toggle'), mobileNav = $('#mobile-nav');
  mobileToggle.addEventListener('click',()=>{const expanded=mobileToggle.getAttribute('aria-expanded')==='true';mobileToggle.setAttribute('aria-expanded',String(!expanded));mobileToggle.setAttribute('aria-label',expanded?'Mở menu':'Đóng menu');mobileToggle.innerHTML=icon(expanded?'menu':'close');mobileNav.hidden=expanded;});
  mobileNav.addEventListener('click',()=>{mobileToggle.setAttribute('aria-expanded','false');mobileToggle.setAttribute('aria-label','Mở menu');mobileToggle.innerHTML=icon('menu');mobileNav.hidden=true;});
  document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!mobileNav.hidden){mobileNav.hidden=true;mobileToggle.setAttribute('aria-expanded','false');mobileToggle.setAttribute('aria-label','Mở menu');mobileToggle.innerHTML=icon('menu');mobileToggle.focus();}});
  const backTop = $('#back-to-top');
  function onScroll(){header.classList.toggle('scrolled',window.scrollY>30);if(backTop)backTop.classList.toggle('visible',window.scrollY>600);}
  window.addEventListener('scroll',onScroll,{passive:true});onScroll();
  backTop?.addEventListener('click',()=>window.scrollTo({top:0,behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'}));

  const categoryKey = c => ({'Tin tức':'tin-tuc','Sự kiện':'su-kien','Cẩm nang':'cam-nang'}[c]||'all');
  const articleUrl = p => `chitiet-tintuc.html?post=${p.id}`;
  const card = p => `<article class="news-card"><a class="news-card-art" href="${articleUrl(p)}"><img src="assets/images/${p.image}" alt="" width="1200" height="675" loading="lazy"><span class="article-tag">${esc(p.category)}</span><span class="card-arrow">${icon('arrow')}</span></a><div class="news-card-body"><span class="card-kicker">${esc(p.label)} <i>•</i> Nội dung mẫu</span><h3><a href="${articleUrl(p)}">${esc(p.title)}</a></h3><p>${esc(p.excerpt)}</p><a href="${articleUrl(p)}" class="inline-link">Đọc tiếp ${icon('arrow')}</a></div></article>`;
  if ($('#home-news')) {
    let active='all';
    const draw=()=>{const all=C.news.filter(p=>active==='all'||categoryKey(p.category)===active);const feature=all[0];$('#home-news').innerHTML=`<a class="feature-news" href="${articleUrl(feature)}"><img src="assets/images/${feature.image}" width="1200" height="675" alt="" loading="lazy"><div class="feature-news-shade"></div><div class="feature-news-content"><span class="light-tag">${esc(feature.category)}</span><h3>${esc(feature.title)}</h3><p>${esc(feature.excerpt)}</p><span class="feature-read">Khám phá câu chuyện ${icon('arrow')}</span></div></a><div class="news-list">${all.slice(1,5).map((p,i)=>`<a class="news-list-item" href="${articleUrl(p)}"><span class="news-index">${String(i+1).padStart(2,'0')}</span><div><span class="card-kicker">${esc(p.category)} <i>•</i> ${esc(p.label)}</span><h3>${esc(p.title)}</h3></div>${icon('arrow')}</a>`).join('')}<a class="news-list-more" href="tintuc.html${active!=='all'?'?category='+active:''}">Xem tất cả bài viết ${icon('arrow')}</a></div>`;};
    $$('#home-news-tabs button').forEach(b=>b.addEventListener('click',()=>{active=b.dataset.category;$$('#home-news-tabs button').forEach(x=>{x.classList.toggle('active',x===b);x.setAttribute('aria-pressed',String(x===b));});draw();}));draw();
  }
  const sectSymbol = s => s.id === 'vo-dang' ? '<svg viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="44" fill="none" stroke="currentColor" stroke-width="3"/><path d="M50 6A44 44 0 0 1 50 94A22 22 0 0 1 50 50A22 22 0 0 0 50 6Z" fill="currentColor"/><circle cx="50" cy="28" r="7" fill="currentColor"/><circle cx="50" cy="72" r="7" fill="#061e1b"/></svg>' : esc(s.symbol);
  if ($('#sect-stage')) {
    let selected=0;
    const tabs=$('#sect-tabs');
    tabs.innerHTML=C.sects.map((s,i)=>`<button id="sect-tab-${s.id}" class="sect-tab ${i===0?'active':''}" role="tab" aria-controls="sect-stage" aria-selected="${i===0}" tabindex="${i===0?'0':'-1'}" data-sect="${i}"><span class="sect-tab-symbol">${sectSymbol(s)}</span><span>${s.name}</span></button>`).join('');
    function showSect(n,focus=false){selected=(n+C.sects.length)%C.sects.length;const s=C.sects[selected];$$('.sect-tab').forEach((b,i)=>{b.classList.toggle('active',i===selected);b.setAttribute('aria-selected',String(i===selected));b.tabIndex=i===selected?0:-1;});$('#sect-stage').setAttribute('aria-labelledby',`sect-tab-${s.id}`);$('#sect-stage').innerHTML=`<div class="sect-copy"><div class="sect-number"><span>${String(selected+1).padStart(2,'0')}</span><i></i>TẠO HÌNH MÔN PHÁI</div><span class="eyebrow">${s.motto}</span><h3>${s.name}</h3><p class="sect-quote">“${s.quote}”</p><p class="sect-description">${s.description}</p><div class="sect-motifs">${s.motifs.map(m=>`<span>${m}</span>`).join('')}</div><a href="chitiet-tintuc.html?post=kiem-y-giang-ho" class="inline-link light">Khám phá phong vị võ lâm ${icon('arrow')}</a></div><div class="sect-visual"><span class="sect-large-symbol" aria-hidden="true">${sectSymbol(s)}</span><div class="sect-orbit" aria-hidden="true"></div><img src="assets/images/sects/${s.id}.webp" alt="Tạo hình minh họa ${s.name}" width="1024" height="1536" loading="lazy"><span class="sect-image-caption">TẠO HÌNH MINH HỌA</span></div>`;if(focus)$$('.sect-tab')[selected].focus();}
    tabs.addEventListener('click',e=>{const b=e.target.closest('[data-sect]');if(b)showSect(Number(b.dataset.sect));});
    tabs.addEventListener('keydown',e=>{if(e.key==='ArrowRight'||e.key==='ArrowLeft'){e.preventDefault();showSect(selected+(e.key==='ArrowRight'?1:-1),true);}if(e.key==='Home'||e.key==='End'){e.preventDefault();showSect(e.key==='Home'?0:C.sects.length-1,true);}});
    $('#sect-prev')?.addEventListener('click',()=>showSect(selected-1));$('#sect-next')?.addEventListener('click',()=>showSect(selected+1));showSect(0);
  }
  if ($('#news-grid')) {
    let active=new URLSearchParams(location.search).get('category')||'all',query='';
    if(!['all','tin-tuc','su-kien','cam-nang'].includes(active))active='all';
    const normalize=s=>s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/g,'d');
    const draw=()=>{const list=C.news.filter(p=>(active==='all'||categoryKey(p.category)===active)&&normalize(p.title+' '+p.excerpt).includes(normalize(query)));$('#news-grid').innerHTML=list.length?list.map(card).join(''):`<div class="empty-state">${icon('search')}<h3>Chưa tìm thấy bài viết</h3><p>Thử một từ khóa ngắn hơn hoặc chọn chuyên mục khác.</p></div>`;$('#search-count').textContent=`${list.length} bài viết`;$$('#news-filter button').forEach(b=>{b.classList.toggle('active',b.dataset.category===active);b.setAttribute('aria-pressed',String(b.dataset.category===active));});};
    $$('#news-filter button').forEach(b=>b.addEventListener('click',()=>{active=b.dataset.category;draw();}));$('#news-search').addEventListener('input',e=>{query=e.target.value;draw();});draw();
  }
  if ($('#article-content')) {
    const id=new URLSearchParams(location.search).get('post');const p=C.news.find(n=>n.id===id)||C.news[0];
    document.title=`${p.title} — ${C.brand}`;
    $('#article-crumb').textContent=p.category;
    $('#article-content').innerHTML=`<div class="article-heading"><span class="eyebrow">${esc(p.category)}</span><h1>${esc(p.title)}</h1><div class="article-meta"><span>Ban biên tập LohiGame</span><i>•</i><span class="demo-pill">Nội dung mẫu</span></div><p class="article-lead">${esc(p.excerpt)}</p></div><figure class="article-figure"><img src="assets/images/${p.image}" alt="Minh họa thế giới kiếm hiệp Tống Liêu Kỳ Truyện" width="1600" height="900"><figcaption>Hình ảnh minh họa cho bộ giao diện Tống Liêu Kỳ Truyện.</figcaption></figure><section id="cau-chuyen"><h2>Câu chuyện giang hồ</h2><p>${esc(p.paragraphs[0])}</p><p>${esc(p.paragraphs[1])}</p><blockquote>Giang hồ có hẹn. Bằng hữu có nhau.</blockquote></section><section id="thong-tin"><h2>Thông tin cùng bạn</h2><p>${esc(p.paragraphs[2])}</p><div class="article-note">${icon('book')}<div><strong>Đây là bài viết mẫu trong bản thiết kế.</strong><p>Nội dung chính thức sẽ được cập nhật trước khi website phát hành.</p></div></div></section><div class="article-end"><span>LOHIGAME <i>•</i> TỐNG LIÊU KỲ TRUYỆN</span><button class="text-button" id="copy-article">Sao chép liên kết ${icon('arrow')}</button></div>`;
    const related=C.news.filter(n=>n.id!==p.id).slice(0,3);$('#related-news').innerHTML=related.map(card).join('');
    $('#copy-article').addEventListener('click',async e=>{const b=e.currentTarget;try{await navigator.clipboard.writeText(location.href);b.textContent='Đã sao chép liên kết';}catch{b.textContent='Sao chép địa chỉ trên trình duyệt';}});
  }
  if ($('#payment-methods')) {
    $$('.payment-method').forEach(b=>b.addEventListener('click',()=>{$$('.payment-method').forEach(x=>{x.classList.toggle('selected',x===b);x.setAttribute('aria-pressed',String(x===b));});$('#payment-selected').textContent=b.dataset.label;$('#payment-description').textContent='Thông tin '+b.dataset.label.toLowerCase()+' sẽ hiển thị sau khi cổng giao dịch chính thức được kết nối.';}));
    $$('.amount-option').forEach(b=>b.addEventListener('click',()=>{$$('.amount-option').forEach(x=>{x.classList.toggle('selected',x===b);x.setAttribute('aria-pressed',String(x===b));});$('#amount-selected').textContent=b.textContent;}));
    if(C.links.topup){const b=$('#topup-submit');b.disabled=false;b.textContent='Đến cổng nạp chính thức';b.addEventListener('click',()=>window.open(C.links.topup,'_blank','noopener,noreferrer'));}
  }
  if ('IntersectionObserver' in window&&!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {const obs=new IntersectionObserver(entries=>{entries.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in-view');obs.unobserve(e.target);}});},{threshold:.08});$$('.reveal').forEach(el=>obs.observe(el));} else $$('.reveal').forEach(el=>el.classList.add('in-view'));
})();
