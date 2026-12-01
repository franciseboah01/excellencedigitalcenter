<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConfigurationController extends Controller
{
    public function index(Request $request): View
    {
        $activeTab = $request->query('tab', 'contact');
        if (! in_array($activeTab, ['contact'], true)) {
            $activeTab = 'contact';
        }

        return view('admin.configuration.index', [
            'activeTab' => $activeTab,
            'contact' => AppSetting::contactSettings(),
        ]);
    }

    public function updateContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
        ], [
            'whatsapp.max' => 'Le numéro WhatsApp ne peut pas dépasser 40 caractères.',
            'phone.max' => 'Le numéro de téléphone ne peut pas dépasser 40 caractères.',
            'email.email' => 'Saisissez une adresse e-mail de contact valide.',
            'address.max' => 'L’adresse ne peut pas dépasser 255 caractères.',
        ]);

        AppSetting::putMany([
            AppSetting::KEY_CONTACT_WHATSAPP => $validated['whatsapp'] ?? null,
            AppSetting::KEY_CONTACT_PHONE => $validated['phone'] ?? null,
            AppSetting::KEY_CONTACT_EMAIL => $validated['email'] ?? null,
            AppSetting::KEY_CONTACT_ADDRESS => $validated['address'] ?? null,
        ]);

        return redirect()
            ->route('admin.configuration.index', ['tab' => 'contact'])
            ->with('success', 'Les informations de contact ont été enregistrées.');
    }
}
