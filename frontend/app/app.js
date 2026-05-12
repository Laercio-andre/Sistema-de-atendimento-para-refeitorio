// ============================================================
//  frontend/app/app.js  —  Módulo principal AngularJS
// ============================================================

angular.module('refeitorio', [
    'ngRoute',
    'refeitorio.lang.pt',
    'refeitorio.lang.en',
])

// ── Constantes ───────────────────────────────────────────────
.constant('API_URL', '/api')

// ── Configuração de rotas ─────────────────────────────────────
.config(['$routeProvider', '$locationProvider', function($routeProvider, $locationProvider) {
    $locationProvider.hashPrefix('!');

    $routeProvider
        // Auth
        .when('/login',           { templateUrl: 'app/views/auth/login.html',    controller: 'LoginCtrl' })
        .when('/register',        { templateUrl: 'app/views/auth/register.html', controller: 'RegisterCtrl' })
        .when('/forgot-password', { templateUrl: 'app/views/auth/forgot.html',   controller: 'ForgotCtrl' })
        .when('/reset-password',  { templateUrl: 'app/views/auth/reset.html',    controller: 'ResetCtrl' })

        // Dashboard genérico
        .when('/dashboard',       { templateUrl: 'app/views/dashboard.html',     controller: 'DashboardCtrl',  resolve: { auth: authResolve } })

        // Admin
        .when('/admin/users',     { templateUrl: 'app/views/admin/users.html',   controller: 'UsersCtrl',      resolve: { auth: adminResolve } })
        .when('/admin/queues',    { templateUrl: 'app/views/admin/queues.html',  controller: 'QueuesAdminCtrl',resolve: { auth: adminResolve } })
        .when('/admin/reports',   { templateUrl: 'app/views/admin/reports.html', controller: 'ReportsCtrl',    resolve: { auth: adminResolve } })
        .when('/admin/settings',  { templateUrl: 'app/views/admin/settings.html',controller: 'SettingsCtrl',   resolve: { auth: adminResolve } })

        // Operador / Caixa
        .when('/operator/queues', { templateUrl: 'app/views/operator/queues.html', controller: 'OperatorCtrl', resolve: { auth: authResolve } })

        // Display público
        .when('/display/:queueId',{ templateUrl: 'app/views/display/display.html', controller: 'DisplayCtrl' })

        // Perfil
        .when('/profile',         { templateUrl: 'app/views/profile.html',       controller: 'ProfileCtrl',    resolve: { auth: authResolve } })

        .otherwise({ redirectTo: '/dashboard' });

    // ── Resolve helpers ─────────────────────────────────────
    function authResolve()  { return ['AuthService', '$location', function(A, $l) { if (!A.isLoggedIn()) $l.path('/login'); }]; }
    function adminResolve() { return ['AuthService', '$location', function(A, $l) {
        if (!A.isLoggedIn())         $l.path('/login');
        else if (!A.hasRole(['admin'])) $l.path('/dashboard');
    }]; }
}])

// ── Run: verifica token ao iniciar e redirige se necessário ──
.run(['$rootScope', '$location', 'AuthService', 'LangService',
function($rootScope, $location, AuthService, LangService) {
    LangService.init();

    $rootScope.$on('$routeChangeStart', function(e, next) {
        const openPaths = ['/login','/register','/forgot-password','/reset-password'];
        const path = $location.path();
        if (openPaths.includes(path)) return;
        if (next.templateUrl && next.templateUrl.includes('display')) return;
        if (!AuthService.isLoggedIn()) $location.path('/login');
    });
}]);
