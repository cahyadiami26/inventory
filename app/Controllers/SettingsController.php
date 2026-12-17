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

    public function update(Request $request): void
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
        Setting::putMany($data);
        ActivityLogger::log('settings.update', 'Ubah pengaturan perusahaan');
        $this->flash('success', 'Pengaturan perusahaan berhasil disimpan.');
        $this->redirectRoute('settings');
    }
}
