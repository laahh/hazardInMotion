/**
 * Perilaku template EduDash untuk versi Blade.
 * Menggantikan logika komponen Vue; semua dikendalikan lewat atribut data-* di markup.
 *
 *  1. Tata letak   : menu samping, menu ponsel
 *  2. Tema         : terang/gelap, arah, warna
 *  3. Sidebar form : data-sidebar, data-sidebar-open, data-sidebar-close, data-sidebar-overlay, data-sidebar-submit
 *  4. Isi data     : data-item, data-field, data-text, data-fill
 *  5. Tabel        : data-datatable, data-select-all, data-select-item, data-delete-open, data-delete-confirm
 *  6. Form         : data-password-toggle, .drop-zone, data-clear-form, data-submit-alert, data-submit-href
 *  7. Kalender     : data-calendar
 */
(function ($) {
  'use strict';

  const all = (selector, root) => Array.from((root || document).querySelectorAll(selector));

  // Klik dan submit didengar di document karena DataTables melepas baris yang tidak tampil.
  const on = (type, selector, callback) => {
    document.addEventListener(type, (event) => {
      const element = event.target.closest(selector);
      if (element) callback(element, event);
    });
  };

  // ============================= 1. Tata letak =============================
  const sidebar = document.querySelector('.sidebar');
  const mobileOverlay = document.querySelector('.overlay');

  function setMobileMenu(isOpen) {
    if (!sidebar || !mobileOverlay) return;
    sidebar.classList.toggle('sidebar-open', isOpen);
    sidebar.classList.toggle('open', isOpen);
    mobileOverlay.classList.toggle('visibility-visible', isOpen);
    mobileOverlay.classList.toggle('opacity-100', isOpen);
    mobileOverlay.classList.toggle('visibility-hidden', !isOpen);
    mobileOverlay.classList.toggle('opacity-0', !isOpen);
  }

  function setSubmenu(item, isOpen) {
    const submenu = item.querySelector('.sidebar-submenu');
    item.classList.toggle('open', isOpen);
    if (submenu) submenu.style.display = isOpen ? 'block' : 'none';
  }

  if (sidebar) {
    const menus = all('.sidebar-menu .dropdown', sidebar);
    menus.forEach((item) => setSubmenu(item, Boolean(item.querySelector('.router-link-active'))));

    on('click', '.sidebar-menu .dropdown > a', (link, event) => {
      event.preventDefault();
      const current = link.parentElement;
      const willOpen = !current.classList.contains('open');
      menus.forEach((item) => setSubmenu(item, item === current && willOpen));
    });

    on('click', '.sidebar-toggle', (button) => {
      [button, sidebar, document.querySelector('.dashboard-main')].forEach((el) => el && el.classList.toggle('active'));
    });

    on('click', '[data-mobile-menu-toggle]', () => setMobileMenu(!sidebar.classList.contains('sidebar-open')));
    on('click', '.sidebar-close-btn', () => setMobileMenu(false));
    mobileOverlay.addEventListener('click', () => setMobileMenu(false));
  }

  // ================================ 2. Tema ================================
  const COLORS = {
    base: '#25A194',
    red: '#dc2626',
    blue: '#2563eb',
    yellow: '#ff9f29',
    cyan: '#00b8f2',
    violet: '#7c3aed',
  };
  const html = document.documentElement;

  const markActive = (attribute, value) => {
    all(`[${attribute}]`).forEach((el) => el.classList.toggle('active', el.getAttribute(attribute) === value));
  };

  function setTheme(mode) {
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const theme = mode === 'system' ? (prefersDark ? 'dark' : 'light') : mode;
    html.setAttribute('data-theme', theme);
    localStorage.setItem('edudash-theme', mode);
    markActive('data-set-theme', mode);
    all('[data-toggle-theme] i').forEach((icon) => {
      icon.classList.toggle('ri-moon-line', theme === 'dark');
      icon.classList.toggle('ri-sun-line', theme !== 'dark');
    });
  }

  function setDirection(direction) {
    html.setAttribute('dir', direction);
    localStorage.setItem('edudash-direction', direction);
    markActive('data-set-direction', direction);
  }

  function setColor(color) {
    if (!COLORS[color]) return;
    html.style.setProperty('--primary-600', COLORS[color]);
    localStorage.setItem('edudash-color', color);
    markActive('data-set-color', color);
  }

  setTheme(localStorage.getItem('edudash-theme') || 'light');
  if (localStorage.getItem('edudash-direction')) setDirection(localStorage.getItem('edudash-direction'));
  if (localStorage.getItem('edudash-color')) setColor(localStorage.getItem('edudash-color'));

  on('click', '[data-toggle-theme]', () => setTheme(html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark'));
  on('click', '[data-set-theme]', (button) => setTheme(button.dataset.setTheme));
  on('click', '[data-set-direction]', (button) => setDirection(button.dataset.setDirection));
  on('click', '[data-set-color]', (button) => setColor(button.dataset.setColor));
  on('click', '[data-customizer-toggle]', () => document.querySelector('.theme-customization-sidebar').classList.toggle('active'));

  // ============================ 4. Isi data ================================
  const pad = (number) => String(number).padStart(2, '0');

  const FORMATS = {
    // "10 Nov 2025" -> "2025-11-10"
    date(value) {
      const date = new Date(value);
      return Number.isNaN(date.getTime()) ? '' : `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
    },
    // "09:30 PM" -> "21:30"
    time(value) {
      const match = String(value).match(/^(\d{1,2}):(\d{2})\s*([AP]M)$/i);
      if (!match) return '';
      const hours = (Number(match[1]) % 12) + (match[3].toUpperCase() === 'PM' ? 12 : 0);
      return `${pad(hours)}:${match[2]}`;
    },
    // "A, B, C" -> "A"
    first: (value) => String(value).split(',')[0].trim(),
  };

  /** Mengisi [data-field] (input), [data-text] (teks), dan [data-class] (kelas) dari satu objek data. */
  function fill(container, item) {
    all('[data-field]', container).forEach((input) => {
      const raw = item[input.dataset.field] ?? '';
      const format = FORMATS[input.dataset.format];
      const value = format ? format(raw) : raw;
      if (input.type === 'radio' || input.type === 'checkbox') input.checked = input.value === String(value);
      else input.value = value;
    });
    all('[data-text]', container).forEach((el) => {
      el.textContent = item[el.dataset.text] ?? '';
    });
    all('[data-class]', container).forEach((el) => {
      if (el.dataset.applied) el.classList.remove(...el.dataset.applied.split(' '));
      const value = item[el.dataset.class] || '';
      if (value) el.classList.add(...value.split(' '));
      el.dataset.applied = value;
    });
  }

  on('click', '[data-fill]', (button) => {
    const target = document.querySelector(button.dataset.fill);
    if (target) fill(target, JSON.parse(button.dataset.item));
  });

  // ============================ 3. Sidebar form ============================
  // data-sidebar-class berisi kelas saat terbuka; awalan "!" berarti kelas dilepas.
  function toggleClasses(element, isOpen) {
    (element.dataset.sidebarClass || 'active').split(' ').forEach((name) => {
      if (name.startsWith('!')) element.classList.toggle(name.slice(1), !isOpen);
      else element.classList.toggle(name, isOpen);
    });
  }

  function showSidebar(name) {
    all('[data-sidebar]').forEach((panel) => {
      const isOpen = panel.dataset.sidebar === name;
      toggleClasses(panel, isOpen);
      if (!isOpen && 'sidebarReset' in panel.dataset) all('form', panel).forEach((form) => form.reset());
    });
    all('[data-sidebar-overlay]').forEach((overlay) => {
      const owner = overlay.dataset.sidebarOverlay;
      toggleClasses(overlay, Boolean(name) && (!owner || owner === name));
    });
  }

  on('click', '[data-sidebar-open]', (button) => {
    const name = button.dataset.sidebarOpen;
    const panel = document.querySelector(`[data-sidebar="${name}"]`);
    if (panel && button.dataset.item) fill(panel, JSON.parse(button.dataset.item));
    showSidebar(name);
  });
  on('click', '[data-sidebar-close]', () => showSidebar(null));

  // Contoh saja: ganti dengan action + method + @csrf ketika form sudah punya rute penyimpanan.
  on('submit', '[data-sidebar-submit]', (form, event) => {
    event.preventDefault();
    const { requiredMessage, submitAlert } = form.dataset;
    if (requiredMessage && all('[name]', form).some((input) => !input.value)) {
      alert(requiredMessage);
      return;
    }
    if (submitAlert) alert(submitAlert);
    showSidebar(null);
  });

  // =============================== 5. Tabel ================================
  const tableOf = (element) => {
    const table = element.closest('table');
    return table && $.fn.DataTable.isDataTable(table) ? $(table).DataTable() : null;
  };

  all('[data-datatable]').forEach((table) => {
    const targets = (table.dataset.nonsortable || '').split(',').filter(Boolean).map(Number);
    const instance = $(table).DataTable({
      pageLength: 10,
      ...(targets.length ? { columnDefs: [{ orderable: false, targets }] } : {}),
    });
    const wrapper = $(table).closest('.dataTable-wrapper');
    wrapper.find('.dt-search .dt-input').on('keyup', function () {
      instance.search(this.value).draw();
    });
    wrapper.find('.dt-length .dt-input').on('change', function () {
      instance.page.len($(this).val()).draw();
    });
  });

  on('change', '[data-select-all]', (checkbox) => {
    const table = tableOf(checkbox);
    const rows = table ? table.rows().nodes().toArray() : [checkbox.closest('table')];
    rows.forEach((row) => all('[data-select-item]', row).forEach((item) => {
      item.checked = checkbox.checked;
    }));
  });

  let rowToDelete = null;
  on('click', '[data-delete-open]', (button) => {
    rowToDelete = button.closest('tr, .event-item');
    bootstrap.Modal.getOrCreateInstance(document.querySelector(button.dataset.deleteOpen)).show();
  });
  on('click', '[data-delete-confirm]', () => {
    if (!rowToDelete) return;
    const table = tableOf(rowToDelete);
    if (table) table.row(rowToDelete).remove().draw(false);
    else rowToDelete.remove();
    rowToDelete = null;
  });

  on('click', '[data-dropdown-close]', (button) => {
    const toggle = button.closest('.dropdown-menu').previousElementSibling;
    if (toggle) toggle.click();
  });

  // ================================ 6. Form ================================
  on('click', '[data-href]', (button) => window.location.assign(button.dataset.href));
  on('click', '[data-alert]', (button) => alert(button.dataset.alert));

  on('click', '[data-password-toggle]', (icon) => {
    const input = icon.parentElement.querySelector('input');
    const isVisible = input.type === 'password';
    input.type = isVisible ? 'text' : 'password';
    icon.classList.toggle('ri-eye-off-line', isVisible);
    icon.classList.toggle('ri-eye-line', !isVisible);
  });

  on('click', '[data-clear-form]', (button) => {
    all('input, select, textarea', button.closest('form')).forEach((input) => {
      input.value = '';
    });
  });

  on('submit', '[data-prevent-submit]', (form, event) => event.preventDefault());
  on('submit', '[data-submit-href]', (form, event) => {
    event.preventDefault();
    window.location.assign(form.dataset.submitHref);
  });
  on('submit', '[data-submit-alert]:not([data-sidebar-submit])', (form, event) => {
    event.preventDefault();
    alert(form.dataset.submitAlert);
  });

  function showThumbnail(zone, file) {
    const prompt = zone.querySelector('.drop-zone__prompt');
    let thumbnail = zone.querySelector('.drop-zone__thumb');
    if (prompt) prompt.remove();
    if (!thumbnail) {
      thumbnail = document.createElement('div');
      thumbnail.classList.add('drop-zone__thumb');
      zone.appendChild(thumbnail);
    }
    thumbnail.dataset.label = file.name;
    if (!file.type.startsWith('image/')) {
      thumbnail.style.backgroundImage = null;
      return;
    }
    const reader = new FileReader();
    reader.onload = () => {
      thumbnail.style.backgroundImage = `url('${reader.result}')`;
    };
    reader.readAsDataURL(file);
  }

  all('.drop-zone__input').forEach((input) => {
    const zone = input.closest('.drop-zone');
    zone.addEventListener('click', (event) => {
      if (event.target !== input) input.click();
    });
    input.addEventListener('change', () => {
      if (input.files.length) showThumbnail(zone, input.files[0]);
    });
    zone.addEventListener('dragover', (event) => {
      event.preventDefault();
      zone.classList.add('drop-zone--over');
    });
    ['dragleave', 'dragend'].forEach((type) => zone.addEventListener(type, () => zone.classList.remove('drop-zone--over')));
    zone.addEventListener('drop', (event) => {
      event.preventDefault();
      zone.classList.remove('drop-zone--over');
      if (!event.dataTransfer.files.length) return;
      input.files = event.dataTransfer.files;
      showThumbnail(zone, input.files[0]);
    });
  });

  // ============================== 7. Kalender ==============================
  all('[data-calendar]').forEach((calendar) => {
    const title = calendar.querySelector('[data-calendar-title]');
    const grid = calendar.querySelector('[data-calendar-days]');
    const { dayClass = '', todayClass = 'current-date' } = grid.dataset;
    const today = new Date();
    let month = new Date(today.getFullYear(), today.getMonth(), 1);

    const addDay = (date) => {
      const cell = document.createElement('div');
      cell.className = dayClass;
      if (date) {
        cell.textContent = date.getDate();
        cell.dataset.date = date.toDateString();
        cell.classList.toggle(todayClass, date.toDateString() === today.toDateString());
      }
      grid.appendChild(cell);
    };

    const render = () => {
      const year = month.getFullYear();
      const index = month.getMonth();
      const total = new Date(year, index + 1, 0).getDate();
      title.textContent = month.toLocaleString('en-US', { month: 'long', year: 'numeric' });
      grid.replaceChildren();
      for (let i = 0; i < month.getDay(); i++) addDay(null);
      for (let day = 1; day <= total; day++) addDay(new Date(year, index, day));
    };

    const move = (step) => {
      month = new Date(month.getFullYear(), month.getMonth() + step, 1);
      render();
    };

    calendar.querySelector('[data-calendar-prev]').addEventListener('click', () => move(-1));
    calendar.querySelector('[data-calendar-next]').addEventListener('click', () => move(1));
    render();
  });
})(jQuery);
