<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Validator sederhana berbasis aturan string.
 *
 * Contoh:
 *   $errors = Validator::validate($data, [
 *       'name'  => 'required|max:150',
 *       'email' => 'email|unique:users,email,5',
 *       'stock' => 'int|min:0',
 *   ]);
 *
 * Aturan: required, string, max:n, min:n, int, numeric, decimal, email, date,
 *          in:a,b,c, unique:tabel,kolom[,abaikanId], exists:tabel,kolom
 */
final class Validator
{
    /** @var array<int,array{field:string,rule:string,param:string,message:string}> */
    private array $errors = [];

    private function __construct(private array $data)
    {
    }

    public static function validate(array $data, array $rules): array
    {
        $self = new self($data);
        foreach ($rules as $field => $ruleString) {
            foreach (explode('|', (string) $ruleString) as $rule) {
                $self->applyRule($field, $rule);
            }
        }
        return $self->errorsAsArray();
    }

    private function value(string $field): mixed
    {
        $v = $this->data[$field] ?? null;
        return is_string($v) ? trim($v) : $v;
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[] = ['field' => $field, 'message' => $message];
    }

    private function hasError(string $field): bool
    {
        foreach ($this->errors as $e) {
            if ($e['field'] === $field) {
                return true;
            }
        }
        return false;
    }

    private function applyRule(string $field, string $rule): void
    {
        $parts = explode(':', $rule, 2);
        $name = $parts[0];
        $param = $parts[1] ?? '';
        $value = $this->value($field);
        $isEmpty = $value === null || $value === '';
        $label = self::label($field);

        // Aturan 'required' selalu dievaluasi; aturan lain dilewati jika kosong (kecuali dinyatakan).
        if ($name === 'required') {
            if ($isEmpty) {
                $this->addError($field, $label . ' wajib diisi.');
            }
            return;
        }
        if ($isEmpty) {
            return;
        }
        if ($this->hasError($field)) {
            return;
        }

        switch ($name) {
            case 'max':
                if (mb_strlen((string) $value) > (int) $param) {
                    $this->addError($field, $label . ' maksimal ' . (int) $param . ' karakter.');
                }
                break;

            case 'min':
                if (is_numeric($value)) {
                    if ((float) $value < (float) $param) {
                        $this->addError($field, $label . ' minimal ' . $param . '.');
                    }
                } elseif (mb_strlen((string) $value) < (int) $param) {
                    $this->addError($field, $label . ' minimal ' . (int) $param . ' karakter.');
                }
                break;

            case 'int':
                if (!is_numeric($value) || (string) (int) $value !== (string) $value) {
                    $this->addError($field, $label . ' harus berupa angka bulat.');
                }
                break;

            case 'numeric':
                if (!is_numeric($value)) {
                    $this->addError($field, $label . ' harus berupa angka.');
                }
                break;

            case 'decimal':
                if (!is_numeric($value) || (float) $value < 0) {
                    $this->addError($field, $label . ' harus berupa angka tidak negatif.');
                }
                break;

            case 'email':
                if (!filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, $label . ' tidak valid.');
                }
                break;

            case 'date':
                $d = \DateTime::createFromFormat('Y-m-d', (string) $value);
                if (!$d || $d->format('Y-m-d') !== (string) $value) {
                    $this->addError($field, $label . ' harus berformat tanggal yang valid (YYYY-MM-DD).');
                }
                break;

            case 'in':
                $allowed = explode(',', $param);
                if (!in_array((string) $value, $allowed, true)) {
                    $this->addError($field, $label . ' tidak valid.');
                }
                break;

            case 'unique':
                [$table, $column, $ignoreId] = array_pad(explode(',', $param), 3, null);
                if (!self::safeIdentifier($table) || !self::safeIdentifier($column)) {
                    break;
                }
                $sql = "SELECT COUNT(*) FROM `$table` WHERE `$column` = ?";
                $params = [(string) $value];
                if ($ignoreId !== null && $ignoreId !== '' && ctype_digit((string) $ignoreId)) {
                    $sql .= ' AND id <> ?';
                    $params[] = (int) $ignoreId;
                }
                $count = (int) Database::fetchValue($sql, $params, 0);
                if ($count > 0) {
                    $this->addError($field, $label . ' sudah digunakan.');
                }
                break;

            case 'exists':
                [$table, $column] = array_pad(explode(',', $param), 2, 'id');
                if (!self::safeIdentifier($table) || !self::safeIdentifier($column)) {
                    break;
                }
                $count = (int) Database::fetchValue("SELECT COUNT(*) FROM `$table` WHERE `$column` = ?", [$value], 0);
                if ($count === 0) {
                    $this->addError($field, $label . ' tidak ditemukan.');
                }
                break;
        }
    }

    /** @return array<string,string> field => pesan error pertama */
    private function errorsAsArray(): array
    {
        $out = [];
        foreach ($this->errors as $e) {
            if (!isset($out[$e['field']])) {
                $out[$e['field']] = $e['message'];
            }
        }
        return $out;
    }

    private static function safeIdentifier(?string $name): bool
    {
        return $name !== null && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) === 1;
    }

    /** Label ramah pengguna dari nama field. */
    public static function label(string $field): string
    {
        $map = [
            'name' => 'Nama', 'code' => 'Kode', 'sku' => 'SKU', 'username' => 'Username',
            'email' => 'Email', 'password' => 'Password', 'phone' => 'Telepon',
            'address' => 'Alamat', 'notes' => 'Catatan', 'type' => 'Tipe', 'role' => 'Role',
            'category_id' => 'Kategori', 'unit_id' => 'Satuan', 'buy_price_last' => 'Harga beli',
            'sell_price_retail' => 'Harga jual retail', 'sell_price_wholesale' => 'Harga jual grosir',
            'current_stock' => 'Stok', 'opening_stock' => 'Stok awal', 'min_stock' => 'Stok minimum',
            'credit_limit' => 'Limit kredit', 'description' => 'Deskripsi', 'symbol' => 'Simbol',
            'company_name' => 'Nama perusahaan', 'company_address' => 'Alamat perusahaan',
            'company_phone' => 'Telepon perusahaan', 'company_email' => 'Email perusahaan',
            'is_active' => 'Status aktif', 'new_password' => 'Password baru',
        ];
        return $map[$field] ?? ucfirst(str_replace('_', ' ', $field));
    }
}
