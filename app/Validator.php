<?php
declare(strict_types=1);

/**
 * Validación de datos en el servidor.
 *
 *   $v = Validator::make($data, ['correo' => 'required|email|max:150'], ['correo' => 'El correo']);
 *   if ($v->fails()) Response::validation($v->errors());
 *   $limpio = $v->validated();
 *
 * Reglas: required, email, min:n, max:n, in:a,b,c, int, decimal, phone,
 *         ident, name, password, date, same:campo
 */
final class Validator
{
    private array $errors = [];
    private array $clean = [];

    public static function make(array $data, array $rules, array $labels = []): self
    {
        $v = new self();
        $v->run($data, $rules, $labels);
        return $v;
    }

    private function run(array $data, array $rules, array $labels): void
    {
        foreach ($rules as $field => $ruleString) {
            $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
            $value = $data[$field] ?? null;
            $list = explode('|', $ruleString);

            if (is_array($value)) {
                $this->errors[$field] = "{$label} no tiene un formato válido.";
                continue;
            }
            $value = $value === null ? '' : trim((string) $value);

            if ($value === '') {
                if (in_array('required', $list, true)) {
                    $this->errors[$field] = "{$label} es un campo obligatorio.";
                } else {
                    $this->clean[$field] = null;
                }
                continue;
            }

            foreach ($list as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, '');
                $error = $this->check($name, $param, $value, $label, $data);
                if ($error !== null) {
                    $this->errors[$field] = $error;
                    break;
                }
            }
            if (!isset($this->errors[$field])) {
                $this->clean[$field] = $value;
            }
        }
    }

    private function check(string $rule, string $param, string $value, string $label, array $data): ?string
    {
        return match ($rule) {
            'required' => null,
            'email'    => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : "{$label} debe ser un correo válido.",
            'min'      => mb_strlen($value) >= (int) $param ? null : "{$label} debe tener al menos {$param} caracteres.",
            'max'      => mb_strlen($value) <= (int) $param ? null : "{$label} admite máximo {$param} caracteres.",
            'in'       => in_array($value, explode(',', $param), true) ? null : "{$label} tiene un valor no permitido.",
            'int'      => filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false
                ? null : "{$label} no es válido.",
            'decimal'  => (is_numeric($value) && (float) $value >= 0 && (float) $value < 100000000)
                ? null : "{$label} debe ser un número mayor o igual a 0.",
            'phone'    => preg_match('/^\+?[0-9][0-9\s-]{6,19}$/', $value) ? null : "{$label} debe tener entre 7 y 20 dígitos.",
            'ident'    => preg_match('/^[A-Za-z0-9-]{5,20}$/', $value) ? null : "{$label} debe tener de 5 a 20 caracteres (letras, números o guion).",
            'name'     => preg_match("/^[\p{L}0-9\s'.&-]{2,100}$/u", $value) ? null : "{$label} contiene caracteres no permitidos.",
            'password' => (strlen($value) >= 8 && preg_match('/[A-Z]/', $value) && preg_match('/[a-z]/', $value) && preg_match('/\d/', $value))
                ? null : "{$label} debe tener mínimo 8 caracteres e incluir mayúscula, minúscula y número.",
            'date'     => (($d = DateTime::createFromFormat('Y-m-d', $value)) && $d->format('Y-m-d') === $value)
                ? null : "{$label} debe ser una fecha válida.",
            'same'     => $value === (string) ($data[$param] ?? '') ? null : 'Las contraseñas no coinciden.',
            default    => throw new InvalidArgumentException("Regla de validación desconocida: {$rule}"),
        };
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validated(): array
    {
        return $this->clean;
    }
}
