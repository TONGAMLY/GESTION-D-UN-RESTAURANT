/**
 * DINEMANAGER — SERVICE D'ACCÈS AUX API PHP & PERSISTANCE MYSQL
 * Architecture 100% connectée : source de vérité unique = Base de Données MySQL.
 * Données en temps réel, aucune donnée fictive en dur.
 */

class DineManagerStore {
  constructor() {
    this.tables = [];
    this.dishes = [];
    this.categories = [];
    this.orders = [];
    this.users = [];
    this.notifications = [];
    this.isInitialized = false;
    this.initPromise = null;
    
    // Auto-initialisation au chargement
    if (typeof window !== 'undefined') {
      this.init();
    }
  }

  static isPublicPage() {
    const path = ((typeof window !== 'undefined' && window.location.pathname) || '').toLowerCase();
    return /(^|\/)(login|index)(\.php)?\/?$/.test(path) || /\/$/.test(path);
  }

  /**
   * Initialise et synchronise toutes les données depuis les API PHP MySQL
   */
  async init() {
    if (this.initPromise) return this.initPromise;

    // Pages publiques (connexion / accueil) : pas de session, donc rien à synchroniser
    if (DineManagerStore.isPublicPage()) {
      this.isInitialized = true;
      this.initPromise = Promise.resolve(this);
      return this.initPromise;
    }

    this.initPromise = (async () => {
      try {
        const curUser = (typeof window !== 'undefined' && window.dmCurrentUser) ? window.dmCurrentUser : null;
        const canFetchUsers = curUser ? (curUser.role === 'gerant') : /gestion-users|gerant/.test((typeof window !== 'undefined' && window.location.pathname) || '');
        const tasks = [
          this.fetchTables(),
          this.fetchDishes(),
          this.fetchOrders(),
          this.fetchNotifications()
        ];
        if (canFetchUsers) {
          tasks.push(this.fetchUsers());
        }
        await Promise.allSettled(tasks);
        this.isInitialized = true;
        this.emitChange('dm_init');
      } catch (err) {
        console.warn('[DineManagerStore] Initialisation partielle :', err);
      }
      return this;
    })();

    return this.initPromise;
  }

  /**
   * Émission d'événement de mise à jour pour réactivité de l'UI
   */
  emitChange(key = 'dm_updated') {
    if (typeof window !== 'undefined') {
      window.dispatchEvent(new CustomEvent('dm:store:updated', { detail: { key: key } }));
    }
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // 1. AUTHENTIFICATION & RÔLES
  // ═══════════════════════════════════════════════════════════════════════════
  getCurrentRole() {
    if (window.dmCurrentUser && window.dmCurrentUser.role) {
      return window.dmCurrentUser.role;
    }
    return sessionStorage.getItem('dm_current_role') || 'gerant';
  }

  setCurrentRole(role) {
    if (role) {
      sessionStorage.setItem('dm_current_role', role);
    }
  }

  getAuthUser() {
    if (window.dmCurrentUser) {
      return window.dmCurrentUser;
    }
    try {
      const stored = sessionStorage.getItem('dm_auth_user');
      return stored ? JSON.parse(stored) : null;
    } catch (e) {
      return null;
    }
  }

  setAuthUser(user) {
    if (user) {
      window.dmCurrentUser = user;
      try {
        sessionStorage.setItem('dm_auth_user', JSON.stringify(user));
        if (user.role) {
          sessionStorage.setItem('dm_current_role', user.role);
        }
      } catch (e) {}
    }
  }

  logout() {
    window.location.href = 'logout';
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // 2. TABLES & PLAN DE SALLE
  // ═══════════════════════════════════════════════════════════════════════════
  async fetchTables() {
    try {
      const resp = await fetch('api/tables.php', { headers: { 'Accept': 'application/json' } });
      const data = await resp.json();
      if (data.success && Array.isArray(data.tables)) {
        this.tables = data.tables;
        return this.tables;
      }
    } catch (e) {
      console.error('[DineManagerStore] Erreur fetchTables :', e);
    }
    return this.tables;
  }

  getTables() {
    return this.tables;
  }

  getTable(id) {
    return this.tables.find(t => t.id === id || String(t.number) === String(id) || t.dbId === Number(id)) || null;
  }

  async saveTable(tableData) {
    try {
      const resp = await fetch('api/tables.php?action=save', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(tableData)
      });
      const res = await resp.json();
      if (res.success) {
        await this.fetchTables();
        this.emitChange('dm_tables');
        return res;
      }
      throw new Error(res.error || 'Erreur lors de l\'enregistrement de la table.');
    } catch (e) {
      console.error('[DineManagerStore] Erreur saveTable :', e);
      throw e;
    }
  }

  async deleteTable(tableId) {
    try {
      const resp = await fetch('api/tables.php?action=delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ id: tableId })
      });
      const res = await resp.json();
      if (res.success) {
        await this.fetchTables();
        this.emitChange('dm_tables');
        return res;
      }
      throw new Error(res.error || 'Erreur lors de la suppression de la table.');
    } catch (e) {
      console.error('[DineManagerStore] Erreur deleteTable :', e);
      throw e;
    }
  }

  async updateTableStatus(tableCode, status) {
    try {
      const resp = await fetch('api/tables.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ table_code: tableCode, status: status })
      });
      const res = await resp.json();
      if (res.success) {
        const tbl = this.getTable(tableCode);
        if (tbl) tbl.status = status;
        this.emitChange('dm_tables');
        return res;
      }
    } catch (e) {
      console.error('[DineManagerStore] Erreur updateTableStatus :', e);
    }
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // 3. MENU & PLATS
  // ═══════════════════════════════════════════════════════════════════════════
  async fetchDishes(catId = null, query = '') {
    try {
      let url = 'api/dishes.php?';
      if (catId && catId !== 'cat-all') url += 'category=' + encodeURIComponent(catId) + '&';
      if (query) url += 'q=' + encodeURIComponent(query) + '&';

      const resp = await fetch(url, { headers: { 'Accept': 'application/json' } });
      const data = await resp.json();
      // L'API renvoie { success, categories, dishes } (anciennement imbriqué dans data)
      const payload = (data && data.data && data.data.dishes) ? data.data : data;
      if (data && data.success && payload) {
        this.dishes = payload.dishes || [];
        this.categories = payload.categories || [];
        return { dishes: this.dishes, categories: this.categories };
      }
    } catch (e) {
      console.error('[DineManagerStore] Erreur fetchDishes :', e);
    }
    return { dishes: this.dishes, categories: this.categories };
  }

  getCategories() {
    return this.categories;
  }

  getDishes(catId = null, query = '') {
    let filtered = this.dishes;
    if (catId && catId !== 'cat-all') {
      filtered = filtered.filter(d => d.category === catId || d.categoryCode === catId);
    }
    if (query) {
      const q = query.toLowerCase();
      filtered = filtered.filter(d => 
        (d.name || '').toLowerCase().includes(q) || 
        (d.desc || '').toLowerCase().includes(q) || 
        (d.origin || '').toLowerCase().includes(q)
      );
    }
    return filtered;
  }

  getDish(id) {
    return this.dishes.find(d => d.id === id || d.dbId === Number(id)) || null;
  }

  async saveDish(dishData) {
    try {
      const resp = await fetch('api/dishes.php?action=save', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(dishData)
      });
      const res = await resp.json();
      if (res.success) {
        await this.fetchDishes();
        this.emitChange('dm_dishes');
        return res;
      }
      throw new Error(res.error || 'Erreur lors de l\'enregistrement du plat.');
    } catch (e) {
      console.error('[DineManagerStore] Erreur saveDish :', e);
      throw e;
    }
  }

  async deleteDish(dishId) {
    try {
      const resp = await fetch('api/dishes.php?action=delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ dish_id: dishId })
      });
      const res = await resp.json();
      if (res.success) {
        await this.fetchDishes();
        this.emitChange('dm_dishes');
        return res;
      }
      throw new Error(res.error || 'Erreur lors de la suppression du plat.');
    } catch (e) {
      console.error('[DineManagerStore] Erreur deleteDish :', e);
      throw e;
    }
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // 4. COMMANDES & CYCLE DE VIE
  // ═══════════════════════════════════════════════════════════════════════════
  async fetchOrders(status = 'all', table = null, scope = null) {
    try {
      let url = 'api/orders.php?';
      if (status) url += 'status=' + encodeURIComponent(status) + '&';
      if (table) url += 'table=' + encodeURIComponent(table) + '&';
      if (scope) url += 'scope=' + encodeURIComponent(scope) + '&';

      url += '_=' + Date.now();   // empêche tout cache (navigateur ou hébergeur)
      const resp = await fetch(url, { cache: 'no-store', headers: { 'Accept': 'application/json' } });
      if (resp.status === 401) { if (!DineManagerStore.isPublicPage()) window.location.href = (window.DM_BASE_URL || '/') + 'login'; return this.orders; }
      const data = await resp.json();
      if (data.success && Array.isArray(data.orders)) {
        this.orders = data.orders;
        return this.orders;
      }
    } catch (e) {
      console.error('[DineManagerStore] Erreur fetchOrders :', e);
    }
    return this.orders;
  }

  getOrders() {
    return this.orders;
  }

  getOrder(orderId) {
    return this.orders.find(o => o.id === orderId || o.dbId === Number(orderId) || o.orderNumber === orderId) || null;
  }

  getOrderByTable(tableIdOrNum) {
    return this.orders.find(o => 
      !o.isPaid && o.status !== 'annulee' && 
      (o.tableId === tableIdOrNum || String(o.tableNumber) === String(tableIdOrNum))
    ) || null;
  }

  async createOrder(orderData) {
    try {
      const resp = await fetch('api/orders.php?action=create', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(orderData)
      });
      const res = await resp.json();
      if (res.success) {
        await Promise.all([this.fetchOrders(), this.fetchTables()]);
        this.emitChange('dm_orders');
        return res;
      }
      throw new Error(res.error || 'Erreur lors de la création de la commande.');
    } catch (e) {
      console.error('[DineManagerStore] Erreur createOrder :', e);
      throw e;
    }
  }

  async updateOrderItems(orderId, items, subtotal, total) {
    try {
      const resp = await fetch('api/orders.php?action=update_items', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ orderId: orderId, items: items, subtotal: subtotal, total: total })
      });
      const res = await resp.json();
      if (res.success) {
        await this.fetchOrders();
        this.emitChange('dm_orders');
        return res;
      }
      throw new Error(res.error || 'Erreur lors de la modification des plats.');
    } catch (e) {
      console.error('[DineManagerStore] Erreur updateOrderItems :', e);
      throw e;
    }
  }

  async updateOrderStatus(orderId, newStatus, extraData = {}) {
    try {
      const resp = await fetch('api/orders.php?action=update_status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ orderId: orderId, status: newStatus, ...extraData })
      });
      const res = await resp.json();
      if (res.success) {
        await Promise.all([this.fetchOrders(), this.fetchTables()]);
        this.emitChange('dm_orders');
        return res;
      }
      throw new Error(res.error || 'Erreur lors du changement de statut.');
    } catch (e) {
      console.error('[DineManagerStore] Erreur updateOrderStatus :', e);
      throw e;
    }
  }

  async sendOrderToCashier(orderId) {
    try {
      const resp = await fetch('api/orders.php?action=send_to_cashier', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ orderId: orderId })
      });
      const res = await resp.json();
      if (res.success) {
        await this.fetchOrders();
        this.emitChange('dm_orders');
        return res;
      }
      throw new Error(res.error || 'Erreur lors de la transmission en caisse.');
    } catch (e) {
      console.error('[DineManagerStore] Erreur sendOrderToCashier :', e);
      throw e;
    }
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // 5. CAISSE & ENCAISSEMENT
  // ═══════════════════════════════════════════════════════════════════════════
  async getPendingCashierOrders() {
    try {
      const resp = await fetch('api/cashier.php', { headers: { 'Accept': 'application/json' } });
      const data = await resp.json();
      if (data.success && Array.isArray(data.pending_orders)) {
        return data.pending_orders;
      }
    } catch (e) {
      console.error('[DineManagerStore] Erreur getPendingCashierOrders :', e);
    }
    return this.orders.filter(o => (o.sentToCashier || o.status === 'servie') && !o.isPaid);
  }

  async processPayment(paymentData) {
    try {
      const resp = await fetch('api/cashier.php?action=process_payment', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(paymentData)
      });
      const res = await resp.json();
      if (res.success) {
        await Promise.all([this.fetchOrders(), this.fetchTables()]);
        this.emitChange('dm_caisse');
        return res;
      }
      throw new Error(res.error || 'Erreur lors de l\'encaissement.');
    } catch (e) {
      console.error('[DineManagerStore] Erreur processPayment :', e);
      throw e;
    }
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // 6. UTILISATEURS DU PERSONNEL
  // ═══════════════════════════════════════════════════════════════════════════
  async fetchUsers() {
    try {
      const resp = await fetch('api/users.php', { headers: { 'Accept': 'application/json' } });
      if (resp.status === 401 || resp.status === 403) {
        return this.users;
      }
      const data = await resp.json();
      if (data.success && Array.isArray(data.users)) {
        this.users = data.users;
        return this.users;
      }
    } catch (e) {
      console.error('[DineManagerStore] Erreur fetchUsers :', e);
    }
    return this.users;
  }

  getUsers() {
    return this.users;
  }

  async saveUser(userData) {
    try {
      const resp = await fetch('api/users.php?action=save', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(userData)
      });
      const res = await resp.json();
      if (res.success) {
        await this.fetchUsers();
        this.emitChange('dm_users');
        return res;
      }
      throw new Error(res.error || 'Erreur lors de l\'enregistrement de l\'utilisateur.');
    } catch (e) {
      console.error('[DineManagerStore] Erreur saveUser :', e);
      throw e;
    }
  }

  async toggleUserActive(userId) {
    try {
      const resp = await fetch('api/users.php?action=toggle_active', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ id: userId })
      });
      const res = await resp.json();
      if (res.success) {
        await this.fetchUsers();
        this.emitChange('dm_users');
        return res;
      }
      throw new Error(res.error || 'Erreur lors du changement de statut du compte.');
    } catch (e) {
      console.error('[DineManagerStore] Erreur toggleUserActive :', e);
      throw e;
    }
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // 7. NOTIFICATIONS TEMPS RÉEL
  // ═══════════════════════════════════════════════════════════════════════════
  async fetchNotifications(role = null) {
    try {
      const targetRole = role || this.getCurrentRole() || 'all';
      const resp = await fetch(`api/notifications.php?role=${encodeURIComponent(targetRole)}`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await resp.json();
      if (data.success && Array.isArray(data.notifications)) {
        this.notifications = data.notifications;
        return this.notifications;
      }
    } catch (e) {
      console.error('[DineManagerStore] Erreur fetchNotifications :', e);
    }
    return this.notifications;
  }

  getNotifications(role = null) {
    if (!role || role === 'all') return this.notifications;
    return this.notifications.filter(n => n.targetRole === role || n.targetRole === 'all');
  }

  async markNotificationRead(notifId) {
    try {
      await fetch('api/notifications.php?action=mark_read', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ id: notifId })
      });
      const n = this.notifications.find(x => x.id === notifId);
      if (n) n.read = true;
      this.emitChange('dm_notifs');
    } catch (e) {}
  }

  async markAllNotificationsRead(role = null) {
    try {
      const targetRole = role || this.getCurrentRole() || 'all';
      await fetch('api/notifications.php?action=mark_all_read', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ role: targetRole })
      });
      this.notifications.forEach(n => n.read = true);
      this.emitChange('dm_notifs');
    } catch (e) {}
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // 8. STATISTIQUES & RAPPORTS
  // ═══════════════════════════════════════════════════════════════════════════
  async fetchStats(period = 'today') {
    try {
      const resp = await fetch(`api/stats.php?period=${encodeURIComponent(period)}`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await resp.json();
      if (data.success) {
        return data;
      }
    } catch (e) {
      console.error('[DineManagerStore] Erreur fetchStats :', e);
    }
    return {
      totalRevenue: 0,
      totalOrders: 0,
      avgTicket: 0,
      totalTables: this.tables.length,
      occupiedTables: this.tables.filter(t => t.status !== 'free').length,
      occupancyRate: 0,
      labelSuffix: 'd\'aujourd\'hui',
      paymentSplit: { especes: 0, mobile_money: 0, carte: 0 },
      topDishes: [],
      timeline: { labels: [], revenues: [], orders: [] }
    };
  }

  getStats(period = 'today') {
    // Fournit une structure synchrone par défaut en attendant la réponse de l'API
    return {
      totalRevenue: 0,
      totalOrders: 0,
      avgTicket: 0,
      totalTables: this.tables.length,
      occupiedTables: this.tables.filter(t => t.status !== 'free').length,
      occupancyRate: this.tables.length > 0 ? Math.round((this.tables.filter(t => t.status !== 'free').length / this.tables.length) * 100) : 0,
      labelSuffix: period === 'today' ? "d'aujourd'hui" : (period === '7d' ? 'des 7 derniers jours' : 'des 30 derniers jours'),
      paymentSplit: { especes: 0, mobile_money: 0, carte: 0 },
      topDishes: []
    };
  }
}

// Instance globale singleton
window.dmStore = new DineManagerStore();
