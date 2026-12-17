<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Base controller dengan helper umum.
 */
abstract class Controller
{
    protected function render(string $template, array $data = [], ?string $layout = 'layouts/app'): void
    {
        View::render($template, $data, $layout);
    }

    protected function redirectRoute(string $route, array $params = []): never
    {
        Response::redirect(url($route, $params));
    }

    protected function flash(string $type, string $message): void
    {
        Session::flash($type, $message);
    }

    /** Kembali ke halaman form dengan input lama + pesan error validasi. */
    protected function failValidation(string $route, array $params, array $old, array $errors, string $message = 'Periksa kembali isian formulir.'): never
    {
        Session::putOld($old);
        Session::putErrors($errors);
        $this->flash('error', $message);
        $this->redirectRoute($route, $params);
    }

    /** Ambil old input + errors untuk ditampilkan di view (sekali pakai). */
    protected function takeFormState(): array
    {
        $old = Session::takeOld();
        $errors = Session::takeErrors();
        $GLOBALS['__old_input'] = $old;
        return ['old' => $old, 'errors' => $errors];
    }

    /** Nilai form: old input > data model > default. */
    protected function formValue(array $old, array $model, string $key, mixed $default = ''): mixed
    {
        if (array_key_exists($key, $old)) {
            return $old[$key];
        }
        return $model[$key] ?? $default;
    }

    /**
     * Hitung meta pagination.
     * @return array{page:int,perPage:int,total:int,pages:int,offset:int}
     */
    protected function pagination(int $total, int $page, int $perPage = 15): array
    {
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        return ['page' => $page, 'perPage' => $perPage, 'total' => $total, 'pages' => $pages, 'offset' => ($page - 1) * $perPage];
    }
}
