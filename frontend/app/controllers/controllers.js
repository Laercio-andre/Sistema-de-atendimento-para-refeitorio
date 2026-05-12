// ============================================================
//  frontend/app/controllers/controllers.js
// ============================================================

// ── LoginCtrl ────────────────────────────────────────────────
angular.module('refeitorio').controller('LoginCtrl',
['$scope', '$location', 'AuthService', 'ThemeService',
function($scope, $location, AuthService, ThemeService) {
    ThemeService.init();
    if (AuthService.isLoggedIn()) $location.path('/dashboard');

    $scope.credentials = {};
    $scope.loading = false;
    $scope.error   = '';

    $scope.login = function() {
        $scope.loading = true;
        $scope.error   = '';
        AuthService.login($scope.credentials.email, $scope.credentials.password)
            .then(function(data) {
                $location.path('/dashboard');
            })
            .catch(function(err) {
                $scope.error = err.data?.error || 'Erro ao entrar.';
            })
            .finally(function() { $scope.loading = false; });
    };
}]);

// ── RegisterCtrl ─────────────────────────────────────────────
angular.module('refeitorio').controller('RegisterCtrl',
['$scope', '$location', 'AuthService',
function($scope, $location, AuthService) {
    $scope.user    = {};
    $scope.loading = false;
    $scope.error   = '';
    $scope.success = '';

    $scope.register = function() {
        if ($scope.user.password !== $scope.user.confirm_password) {
            $scope.error = 'As senhas não coincidem.'; return;
        }
        $scope.loading = true;
        AuthService.register($scope.user)
            .then(function() {
                $scope.success = 'Conta criada! Pode agora fazer login.';
                $scope.user    = {};
            })
            .catch(function(err) {
                $scope.error = err.data?.error || 'Erro no registo.';
            })
            .finally(function() { $scope.loading = false; });
    };
}]);

// ── ForgotCtrl ───────────────────────────────────────────────
angular.module('refeitorio').controller('ForgotCtrl',
['$scope', 'AuthService',
function($scope, AuthService) {
    $scope.email   = '';
    $scope.loading = false;
    $scope.success = '';
    $scope.error   = '';

    $scope.send = function() {
        $scope.loading = true;
        AuthService.forgotPassword($scope.email)
            .then(function(res) { $scope.success = res.data.message; })
            .catch(function()   { $scope.error   = 'Erro. Tente novamente.'; })
            .finally(function() { $scope.loading = false; });
    };
}]);

// ── ResetCtrl ────────────────────────────────────────────────
angular.module('refeitorio').controller('ResetCtrl',
['$scope', '$location', 'AuthService',
function($scope, $location, AuthService) {
    $scope.data    = { token: $location.search().token || '' };
    $scope.loading = false;
    $scope.success = '';
    $scope.error   = '';

    $scope.reset = function() {
        $scope.loading = true;
        AuthService.resetPassword($scope.data)
            .then(function(res) {
                $scope.success = res.data.message;
                setTimeout(() => $location.path('/login'), 2000);
            })
            .catch(function(err) { $scope.error = err.data?.error || 'Erro.'; })
            .finally(function()  { $scope.loading = false; });
    };
}]);

// ── DashboardCtrl ────────────────────────────────────────────
angular.module('refeitorio').controller('DashboardCtrl',
['$scope', '$location', 'AuthService', 'ApiService', 'ThemeService', 'LangService',
function($scope, $location, AuthService, ApiService, ThemeService, LangService) {
    ThemeService.init();
    $scope.user   = AuthService.getUser();
    $scope.queues = [];
    $scope.today  = new Date().toISOString().slice(0, 10);
    $scope.daily  = null;

    function load() {
        ApiService.getQueues().then(function(res) { $scope.queues = res.data.data; });
        ApiService.getDaily($scope.today).then(function(res) { $scope.daily = res.data.data; });
    }
    load();

    $scope.logout         = () => AuthService.logout();
    $scope.toggleTheme    = () => ThemeService.toggle();
    $scope.toggleLang     = () => LangService.toggle();
    $scope.goAdmin        = () => $location.path('/admin/users');
    $scope.goOperator     = () => $location.path('/operator/queues');
    $scope.canAdmin       = () => AuthService.hasRole(['admin']);
    $scope.canOperate     = () => AuthService.hasRole(['admin','operator','cashier']);
}]);

// ── UsersCtrl (admin) ─────────────────────────────────────────
angular.module('refeitorio').controller('UsersCtrl',
['$scope', 'ApiService',
function($scope, ApiService) {
    $scope.users   = [];
    $scope.total   = 0;
    $scope.page    = 1;
    $scope.search  = '';
    $scope.roles   = ['admin','operator','cashier','user'];
    $scope.editing = null;
    $scope.form    = {};
    $scope.error   = '';

    function load() {
        ApiService.getUsers({ page: $scope.page, search: $scope.search, per_page: 15 })
            .then(function(res) {
                $scope.users = res.data.data;
                $scope.total = res.data.pagination.total;
            });
    }
    load();

    $scope.doSearch = function() { $scope.page = 1; load(); };

    $scope.openCreate = function() {
        $scope.editing = false;
        $scope.form    = {};
        $scope.error   = '';
    };

    $scope.openEdit = function(u) {
        $scope.editing = true;
        $scope.form    = angular.copy(u);
        $scope.form.password = '';
    };

    $scope.save = function() {
        const call = $scope.editing
            ? ApiService.updateUser($scope.form.id, $scope.form)
            : ApiService.createUser($scope.form);
        call.then(function() { load(); $scope.form = {}; })
            .catch(function(err) { $scope.error = err.data?.error || 'Erro.'; });
    };

    $scope.toggle = function(u) {
        ApiService.toggleUser(u.id).then(function() { load(); });
    };

    $scope.remove = function(u) {
        if (!confirm('Eliminar utilizador ' + u.name + '?')) return;
        ApiService.deleteUser(u.id).then(function() { load(); });
    };
}]);

// ── QueuesAdminCtrl ──────────────────────────────────────────
angular.module('refeitorio').controller('QueuesAdminCtrl',
['$scope', 'ApiService',
function($scope, ApiService) {
    $scope.queues = [];
    $scope.form   = {};
    $scope.error  = '';

    function load() {
        ApiService.getQueues().then(function(res) { $scope.queues = res.data.data; });
    }
    load();

    $scope.create = function() {
        ApiService.createQueue($scope.form)
            .then(function() { load(); $scope.form = {}; })
            .catch(function(err) { $scope.error = err.data?.error || 'Erro.'; });
    };

    $scope.setStatus = function(q, s) {
        ApiService.setQueueStatus(q.id, s).then(function() { load(); });
    };

    $scope.remove = function(q) {
        if (!confirm('Eliminar fila ' + q.name + '?')) return;
        ApiService.deleteQueue(q.id).then(function() { load(); });
    };
}]);

// ── OperatorCtrl ─────────────────────────────────────────────
angular.module('refeitorio').controller('OperatorCtrl',
['$scope', '$interval', 'ApiService', 'AuthService',
function($scope, $interval, ApiService, AuthService) {
    $scope.queues   = [];
    $scope.selected = null;
    $scope.current  = null;
    $scope.waiting  = 0;
    $scope.message  = '';
    $scope.priority = false;

    function load() {
        ApiService.getQueues().then(function(res) { $scope.queues = res.data.data; });
    }
    load();

    $scope.select = function(q) {
        $scope.selected = q;
        $scope.refresh();
    };

    $scope.refresh = function() {
        if (!$scope.selected) return;
        ApiService.getDisplay($scope.selected.id).then(function(res) {
            const d = res.data.data;
            $scope.current = d.current_ticket;
            $scope.waiting = d.waiting_count;
        });
    };

    $scope.issueTicket = function() {
        if (!$scope.selected) return;
        ApiService.issueTicket($scope.selected.id, $scope.priority ? 1 : 0)
            .then(function(res) {
                $scope.message = 'Senha emitida: ' + res.data.data.ticket;
                $scope.refresh();
                load();
            });
    };

    $scope.callNext = function() {
        if (!$scope.selected) return;
        ApiService.callNext($scope.selected.id)
            .then(function(res) {
                $scope.message = 'Chamada: ' + res.data.data.ticket;
                $scope.refresh();
            })
            .catch(function(err) { $scope.message = err.data?.error || 'Erro.'; });
    };

    const poller = $interval(function() { $scope.refresh(); }, 5000);
    $scope.$on('$destroy', function() { $interval.cancel(poller); });
}]);

// ── ReportsCtrl ──────────────────────────────────────────────
angular.module('refeitorio').controller('ReportsCtrl',
['$scope', 'ApiService',
function($scope, ApiService) {
    $scope.today  = new Date().toISOString().slice(0, 10);
    $scope.from   = $scope.today;
    $scope.to     = $scope.today;
    $scope.daily  = null;
    $scope.queues = [];

    ApiService.getQueues().then(function(res) { $scope.queues = res.data.data; });

    $scope.load = function() {
        ApiService.getDaily($scope.from).then(function(res) { $scope.daily = res.data.data; });
    };
    $scope.load();

    $scope.exportCsv = function() { ApiService.exportCsv($scope.from, $scope.to); };
    $scope.exportPdf = function() { ApiService.exportPdf($scope.from, $scope.to); };
}]);

// ── SettingsCtrl ─────────────────────────────────────────────
angular.module('refeitorio').controller('SettingsCtrl',
['$scope', 'ApiService',
function($scope, ApiService) {
    $scope.settings = {};
    $scope.success  = '';
    $scope.error    = '';

    ApiService.getSettings().then(function(res) { $scope.settings = res.data.data; });

    $scope.save = function() {
        ApiService.saveSettings($scope.settings)
            .then(function() { $scope.success = 'Guardado.'; })
            .catch(function() { $scope.error  = 'Erro ao guardar.'; });
    };
}]);

// ── DisplayCtrl ──────────────────────────────────────────────
angular.module('refeitorio').controller('DisplayCtrl',
['$scope', '$routeParams', '$interval', 'ApiService',
function($scope, $routeParams, $interval, ApiService) {
    $scope.queue   = null;
    $scope.current = null;
    $scope.waiting = 0;

    function refresh() {
        ApiService.getDisplay($routeParams.queueId).then(function(res) {
            const d = res.data.data;
            $scope.queue   = d.queue;
            $scope.current = d.current_ticket;
            $scope.waiting = d.waiting_count;
        });
    }
    refresh();

    const poller = $interval(refresh, 3000);
    $scope.$on('$destroy', function() { $interval.cancel(poller); });
}]);

// ── ProfileCtrl ──────────────────────────────────────────────
angular.module('refeitorio').controller('ProfileCtrl',
['$scope', 'ApiService', 'AuthService', 'ThemeService', 'LangService',
function($scope, ApiService, AuthService, ThemeService, LangService) {
    $scope.user    = AuthService.getUser();
    $scope.form    = { name: $scope.user.name, lang: $scope.user.lang, theme: $scope.user.theme };
    $scope.success = '';
    $scope.error   = '';

    $scope.save = function() {
        ApiService.updateProfile($scope.form)
            .then(function() {
                $scope.success = 'Perfil actualizado.';
                if ($scope.form.theme) ThemeService.set($scope.form.theme);
                if ($scope.form.lang)  LangService.set($scope.form.lang);
            })
            .catch(function(err) { $scope.error = err.data?.error || 'Erro.'; });
    };
}]);
