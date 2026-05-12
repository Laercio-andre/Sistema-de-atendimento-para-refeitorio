<?php
// ============================================================
//  backend/middleware/Auth.php
// ============================================================
require_once __DIR__ . '/../config/database.php';

class Auth {

    // --------------------------------------------------------
    // Geração de JWT simples (HS256 sem biblioteca externa)
    // --------------------------------------------------------
    public static function generateToken(array $payload): string {
        $header  = self::base64url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload['iat'] = time();
        $payload['exp'] = time() + JWT_EXPIRY;
        $pay     = self::base64url(json_encode($payload));
        $sig     = self::base64url(hash_hmac('sha256', "$header.$pay", JWT_SECRET, true));
        return "$header.$pay.$sig";
    }

    public static function verifyToken(string $token): ?array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;

        [$header, $payload, $sig] = $parts;
        $expected = self::base64url(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));
        if (!hash_equals($expected, $sig)) return null;

        $data = json_decode(self::base64urlDecode($payload), true);
        if (!$data || $data['exp'] < time()) return null;

        return $data;
    }

    private static function base64url(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64urlDecode(string $data): string {
        return base64_decode(strtr($data, '-_', '+/'));
    }

    // --------------------------------------------------------
    // Extrai token do header Authorization: Bearer <token>
    // --------------------------------------------------------
    public static function getBearerToken(): ?string {
        $header = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';
        if (preg_match('/Bearer\s+(.+)$/i', $header, $m)) {
            return $m[1];
        }
        return null;
    }

    // --------------------------------------------------------
    // Valida token e retorna utilizador autenticado ou aborta
    // --------------------------------------------------------
    public static function requireAuth(): array {
        $token = self::getBearerToken();
        if (!$token) {
            self::unauthorized('Token em falta.');
        }
        $payload = self::verifyToken($token);
        if (!$payload) {
            self::unauthorized('Token inválido ou expirado.');
        }
        // Confirma que sessão ainda existe na BD
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT id FROM sessions WHERE token = ? AND expires_at > NOW()');
        $stmt->execute([$token]);
        if (!$stmt->fetch()) {
            self::unauthorized('Sessão terminada.');
        }
        return $payload;
    }

    // --------------------------------------------------------
    // Verifica role(s) permitido(s)
    // --------------------------------------------------------
    public static function requireRole(array|string $roles): array {
        $user  = self::requireAuth();
        $roles = (array) $roles;
        if (!in_array($user['role'], $roles, true)) {
            http_response_code(403);
            echo json_encode(['error' => 'Sem permissão para este recurso.']);
            exit;
        }
        return $user;
    }

    // --------------------------------------------------------
    // Hash de senha
    // --------------------------------------------------------
    public static function hashPassword(string $plain): string {
        return password_hash($plain, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function verifyPassword(string $plain, string $hash): bool {
        return password_verify($plain, $hash);
    }

    // --------------------------------------------------------
    // Respostas de erro
    // --------------------------------------------------------
    private static function unauthorized(string $msg): never {
        http_response_code(401);
        echo json_encode(['error' => $msg]);
        exit;
    }
}
