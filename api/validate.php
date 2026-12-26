<?php
// ================= Xử lý ĐẦU VÀO và ĐẦU RA của API =================
// Đầu vào: input_check() kiểm tra kiểu, độ dài, khoảng giá trị rồi mới cho dữ liệu đi tiếp (sai -> 422 kèm lỗi từng trường).
// Đầu ra : out_row() ép đúng kiểu dữ liệu và chỉ trả về những trường được khai báo (không lộ cột thừa).

/** Làm sạch chuỗi: bỏ ký tự điều khiển (giữ xuống dòng, tab) và khoảng trắng hai đầu */
function clean_text(string $s): string
{
    return trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '');
}

/**
 * Kiểm tra một giá trị theo luật. Trả về [giá trị đã chuẩn hoá, thông báo lỗi hoặc null].
 * Luật: type (string|int|enum|date|phone|email), min, max, in (cho enum), label
 */
function input_value($v, array $rule): array
{
    $label = $rule['label'];
    if (!is_string($v) && !is_int($v)) return [null, "$label không đúng kiểu dữ liệu."];
    $s = (string)$v;
    if (!mb_check_encoding($s, 'UTF-8')) return [null, "$label phải là chuỗi UTF-8 hợp lệ."];
    $s = clean_text($s);
    $min = $rule['min'] ?? null;
    $max = $rule['max'] ?? null;

    switch ($rule['type']) {
        case 'int':
            $n = filter_var($s, FILTER_VALIDATE_INT);
            if ($n === false) return [null, "$label phải là số nguyên."];
            if ($min !== null && $n < $min) return [null, "$label phải từ $min trở lên."];
            if ($max !== null && $n > $max) return [null, "$label không được lớn hơn $max."];
            return [$n, null];
        case 'enum':
            return in_array($s, $rule['in'], true) ? [$s, null] : [null, "$label chỉ nhận: " . implode(', ', $rule['in']) . '.'];
        case 'date':
            $ok = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && (int)$m[1] >= 2000 && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
            return $ok ? [$s, null] : [null, "$label phải là ngày có thật, dạng YYYY-MM-DD."];
        case 'phone':
            return preg_match('/^0\d{9,10}$/', $s) ? [$s, null] : [null, "$label không hợp lệ (VD: 0912345678)."];
        case 'email':
            return filter_var($s, FILTER_VALIDATE_EMAIL) && strlen($s) <= 150 ? [$s, null] : [null, "$label không hợp lệ."];
        default:
            $len = mb_strlen($s);
            if ($min !== null && $len < $min) return [null, "$label tối thiểu $min ký tự."];
            if ($max !== null && $len > $max) return [null, "$label tối đa $max ký tự."];
            return [$s, null];
    }
}

/**
 * Kiểm tra cả bộ dữ liệu ($_GET hoặc body()). Gom TẤT CẢ lỗi rồi trả 422 một lần.
 * Trường bỏ trống: báo lỗi nếu 'required', ngược lại nhận 'default' (mặc định null).
 */
function input_check(array $source, array $rules): array
{
    $data = [];
    $errors = [];
    foreach ($rules as $key => $rule) {
        $v = $source[$key] ?? null;
        if ($v === null || $v === '') {
            if (!empty($rule['required'])) $errors[$key] = 'Vui lòng nhập ' . mb_strtolower($rule['label']) . '.';
            $data[$key] = $rule['default'] ?? null;
            continue;
        }
        [$data[$key], $errors[$key]] = input_value($v, $rule);
    }
    validate($errors);
    return $data;
}

/** Đọc số nguyên từ body; bỏ trống thì lấy $default, sai kiểu hoặc ngoài khoảng -> 422 */
function in_int(string $key, string $label, int $min, int $max, ?int $default = null): ?int
{
    return input_check([$key => in($key)], [$key => ['type' => 'int', 'min' => $min, 'max' => $max, 'default' => $default, 'required' => $default === null, 'label' => $label]])[$key];
}

/** Đọc giá trị đúng/sai bắt buộc (true|false|1|0) và trả về 1 hoặc 0 để lưu database */
function in_bool(string $key): int
{
    $v = in($key);
    $b = $v === null || $v === '' ? null : filter_var($v, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    validate([$key => $b === null ? "Trường $key bắt buộc, chỉ nhận true hoặc false." : null]);
    return $b ? 1 : 0;
}

/** Thông báo lỗi nếu chuỗi dài hơn cột trong database */
function too_long(string $s, int $max, string $label): ?string
{
    return mb_strlen($s) > $max ? "$label tối đa $max ký tự." : null;
}

/** Tham số {id} trên đường dẫn phải là số nguyên dương */
function path_id(string $v): int
{
    [$id, $err] = input_value($v, ['type' => 'int', 'min' => 1, 'label' => 'Mã (id) trên đường dẫn']);
    validate(['id' => $err]);
    return $id;
}

/** Luật dùng chung cho phân trang */
function page_rules(int $limit = 10): array
{
    return [
        'page' => ['type' => 'int', 'min' => 1, 'max' => 100000, 'default' => 1, 'label' => 'Số trang'],
        'limit' => ['type' => 'int', 'min' => 1, 'max' => 100, 'default' => $limit, 'label' => 'Số dòng mỗi trang'],
    ];
}

/** Khoảng ngày from–to (mặc định 30 ngày gần nhất, tối đa 366 ngày) */
function input_period(array $extraRules = []): array
{
    $d = input_check($_GET, [
        'from' => ['type' => 'date', 'label' => 'Từ ngày'],
        'to' => ['type' => 'date', 'default' => date('Y-m-d'), 'label' => 'Đến ngày'],
    ] + $extraRules);
    $d['from'] ??= date('Y-m-d', strtotime($d['to'] . ' -29 days'));
    $days = (int)(new DateTime($d['from']))->diff(new DateTime($d['to']))->format('%r%a') + 1;
    validate(['from' => $days < 1 ? 'Từ ngày không được sau đến ngày.' : ($days > 366 ? 'Khoảng thời gian tối đa 366 ngày.' : null)]);
    return $d;
}

/** Chuỗi tìm kiếm cho LIKE: coi % và _ người dùng gõ là ký tự thường */
function like_term(string $q): string
{
    return '%' . addcslashes($q, '\\%_') . '%';
}

/** Chuẩn hoá một dòng dữ liệu trả về. Kiểu: int, float, bool, string, image (đổi đường dẫn thành URL) */
function out_row(array $row, array $schema): array
{
    $out = [];
    foreach ($schema as $key => $type) {
        $v = $row[$key] ?? null;
        if ($type === 'image') { $out['image_url'] = img_url($v); continue; }
        $out[$key] = $v === null ? null : match ($type) {
            'int' => (int)$v,
            'float' => (float)$v,
            'bool' => (bool)$v,
            default => (string)$v,
        };
    }
    return $out;
}

function out_rows(array $rows, array $schema): array
{
    return array_map(fn($r) => out_row($r, $schema), array_values($rows));
}
