<?php
declare(strict_types=1);

/** Shared helpers for admin controllers. */
abstract class AdminBase
{
    protected array $me = [];

    protected function guard(string $perm): array
    {
        $this->me = Auth::requireStaff($perm);
        header('Cache-Control: no-store');
        return $this->me;
    }

    protected function view(string $view, array $data = [], string $current = ''): void
    {
        View::render('admin/' . $view, $data + ['admCurrent' => $current], 'admin');
    }

    /** Staff row for a barber login (null for other roles). */
    protected function myStaffId(): ?int
    {
        if (($this->me['role'] ?? '') !== 'barber') return null;
        $s = Auth::staffRecord();
        return $s ? (int)$s['id'] : -1; // -1: barber account not linked to a staff profile -> sees nothing
    }

    protected function back(string $fallback): never
    {
        redirect(url($fallback));
    }

    protected function intOrNull(string $k): ?int
    {
        $v = trim(en_digits((string)input($k, '')));
        return $v === '' ? null : (int)$v;
    }

    /** Toman amount from an input that may contain separators or Persian digits. */
    protected function amount(string $k): int
    {
        return (int)preg_replace('/\D/', '', en_digits((string)input($k, '0')));
    }

    protected function checkbox(string $k): int
    {
        return !empty($_POST[$k]) ? 1 : 0;
    }

    /** Store an uploaded image; returns the new path or the old one. */
    protected function upload(string $field, string $dir, ?string $old = null, int $maxW = 1600): ?string
    {
        try {
            $p = Upload::image($_FILES[$field] ?? null, $dir, $maxW);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $old;
        }
        if ($p && $old && !str_starts_with($old, 'assets/')) Upload::delete($old);
        return $p ?: $old;
    }

    protected function csv(string $filename, array $header, iterable $rows): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads Persian correctly
        fputcsv($out, $header, ',', '"', '');
        foreach ($rows as $r) {
            // Neutralise spreadsheet formulas (CSV injection).
            fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, array_values($r)), ',', '"', '');
        }
        fclose($out);
        exit;
    }
}
