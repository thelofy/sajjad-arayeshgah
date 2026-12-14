<?php
declare(strict_types=1);

/** Reviews moderation, lookbook/gallery, static pages and FAQs. */
final class AdminContentController extends AdminBase
{
    public function reviews(): void
    {
        $this->guard('reviews');
        if (is_post()) {
            $id = input_int('id');
            $act = (string)input('act');
            if (in_array($act, ['approved', 'rejected'], true)) DB::update('reviews', ['status' => $act], 'id=?', [$id]);
            if ($act === 'reply') DB::update('reviews', ['reply' => mb_substr(trim((string)input('reply', '')), 0, 1000) ?: null, 'status' => 'approved'], 'id=?', [$id]);
            if ($act === 'delete' && Auth::can('settings')) DB::run('DELETE FROM reviews WHERE id=?', [$id]);
            log_activity('admin.review.' . $act, '#' . $id);
            flash('ok', 'ذخیره شد.');
            back();
        }
        $st = (string)input('status', 'pending');
        if (!in_array($st, ['pending', 'approved', 'rejected', 'all'], true)) $st = 'pending';
        $w = $st === 'all' ? '1=1' : 'r.status=?';
        $p = $st === 'all' ? [] : [$st];
        $pg = paginate("SELECT COUNT(*) FROM reviews r WHERE $w", $p, 20);
        $rows = DB::all("SELECT r.*, u.name uname, u.mobile umobile, s.name sname, pr.name pname FROM reviews r JOIN users u ON u.id=r.user_id LEFT JOIN staff s ON s.id=r.staff_id LEFT JOIN products pr ON pr.id=r.product_id WHERE $w ORDER BY r.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
        $this->view('reviews', ['pageTitle' => 'نظرهای مشتری‌ها', 'rows' => $rows, 'pg' => $pg, 'st' => $st,
            'avg' => DB::one("SELECT ROUND(AVG(rating),1) a, COUNT(*) n FROM reviews WHERE status='approved'")], 'reviews');
    }

    public function gallery(): void
    {
        $this->guard('gallery');
        $faces = ['oval', 'round', 'square', 'long'];
        $hairs = ['straight', 'wavy', 'curly', 'thin'];
        if (is_post()) {
            $act = (string)input('act');
            $id = input_int('id');
            $g = $id ? DB::find('gallery', $id) : null;
            if ($act === 'delete' && $g) {
                if (!str_starts_with($g['image'], 'assets/')) Upload::delete($g['image']);
                DB::run('DELETE FROM gallery WHERE id=?', [$id]);
            } elseif ($act === 'toggle' && $g) {
                DB::run('UPDATE gallery SET active=1-active WHERE id=?', [$id]);
            } else {
                $data = [
                    'title' => mb_substr(trim((string)input('title', '')), 0, 150) ?: null,
                    'staff_id' => input_int('staff_id') ?: null,
                    'service_id' => input_int('service_id') ?: null,
                    'face_shapes' => implode(',', array_intersect((array)($_POST['face'] ?? []), $faces)) ?: null,
                    'hair_types' => implode(',', array_intersect((array)($_POST['hair'] ?? []), $hairs)) ?: null,
                    'is_lookbook' => $this->checkbox('is_lookbook'),
                    'sort' => input_int('sort'),
                ];
                if ($g) {
                    $data['image'] = $this->upload('image', 'gallery', $g['image'], 1400);
                    DB::update('gallery', $data, 'id=?', [$id]);
                } else {
                    $img = $this->upload('image', 'gallery', null, 1400);
                    if (!$img) { flash('error', 'تصویر را انتخاب کنید.'); redirect(url('admin/gallery')); }
                    DB::insert('gallery', $data + ['image' => $img, 'active' => 1, 'created_at' => now()]);
                }
            }
            log_activity('admin.gallery.' . ($act ?: 'save'), '#' . $id);
            flash('ok', 'ذخیره شد.');
            redirect(url('admin/gallery'));
        }
        $edit = input_int('edit') ? DB::find('gallery', input_int('edit')) : null;
        $this->view('gallery', ['pageTitle' => 'نمونه کارها و لوک‌بوک', 'edit' => $edit,
            'rows' => DB::all('SELECT g.*, s.name sname FROM gallery g LEFT JOIN staff s ON s.id=g.staff_id ORDER BY g.sort, g.id DESC'),
            'staff' => DB::all('SELECT id, name FROM staff ORDER BY sort'),
            'services' => DB::all('SELECT id, name FROM services WHERE active=1 ORDER BY sort'),
        ], 'gallery');
    }

    public function pages(): void
    {
        $this->guard('content');
        if (is_post()) {
            $id = input_int('id');
            $title = mb_substr(trim((string)input('title', '')), 0, 150);
            $body = safe_html((string)input('body', ''));
            if ($title === '') { flash('error', 'عنوان را وارد کنید.'); redirect(url('admin/pages')); }
            if ($id) {
                DB::update('pages', ['title' => $title, 'body' => $body, 'updated_at' => now()], 'id=?', [$id]);
            } else {
                $slug = slugify((string)input('slug', '') ?: $title);
                if (DB::val('SELECT COUNT(*) FROM pages WHERE slug=?', [$slug])) $slug .= '-' . random_code(3, '23456789');
                $id = DB::insert('pages', ['slug' => $slug, 'title' => $title, 'body' => $body, 'updated_at' => now()]);
            }
            log_activity('admin.page.save', '#' . $id);
            flash('ok', 'صفحه ذخیره شد.');
            redirect(url('admin/pages', ['edit' => $id]));
        }
        $edit = input_int('edit') ? DB::find('pages', input_int('edit')) : null;
        $this->view('pages', ['pageTitle' => 'صفحه‌ها و سوال‌های متداول', 'edit' => $edit,
            'rows' => DB::all('SELECT id, slug, title, updated_at FROM pages ORDER BY id'),
            'faqs' => DB::all('SELECT * FROM faqs ORDER BY sort, id')], 'pages');
    }

    public function faqs(): void
    {
        $this->guard('content');
        if (is_post()) {
            $act = (string)input('act');
            $id = input_int('id');
            if ($act === 'delete') DB::run('DELETE FROM faqs WHERE id=?', [$id]);
            else {
                $q = mb_substr(trim((string)input('question', '')), 0, 300);
                $a = mb_substr(trim((string)input('answer', '')), 0, 3000);
                if ($q === '' || $a === '') { flash('error', 'سوال و جواب را وارد کنید.'); redirect(url('admin/pages') . '#faq'); }
                $data = ['question' => $q, 'answer' => $a, 'sort' => input_int('sort'), 'active' => $this->checkbox('active')];
                if ($id) DB::update('faqs', $data, 'id=?', [$id]); else DB::insert('faqs', $data);
            }
            log_activity('admin.faq.' . ($act ?: 'save'), '#' . $id);
            flash('ok', 'ذخیره شد.');
        }
        redirect(url('admin/pages') . '#faq');
    }
}
