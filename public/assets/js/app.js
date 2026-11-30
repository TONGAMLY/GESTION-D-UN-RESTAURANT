/**
 * DINEMANAGER — UTILITAIRES D'INTERFACE & COMPOSANTS COMMUNS
 * Cloche de notification temps réel, toasts, synthèse audio Web Audio, formatage FCFA.
 * La barre noire de démonstration a été définitivement supprimée.
 */

const DineManagerApp = {
  soundEnabled: true,
  audioCtx: null,

  init() {
    this.setupAudio();
    this.setupNotificationsBell();
    this.setupEventListeners();
    this.setupNavbarScroll();
    this.updateBadges();
  },

  formatFCFA(amount) {
    if (isNaN(amount) || amount === null || amount === undefined) return '0 FCFA';
    return Number(amount).toLocaleString('fr-FR') + ' FCFA';
  },

  timeAgo(isoString) {
    if (!isoString) return '--';
    const diffMs = Date.now() - new Date(isoString).getTime();
    const diffSec = Math.floor(diffMs / 1000);
    const diffMin = Math.floor(diffSec / 60);

    if (diffMin < 1) return 'À l\'instant';
    if (diffMin === 1) return 'Il y a 1 min';
    if (diffMin < 60) return `Il y a ${diffMin} min`;
    const diffH = Math.floor(diffMin / 60);
    return `Il y a ${diffH}h ${diffMin % 60}m`;
  },

  timeDiffMin(isoString) {
    if (!isoString) return 0;
    const diffMs = Date.now() - new Date(isoString).getTime();
    return Math.floor(diffMs / (1000 * 60));
  },

  formatTime(isoString) {
    if (!isoString) return '--:--';
    const d = new Date(isoString);
    return d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
  },

  // Notification Toast élégante
  showToast(message, type = 'info', icon = 'bi-bell-fill') {
    let container = document.querySelector('.dm-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.className = 'dm-toast-container';
      document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = 'dm-toast';

    let iconClass = 'bi-info-circle-fill text-dm-primary';
    if (type === 'success') iconClass = 'bi-check-circle-fill text-dm-olive';
    if (type === 'warning') iconClass = 'bi-exclamation-triangle-fill text-dm-butter';
    if (type === 'danger') iconClass = 'bi-x-circle-fill text-danger';

    toast.innerHTML = `
      <i class="bi ${iconClass} fs-5"></i>
      <div class="flex-grow-1" style="font-size: 0.88rem; font-weight: 500;">${message}</div>
      <button type="button" class="btn-close btn-close-white btn-sm" aria-label="Fermer"></button>
    `;

    toast.querySelector('.btn-close').addEventListener('click', () => toast.remove());
    container.appendChild(toast);

    if (this.soundEnabled && (type === 'success' || type === 'info' || type === 'warning')) {
      this.playChime();
    }

    setTimeout(() => {
      toast.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
      toast.style.opacity = '0';
      toast.style.transform = 'translateY(10px)';
      setTimeout(() => toast.remove(), 400);
    }, 4500);
  },

  // Synthèse d'un son de cloche de restaurant très doux via Web Audio API
  setupAudio() {
    const unlockAudio = () => {
      try {
        const AudioContext = window.AudioContext || window.webkitAudioContext;
        if (AudioContext && !this.audioCtx) {
          this.audioCtx = new AudioContext();
        }
        if (this.audioCtx && this.audioCtx.state === 'suspended') {
          this.audioCtx.resume();
        }
      } catch (e) {}
      document.removeEventListener('click', unlockAudio);
      document.removeEventListener('touchstart', unlockAudio);
    };
    document.addEventListener('click', unlockAudio);
    document.addEventListener('touchstart', unlockAudio);
  },

  playChime() {
    try {
      const AudioContext = window.AudioContext || window.webkitAudioContext;
      if (!AudioContext) return;
      if (!this.audioCtx) this.audioCtx = new AudioContext();
      if (this.audioCtx.state === 'suspended') {
        this.audioCtx.resume();
      }

      const ctx = this.audioCtx;
      const now = ctx.currentTime;

      // Sonnerie signature iPhone "Note" : 3 notes cristallines en cloche de verre (E6 -> G#6 -> C7)
      const notes = [
        { freq: 1318.5, time: 0.00, dur: 0.38 }, // E6
        { freq: 1661.2, time: 0.09, dur: 0.38 }, // G#6
        { freq: 2093.0, time: 0.18, dur: 0.58 }  // C7
      ];

      notes.forEach(n => {
        const osc = ctx.createOscillator();
        const oscHarmonic = ctx.createOscillator();
        const gain = ctx.createGain();

        osc.type = 'sine';
        osc.frequency.setValueAtTime(n.freq, now + n.time);

        oscHarmonic.type = 'triangle';
        oscHarmonic.frequency.setValueAtTime(n.freq * 2, now + n.time);

        const startTime = now + n.time;
        const endTime = startTime + n.dur;

        gain.gain.setValueAtTime(0.001, startTime);
        gain.gain.linearRampToValueAtTime(0.18, startTime + 0.015);
        gain.gain.exponentialRampToValueAtTime(0.0001, endTime);

        osc.connect(gain);
        oscHarmonic.connect(gain);
        gain.connect(ctx.destination);

        osc.start(startTime);
        oscHarmonic.start(startTime);
        osc.stop(endTime);
        oscHarmonic.stop(endTime);
      });
    } catch (e) {
      // Audio silencieux si non disponible
    }
  },

  // Cloche de notification dans la barre de navigation
  setupNotificationsBell() {
    const navbar = document.querySelector('.dm-navbar .container-fluid');
    if (!navbar) return;

    // Cherche le conteneur droit d'actions
    let actionsContainer = navbar.querySelector('.d-flex.align-items-center:last-child');
    if (!actionsContainer) return;

    // Vérifie si déjà injecté
    if (document.getElementById('dmNotifDropdownWrap')) return;

    const notifWrap = document.createElement('div');
    notifWrap.className = 'dropdown position-relative';
    notifWrap.id = 'dmNotifDropdownWrap';

    notifWrap.innerHTML = `
      <button class="dm-btn dm-btn-secondary dm-btn-sm position-relative px-2" type="button" id="dmNotifBellBtn" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
        <i class="bi bi-bell-fill fs-6" style="color: var(--dm-primary);"></i>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="dmNotifCountBadge" style="display: none; font-size: 0.65rem;">
          0
        </span>
      </button>

      <div class="dropdown-menu dropdown-menu-end shadow-lg p-0 dm-notif-menu" aria-labelledby="dmNotifBellBtn" style="width: 320px; max-width: 90vw; border-radius: var(--dm-radius-md); border: 1px solid var(--dm-border-color); background: var(--dm-bg-surface-warm);">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-white" style="border-radius: var(--dm-radius-md) var(--dm-radius-md) 0 0;">
          <div class="d-flex align-items-center gap-2">
            <i class="bi bi-bell-fill text-dm-primary"></i>
            <span class="fw-bold" style="font-size: 0.90rem;">Notifications</span>
          </div>
          <button class="btn btn-link btn-sm text-decoration-none p-0" id="dmMarkAllReadBtn" style="font-size: 0.75rem; color: var(--dm-text-muted);">
            Tout marquer lu
          </button>
        </div>

        <div id="dmNotifListContainer" style="max-height: 340px; overflow-y: auto;">
          <!-- Injecté dynamiquement -->
        </div>

        <div class="p-2 border-top text-center bg-white" style="border-radius: 0 0 var(--dm-radius-md) var(--dm-radius-md);">
          <div class="d-flex align-items-center justify-content-between px-2">
            <span class="small text-muted" style="font-size: 0.72rem;">Son d'alerte</span>
            <button class="btn btn-sm btn-light border py-0 px-2" id="dmToggleAppSoundBtn" style="font-size: 0.72rem;">
              <i class="bi ${this.soundEnabled ? 'bi-volume-up-fill text-success' : 'bi-volume-mute-fill text-muted'} me-1"></i>
              <span id="dmAppSoundLabel">${this.soundEnabled ? 'Activé' : 'Coupé'}</span>
            </button>
          </div>
        </div>
      </div>
    `;

    // Insère avant le profil
    actionsContainer.prepend(notifWrap);

    // Toggle son
    document.getElementById('dmToggleAppSoundBtn').addEventListener('click', (e) => {
      e.stopPropagation();
      this.soundEnabled = !this.soundEnabled;
      const icon = document.querySelector('#dmToggleAppSoundBtn i');
      const label = document.getElementById('dmAppSoundLabel');
      if (this.soundEnabled) {
        icon.className = 'bi bi-volume-up-fill text-success me-1';
        label.textContent = 'Activé';
        this.playChime();
        this.showToast('Son des notifications activé.', 'info');
      } else {
        icon.className = 'bi bi-volume-mute-fill text-muted me-1';
        label.textContent = 'Coupé';
      }
    });

    // Marquer tout comme lu
    document.getElementById('dmMarkAllReadBtn').addEventListener('click', (e) => {
      e.stopPropagation();
      if (window.dmStore && typeof window.dmStore.markAllNotificationsRead === 'function') {
        const currentRole = window.dmStore.getCurrentRole ? window.dmStore.getCurrentRole() : null;
        window.dmStore.markAllNotificationsRead(currentRole);
      }
      this.renderNotificationList();
    });

    // Initialise la liste
    this.renderNotificationList();
  },

  renderNotificationList() {
    const container = document.getElementById('dmNotifListContainer');
    const badge = document.getElementById('dmNotifCountBadge');
    if (!container) return;

    let notifs = [];
    if (window.dmStore && typeof window.dmStore.getNotifications === 'function') {
      const currentRole = window.dmStore.getCurrentRole ? window.dmStore.getCurrentRole() : null;
      notifs = window.dmStore.getNotifications(currentRole) || [];
    }
    const unreadCount = notifs.filter(n => !n.read).length;

    if (badge) {
      badge.textContent = unreadCount;
      badge.style.display = unreadCount > 0 ? 'inline-block' : 'none';
    }

    if (notifs.length === 0) {
      container.innerHTML = `
        <div class="text-center py-4 px-3 text-muted">
          <i class="bi bi-bell-slash fs-4 d-block mb-1 opacity-50"></i>
          <span style="font-size: 0.82rem;">Aucune notification pour le moment</span>
        </div>
      `;
      return;
    }

    container.innerHTML = notifs.map(n => {
      let icon = 'bi-info-circle text-primary';
      if (n.type === 'ready') icon = 'bi-bell-fill text-dm-olive';
      if (n.type === 'order') icon = 'bi-fire text-dm-primary';
      if (n.type === 'bill') icon = 'bi-receipt text-dm-butter';
      if (n.type === 'payment') icon = 'bi-check2-circle text-success';
      if (n.type === 'warning') icon = 'bi-exclamation-triangle-fill text-warning';

      return `
        <a href="${n.link}" class="d-block p-2 px-3 border-bottom text-decoration-none dm-notif-item ${!n.read ? 'bg-white fw-semibold' : 'text-muted'}" data-notif-id="${n.id}" style="font-size: 0.82rem;">
          <div class="d-flex align-items-start gap-2">
            <i class="bi ${icon} mt-1"></i>
            <div class="flex-grow-1" style="min-width: 0;">
              <div class="d-flex justify-content-between align-items-center">
                <span class="text-dark">${n.title}</span>
                <span class="small text-muted" style="font-size: 0.70rem;">${DineManagerApp.timeAgo(n.createdAt)}</span>
              </div>
              <p class="mb-0 text-secondary text-truncate" style="font-size: 0.78rem;">${n.message}</p>
            </div>
            ${!n.read ? '<span class="dm-unread-dot" style="width: 7px; height: 7px; border-radius: 50%; background: var(--dm-primary); margin-top: 6px;"></span>' : ''}
          </div>
        </a>
      `;
    }).join('');

    // Marquer lu au clic
    container.querySelectorAll('.dm-notif-item').forEach(el => {
      el.addEventListener('click', (e) => {
        const id = el.getAttribute('data-notif-id');
        if (window.dmStore && typeof window.dmStore.markNotificationRead === 'function') {
          window.dmStore.markNotificationRead(id);
        }
      });
    });
  },

  setupEventListeners() {
    // Écoute les mises à jour du store
    window.addEventListener('dm:store:updated', () => {
      this.updateBadges();
      this.renderNotificationList();
    });

    // Écoute les nouvelles notifications
    window.addEventListener('dm:notification:new', (e) => {
      const notif = e.detail;
      const currentRole = window.dmStore && window.dmStore.getCurrentRole ? window.dmStore.getCurrentRole() : null;
      if (notif.targetRole === currentRole || notif.targetRole === 'all') {
        this.showToast(`<strong>${notif.title}</strong><br>${notif.message}`, notif.type === 'ready' ? 'success' : 'info');
      }
      this.updateBadges();
      this.renderNotificationList();
    });
  },

  updateBadges() {
    if (!window.dmStore || typeof window.dmStore.getOrders !== 'function') return;
    const orders = window.dmStore.getOrders() || [];
    const readyOrders = orders.filter(o => o.status === 'prete');
    const prepOrders = orders.filter(o => o.status === 'en_preparation' || o.status === 'en_attente');
    const billOrders = orders.filter(o => (o.sentToCashier || o.status === 'servie') && !o.isPaid);

    // Badges dans la navbar
    const badgeReady = document.getElementById('dmNavBadgeReady');
    if (badgeReady) {
      badgeReady.textContent = readyOrders.length;
      badgeReady.style.display = readyOrders.length > 0 ? 'inline-block' : 'none';
    }

    const badgeKitchen = document.getElementById('dmNavBadgeKitchen');
    if (badgeKitchen) {
      badgeKitchen.textContent = prepOrders.length;
      badgeKitchen.style.display = prepOrders.length > 0 ? 'inline-block' : 'none';
    }

    const badgeCashier = document.getElementById('dmNavBadgeCashier');
    if (badgeCashier) {
      badgeCashier.textContent = billOrders.length;
      badgeCashier.style.display = billOrders.length > 0 ? 'inline-block' : 'none';
    }
  },

  // Disparition douce au scroll vers le bas, réapparition au scroll vers le haut
  setupNavbarScroll() {
    let lastScrollTop = 0;
    const navbar = document.querySelector('.dm-navbar');
    if (!navbar) return;

    window.addEventListener('scroll', () => {
      const currentScroll = window.pageYOffset || document.documentElement.scrollTop;
      
      // En haut de la page : toujours visible
      if (currentScroll <= 15) {
        navbar.classList.remove('nav-hidden');
      } else if (currentScroll > lastScrollTop && currentScroll > 60) {
        // Défilement vers le bas : la barre remonte pour libérer la vue
        navbar.classList.add('nav-hidden');
      } else if (currentScroll < lastScrollTop) {
        // Défilement vers le haut : la barre réapparaît immédiatement
        navbar.classList.remove('nav-hidden');
      }
      
      lastScrollTop = currentScroll <= 0 ? 0 : currentScroll;
    }, { passive: true });
  }
};

$(document).ready(() => {
  DineManagerApp.init();
});
