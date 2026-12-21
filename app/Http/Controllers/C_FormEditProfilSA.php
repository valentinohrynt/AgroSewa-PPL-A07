<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSuperadminProfileRequest;
use App\Models\District;
use App\Models\Superadmin;
use App\Models\Village;
use App\Services\ProfileUpdateService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class C_FormEditProfilSA extends Controller
{
    public function setFormEditProfilSA()
    {
        $user = Auth::user();
        $superadmin = Superadmin::with('village.district')->where('user_id', $user->id)->firstOrFail();
        $districts = District::orderBy('name')->get();
        $villages = Village::with('district')->orderBy('name')->get();

        return view('superadmin.V_FormEditProfilSA', compact('superadmin', 'user', 'villages', 'districts'));
    }

    public function EditProfilSA(
        UpdateSuperadminProfileRequest $request,
        ProfileUpdateService $profileUpdateService
    ) {
        $user = Auth::user();
        $superadmin = Superadmin::where('user_id', $user->id)->firstOrFail();
        $validated = $request->validated();

        if (!Hash::check($validated['oldPassword'], $user->password)) {
            return back()->withInput()->with('error', 'Kata sandi lama Anda salah, silakan coba lagi.');
        }

        $accountAttributes = [
            'username' => $validated['username'],
            'email' => $validated['email'],
        ];

        if (!empty($validated['newPassword'])) {
            $accountAttributes['password'] = $validated['newPassword'];
        }

        $profileUpdateService->update(
            $user,
            $superadmin,
            [
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'street' => $validated['street'],
                'village_id' => $validated['village_id'],
            ],
            $accountAttributes
        );

        return back()->with('success', 'Perubahan profil berhasil disimpan.');
    }
}
