<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Setting;
use App\Services\ActivityLogger;

final class SettingsController extends Controller
{
    public function index(Request $request): void
    {
        $form = $this->takeFormState();
        $current = Setting::all();
        $defaults = [
            'company_name' => config('company.name', ''),
            'company_address' => config('company.address', ''),
            'company_phone' => config('company.phone', ''),
            'company_email' => config('company.email', ''),
            'commission_enabled' => '1',
            'commission_mode' => 'cash',
            'commission_rate_default' => '2.00',
            'commission_fixed_default' => '0',
            'commission_base' => 'net',
            'commission_round_to' => '0',
            'commission_allow_invoice_override' => '1',
            'commission_min_payout' => '0',
        ];
        $settings = array_merge($defaults, $current);

        $this->render('master/settings/index', [
            'title' => 'Pengaturan',
            'activeRoute' => 'settings',
            'settings' => $settings,
            'old' => $form['old'],
            'errors' => $form['errors'],
        ]);
    }

    /**
     * Simpan identitas perusahaan saja.
     *
     * Route lama `settings.update` tetap dipertahankan sebagai alias agar
     * bookmark/form lama tidak rusak, tetapi kini hanya menyentuh key
     * `company_*` — pengaturan komisi tidak ikut ter-reset.
     */
    public function update(Request $request): void
    {
        $this->updateCompany($request);
    }

    /** Simpan identitas perusahaan (nama, alamat, telepon, email). */
    public function updateCompany(Request $request): void
    {
        $data = [
            'company_name'    => $request->str('company_name'),
            'company_address' => $request->str('company_address'),
            'company_phone'   => $request->str('company_phone'),
            'company_email'   => $request->str('company_email'),
        ];
        $errors = Validator::validate($data, [
            'company_name'    => 'required|max:150',
            'company_address' => 'max:500',
            'company_phone'   => 'max:50',
            'company_email'   => 'email|max:100',
        ]);
        if ($errors !== []) {
            Response::redirectWithErrors('settings', [], $data, $errors);
        }

        try {
            Setting::putMany($data);
        } catch (\Throwable $e) {
            error_log('[settings] Gagal menyimpan identitas perusahaan: ' . $e->getMessage());
            Response::redirectWithErrors('settings', [], $data, [
                'company_name' => 'Identitas perusahaan gagal disimpan. Periksa koneksi database lalu coba lagi.',
            ]);
        }

        ActivityLogger::log('settings.update', 'Ubah identitas perusahaan');
        $this->flash('success', 'Identitas perusahaan berhasil disimpan dan dipakai pada kop semua dokumen cetak.');
        $this->redirectRoute('settings');
    }

    /** Simpan pengaturan komisi sales (tanpa mengubah identitas perusahaan). */
    public function updateCommission(Request $request): void
    {
        $data = [
            'commission_enabled' => $request->bool('commission_enabled') ? '1' : '0',
            'commission_mode' => $request->str('commission_mode', 'cash'),
            'commission_rate_default' => $request->str('commission_rate_default', '2'),
            'commission_fixed_default' => trim($request->str('commission_fixed_default', '0')) === '' ? '0' : $request->str('commission_fixed_default'),
            'commission_base' => $request->str('commission_base', 'net'),
            'commission_round_to' => $request->str('commission_round_to', '0'),
            'commission_allow_invoice_override' => $request->bool('commission_allow_invoice_override') ? '1' : '0',
            'commission_min_payout' => $request->str('commission_min_payout', '0'),
        ];
        $errors = Validator::validate($data, [
            'commission_mode' => 'required|in:cash,accrual,on_paid,per_invoice,per_invoice_fixed',
            'commission_base' => 'required|in:net,gross',
        ]);
        if (!is_numeric($data['commission_rate_default']) || (float) $data['commission_rate_default'] < 0 || (float) $data['commission_rate_default'] > 100) {
            $errors['commission_rate_default'] = 'Persentase default harus angka 0–100.';
        }
        if (!is_numeric($data['commission_fixed_default']) || (float) $data['commission_fixed_default'] < 0) {
            $errors['commission_fixed_default'] = 'Nominal komisi default tidak valid.';
        }
        if (!is_numeric($data['commission_round_to']) || (float) $data['commission_round_to'] < 0) {
            $errors['commission_round_to'] = 'Pembulatan tidak valid.';
        }
        if (!is_numeric($data['commission_min_payout']) || (float) $data['commission_min_payout'] < 0) {
            $errors['commission_min_payout'] = 'Minimum payout tidak valid.';
        }
        if ($errors !== []) {
            Response::redirectWithErrors('settings', ['komisi' => 1], $data, $errors);
        }

        try {
            Setting::putMany($data);
        } catch (\Throwable $e) {
            error_log('[settings] Gagal menyimpan pengaturan komisi: ' . $e->getMessage());
            Response::redirectWithErrors('settings', ['komisi' => 1], $data, [
                'commission_mode' => 'Pengaturan komisi gagal disimpan. Periksa koneksi database lalu coba lagi.',
            ]);
        }

        ActivityLogger::log('settings.update', 'Ubah pengaturan komisi sales');
        $this->flash('success', 'Pengaturan komisi sales berhasil disimpan.');
        $this->redirectRoute('settings');
    }
}
