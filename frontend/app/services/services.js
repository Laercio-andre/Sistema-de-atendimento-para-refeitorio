// ============================================================
//  frontend/app/services/services.js
// ============================================================

// ── AuthService ──────────────────────────────────────────────
angular.module('refeitorio').service('AuthService',
['$http', '$location', 'API_URL',
function($http, $location, API_URL) {
    const KEY_TOKEN = 'rq_token';
    const KEY_USER  = 'rq_user';

    this.getToken = () => localStorage.getItem(KEY_TOKEN);
    this.getUser  = () => JSON.parse(localStorage.getItem(KEY_USER) || 'null');
    this.isLoggedIn = () => !!this.getToken();
    this.hasRole = (roles) => {
        const u = this.getUser();
        return u && roles.includes(u.role);
    };

    this.login = (email, password) =>
        $http.post(API_URL + '/auth/login', { email, password })
            .then(res => {
                localStorage.setItem(KEY_TOKEN, res.data.data.token);
                localStorage.setItem(KEY_USER,  JSON.stringify(res.data.data.user));
                return res.data.data;
            });

    this.logout = () =>
        $http.post(API_URL + '/auth/logout').finally(() => {
            localStorage.removeItem(KEY_TOKEN);
            localStorage.removeItem(KEY_USER);
            $location.path('/login');
        });

    this.register = (data) => $http.post(API_URL + '/auth/register', data);
    this.forgotPassword = (email) => $http.post(API_URL + '/auth/forgot-password', { email });
    this.resetPassword  = (data)  => $http.post(API_URL + '/auth/reset-password',  data);
    this.me = () => $http.get(API_URL + '/auth/me');
}]);

// ── ApiService ───────────────────────────────────────────────
angular.module('refeitorio').service('ApiService',
['$http', 'API_URL', 'AuthService',
function($http, API_URL, AuthService) {
    const headers = () => ({
        Authorization: 'Bearer ' + AuthService.getToken()
    });

    // Users
    this.getUsers    = (p) => $http.get(API_URL + '/users',   { headers: headers(), params: p });
    this.getUser     = (id) => $http.get(API_URL + '/users/' + id, { headers: headers() });
    this.createUser  = (d)  => $http.post(API_URL + '/users', d, { headers: headers() });
    this.updateUser  = (id, d) => $http.put(API_URL + '/users/' + id, d, { headers: headers() });
    this.deleteUser  = (id) => $http.delete(API_URL + '/users/' + id, { headers: headers() });
    this.toggleUser  = (id) => $http.put(API_URL + '/users/' + id + '/toggle', {}, { headers: headers() });
    this.updateProfile = (d) => $http.put(API_URL + '/profile', d, { headers: headers() });

    // Queues
    this.getQueues    = ()     => $http.get(API_URL + '/queues', { headers: headers() });
    this.createQueue  = (d)    => $http.post(API_URL + '/queues', d, { headers: headers() });
    this.setQueueStatus = (id, s) => $http.put(API_URL + '/queues/' + id + '/status', { status: s }, { headers: headers() });
    this.deleteQueue  = (id)   => $http.delete(API_URL + '/queues/' + id, { headers: headers() });

    // Tickets
    this.issueTicket  = (qid, priority) => $http.post(API_URL + '/queues/' + qid + '/ticket', { priority }, { headers: headers() });
    this.callNext     = (qid) => $http.post(API_URL + '/queues/' + qid + '/call', {}, { headers: headers() });
    this.serveTicket  = (tid) => $http.put(API_URL + '/tickets/' + tid + '/serve', {}, { headers: headers() });
    this.getDisplay   = (qid) => $http.get(API_URL + '/queues/' + qid + '/display');

    // Reports
    this.getDaily     = (date) => $http.get(API_URL + '/reports/daily', { headers: headers(), params: { date } });
    this.exportCsv    = (from, to, queueId) => {
        const token = AuthService.getToken();
        let url = `${API_URL}/reports/export/csv?from=${from}&to=${to}&token=${token}`;
        if (queueId) url += `&queue_id=${queueId}`;
        window.open(url, '_blank');
    };
    this.exportPdf    = (from, to) => {
        const token = AuthService.getToken();
        window.open(`${API_URL}/reports/export/pdf?from=${from}&to=${to}&token=${token}`, '_blank');
    };

    // Settings
    this.getSettings  = ()  => $http.get(API_URL + '/settings', { headers: headers() });
    this.saveSettings = (d) => $http.put(API_URL + '/settings', d, { headers: headers() });
}]);

// ── LangService ──────────────────────────────────────────────
angular.module('refeitorio').service('LangService',
['$rootScope', 'LANG_PT', 'LANG_EN',
function($rootScope, LANG_PT, LANG_EN) {
    const KEY = 'rq_lang';
    const MAP = { pt: LANG_PT, en: LANG_EN };

    this.init = () => {
        const saved = localStorage.getItem(KEY) || 'pt';
        this.set(saved);
    };

    this.set = (code) => {
        localStorage.setItem(KEY, code);
        $rootScope.lang   = MAP[code] || LANG_PT;
        $rootScope.langCode = code;
    };

    this.get     = () => localStorage.getItem(KEY) || 'pt';
    this.toggle  = () => this.set(this.get() === 'pt' ? 'en' : 'pt');
    this.available = () => ['pt','en'];
}]);

// ── ThemeService ─────────────────────────────────────────────
angular.module('refeitorio').service('ThemeService',
['$rootScope',
function($rootScope) {
    const KEY = 'rq_theme';

    this.init = () => {
        const saved = localStorage.getItem(KEY) || 'light';
        this.set(saved);
    };

    this.set = (theme) => {
        localStorage.setItem(KEY, theme);
        document.documentElement.setAttribute('data-theme', theme);
        $rootScope.currentTheme = theme;
    };

    this.get    = () => localStorage.getItem(KEY) || 'light';
    this.toggle = () => this.set(this.get() === 'light' ? 'dark' : 'light');
}]);
