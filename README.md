# 🍽 Sistema de Atendimento de Fila — Refeitório

Sistema completo de gestão de filas para refeitório, com autenticação, múltiplos roles, suporte a dois idiomas, modo claro/escuro e exportação de relatórios.

---

## 📋 Requisitos

| Componente | Versão mínima |
|---|---|
| PHP | 8.1+ |
| MySQL | 8.0+ (ou MariaDB 10.6+) |
| Apache | 2.4+ (com mod_rewrite) |
| Navegador | Qualquer moderno (Chrome, Firefox, Edge) |

---

## 🚀 Instalação rápida

### 1. Base de dados

```sql
-- No MySQL CLI ou phpMyAdmin:
SOURCE /caminho/para/database/schema.sql;
```

Credenciais padrão criadas:
- **E-mail:** `admin@refeitorio.local`
- **Senha:** `Admin@1234`
- **Role:** `admin`

> ⚠️ Altere a senha padrão imediatamente após o primeiro login.

---

### 2. Backend (PHP)

```bash
# Copiar e configurar variáveis de ambiente
cp .env.example .env
nano .env   # preencher DB_HOST, DB_USER, DB_PASS, JWT_SECRET, BASE_URL

# Configuração Apache — Virtual Host sugerido:
```

```apache
<VirtualHost *:80>
    ServerName refeitorio.local
    DocumentRoot /var/www/refeitorio/frontend

    # API backend
    Alias /api /var/www/refeitorio/backend
    <Directory /var/www/refeitorio/backend>
        AllowOverride All
        Require all granted
    </Directory>

    # Frontend SPA
    <Directory /var/www/refeitorio/frontend>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

> **Nota:** O frontend e o backend podem estar no mesmo servidor ou em servidores separados. Se separados, actualizar `API_URL` em `frontend/app/app.js`.

---

### 3. Frontend

Não requer compilação. Basta servir a pasta `frontend/` pelo Apache.

Para testar localmente com PHP embutido:
```bash
# Terminal 1 — Backend
cd backend
php -S localhost:8080

# Terminal 2 — Frontend
cd frontend
php -S localhost:3000

# Actualizar API_URL em frontend/app/app.js para:
# .constant('API_URL', 'http://localhost:8080/api')
```

---

## 🗂 Estrutura do projecto

```
refeitorio/
├── backend/
│   ├── index.php              ← Router principal
│   ├── .htaccess
│   ├── config/
│   │   └── database.php       ← Configuração BD + constantes
│   ├── middleware/
│   │   └── Auth.php           ← JWT + RBAC
│   ├── helpers/
│   │   └── helpers.php        ← Response, Validator, Mailer
│   └── api/
│       ├── auth/              ← register, login, logout, forgot, reset, me
│       ├── users/             ← CRUD + toggle + perfil + settings
│       ├── queue/             ← Filas, tickets, display
│       └── reports/           ← daily, export CSV/PDF
│
├── frontend/
│   ├── index.html             ← Entrada SPA AngularJS
│   ├── .htaccess
│   └── app/
│       ├── app.js             ← Módulo + rotas
│       ├── lang/
│       │   ├── pt.js          ← Português
│       │   └── en.js          ← English
│       ├── services/
│       │   └── services.js    ← AuthService, ApiService, LangService, ThemeService
│       ├── controllers/
│       │   └── controllers.js ← Todos os controllers
│       └── views/
│           ├── auth/          ← login, register, forgot, reset
│           ├── admin/         ← users, queues, reports, settings
│           ├── operator/      ← queues (operação)
│           ├── display/       ← visor público
│           ├── dashboard.html
│           └── profile.html
│
├── database/
│   └── schema.sql             ← Schema completo + dados iniciais
│
└── .env.example
```

---

## 👥 Roles e permissões

| Funcionalidade | Admin | Operator | Cashier | User |
|---|:---:|:---:|:---:|:---:|
| Dashboard | ✅ | ✅ | ✅ | ✅ |
| Emitir senha | ✅ | ✅ | ✅ | — |
| Chamar próximo | ✅ | ✅ | ✅ | — |
| Criar/gerir filas | ✅ | ✅ | — | — |
| Gerir utilizadores | ✅ | — | — | — |
| Ver relatórios | ✅ | ✅ | — | — |
| Exportar CSV/PDF | ✅ | ✅ | — | — |
| Configurações globais | ✅ | — | — | — |
| Visor público | ✅ | ✅ | ✅ | ✅ |

---

## 🌐 Endpoints da API

### Autenticação
| Método | Rota | Auth | Descrição |
|---|---|:---:|---|
| POST | `/api/auth/register` | — | Registar novo utilizador |
| POST | `/api/auth/login` | — | Login → retorna JWT |
| POST | `/api/auth/logout` | ✅ | Terminar sessão |
| POST | `/api/auth/forgot-password` | — | Solicitar reset de senha |
| POST | `/api/auth/reset-password` | — | Redefinir senha com token |
| GET  | `/api/auth/me` | ✅ | Dados do utilizador actual |

### Utilizadores
| Método | Rota | Role | Descrição |
|---|---|---|---|
| GET    | `/api/users` | admin | Listar utilizadores |
| POST   | `/api/users` | admin | Criar utilizador |
| GET    | `/api/users/{id}` | admin | Ver utilizador |
| PUT    | `/api/users/{id}` | admin | Actualizar utilizador |
| DELETE | `/api/users/{id}` | admin | Eliminar utilizador |
| PUT    | `/api/users/{id}/toggle` | admin | Activar/desactivar |
| PUT    | `/api/profile` | auth | Actualizar perfil próprio |

### Filas e Senhas
| Método | Rota | Role | Descrição |
|---|---|---|---|
| GET  | `/api/queues` | auth | Listar filas |
| POST | `/api/queues` | admin/operator | Criar fila |
| PUT  | `/api/queues/{id}/status` | admin/operator | Alterar estado |
| POST | `/api/queues/{id}/ticket` | admin/operator/cashier | Emitir senha |
| POST | `/api/queues/{id}/call` | admin/operator/cashier | Chamar próxima |
| PUT  | `/api/tickets/{id}/serve` | admin/operator/cashier | Marcar atendida |
| GET  | `/api/queues/{id}/display` | — | Dados do visor público |

### Relatórios
| Método | Rota | Role | Descrição |
|---|---|---|---|
| GET | `/api/reports/daily?date=YYYY-MM-DD` | admin/operator | Resumo diário |
| GET | `/api/reports/export/csv?from=&to=` | admin/operator | Exportar CSV |
| GET | `/api/reports/export/pdf?from=&to=` | admin/operator | Exportar PDF |

---

## 🎨 Funcionalidades de UI

- **Modo claro/escuro:** alternância via botão na sidebar; preferência guardada em `localStorage` e sincronizada com o perfil do utilizador na BD.
- **Suporte a idiomas:** Português (PT) e Inglês (EN). Alternância instantânea sem recarregar a página.
- **Visor público:** `/#!/display/{id}` — atualização automática a cada 3 segundos, sem autenticação, ideal para TV/monitor na sala de espera.
- **Polling automático:** O painel de operador actualiza a contagem de espera a cada 5 segundos.
- **Interface responsiva:** Sidebar oculta em ecrãs < 900px; grelhas adaptam-se a mobile.

---

## 🔒 Segurança

- Senhas em bcrypt com custo 12
- JWT HS256 com expiração de 8 horas
- Sessões validadas na BD a cada pedido
- Tokens de reset de senha com expiração de 1 hora
- Invalidação de todas as sessões ao fazer reset de senha
- Headers de segurança via `.htaccess`
- Prepared statements PDO em todos os queries
- Validação de input no backend em todos os endpoints
- RBAC (Role-Based Access Control) no middleware

---

## 📦 Dependências externas (CDN — sem instalação)

**Backend:** PHP puro, sem Composer.

**Frontend:**
- AngularJS 1.8.3
- angular-route 1.8.3
- Google Fonts (Inter)

> Tudo carregado de CDN. Não requer npm, node ou qualquer build tool.

---

## 📌 Próximas melhorias sugeridas

- [ ] Notificações sonoras no visor ao chamar senha
- [ ] PWA (Progressive Web App) para emissão de senhas no telemóvel
- [ ] WebSocket em vez de polling para actualizações em tempo real
- [ ] Impressão de senha em impressora térmica
- [ ] Autenticação por cartão RFID/NFC
- [ ] Suporte a mais idiomas (FR, ES)
- [ ] Dashboard com gráficos de evolução histórica
