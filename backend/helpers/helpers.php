<?php
// ============================================================
//  backend/helpers/Response.php
// ============================================================

class Response {
    public static function json(mixed $data, int $code = 200): never {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success(mixed $data = null, string $message = 'OK', int $code = 200): never {
        self::json(['success' => true, 'message' => $message, 'data' => $data], $code);
    }

    public static function error(string $message, int $code = 400, mixed $details = null): never {
        self::json(['success' => false, 'error' => $message, 'details' => $details], $code);
    }

    public static function paginated(array $items, int $total, int $page, int $perPage): never {
        self::json([
            'success'    => true,
            'data'       => $items,
            'pagination' => [
                'total'    => $total,
                'page'     => $page,
                'per_page' => $perPage,
                'pages'    => (int) ceil($total / $perPage),
            ],
        ]);
    }
}

// ============================================================
//  backend/helpers/Validator.php
// ============================================================

class Validator {
    private array $errors = [];

    public function required(mixed $value, string $field): self {
        if ($value === null || $value === '') {
            $this->errors[$field] = "Campo '$field' é obrigatório.";
        }
        return $this;
    }

    public function email(string $value, string $field): self {
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "Email inválido.";
        }
        return $this;
    }

    public function minLen(string $value, int $min, string $field): self {
        if (strlen($value) < $min) {
            $this->errors[$field] = "Mínimo de $min caracteres.";
        }
        return $this;
    }

    public function inList(mixed $value, array $list, string $field): self {
        if (!in_array($value, $list, true)) {
            $this->errors[$field] = "Valor inválido para '$field'.";
        }
        return $this;
    }

    public function passes(): bool {
        return empty($this->errors);
    }

    public function getErrors(): array {
        return $this->errors;
    }
}

// ============================================================
//  backend/helpers/Mailer.php  (envio de e-mail para recuperação)
// ============================================================

class Mailer {
    public static function sendPasswordReset(string $to, string $token): bool {
        $db      = Database::getInstance();
        $smtp    = [];
        $keys    = ['smtp_host','smtp_port','smtp_user','smtp_pass','app_name'];
        foreach ($keys as $k) {
            $s = $db->prepare('SELECT value FROM settings WHERE key_name = ?');
            $s->execute([$k]);
            $smtp[$k] = $s->fetchColumn() ?: '';
        }

        $link    = BASE_URL . "/reset-password?token=$token";
        $subject = "Recuperação de senha — " . $smtp['app_name'];
        $body    = "Clique no link para redefinir a sua senha:\n\n$link\n\nO link expira em 1 hora.";
        $headers = "From: noreply@refeitorio.local\r\nContent-Type: text/plain; charset=utf-8";

        // Em produção usar PHPMailer/SMTP; aqui usa mail() nativa como fallback
        return mail($to, $subject, $body, $headers);
    }
}
