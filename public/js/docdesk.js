// DocDesk UI helpers (Alpine ships with Livewire 3). No PHI is ever written to browser storage.

// ---- Theme (light / dark), persisted per device ----
window.ddTheme = {
  get() { return localStorage.getItem('dd-theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'); },
  apply(t) { document.documentElement.classList.toggle('dark', t === 'dark'); },
  toggle() { const t = this.get() === 'dark' ? 'light' : 'dark'; localStorage.setItem('dd-theme', t); this.apply(t); return t; },
};
window.ddTheme.apply(window.ddTheme.get());

// ---- Sidebar state ----
window.navState = function () {
  return {
    collapsed: localStorage.getItem('dd-nav-collapsed') === '1', open: false, dark: window.ddTheme.get() === 'dark',
    toggle() { if (window.innerWidth <= 900) { this.open = !this.open; } else { this.collapsed = !this.collapsed; localStorage.setItem('dd-nav-collapsed', this.collapsed ? '1' : '0'); } },
    toggleTheme() { this.dark = window.ddTheme.toggle() === 'dark'; },
  };
};

// ---- Confirmation modal: replaces browser-native dialogs. Usage: confirmThen(text, () => $wire.x(), {title, yes, no, tone}) ----
window.confirmThen = function (text, onYes, labels) {
  window.dispatchEvent(new CustomEvent('dd-confirm', { detail: Object.assign({ text: text, onYes: onYes }, labels || {}) }));
};
window.confirmDialog = function () {
  return {
    open: false, title: '', text: '', yes: 'OK', no: 'Cancel', tone: 'danger', onYes: null,
    show(d) { Object.assign(this, { title: d.title || '', text: d.text || '', yes: d.yes || this.yes, no: d.no || this.no, tone: d.tone || 'danger', onYes: d.onYes, open: true }); this.$nextTick(() => this.$refs.yes && this.$refs.yes.focus()); },
    accept() { const cb = this.onYes; this.open = false; this.onYes = null; if (typeof cb === 'function') cb(); },
    cancel() { this.open = false; this.onYes = null; },
  };
};

// ---- Toasts: Livewire $this->dispatch('toast', message: '...', type: 'success'|'error'|'info') ----
window.toasts = function () {
  return {
    list: [],
    push(d) {
      const id = Date.now() + Math.random();
      this.list.push({ id: id, m: d.message || d, type: d.type || 'success' });
      setTimeout(() => { this.list = this.list.filter(t => t.id !== id); }, 4000);
    },
    remove(id) { this.list = this.list.filter(t => t.id !== id); },
  };
};
