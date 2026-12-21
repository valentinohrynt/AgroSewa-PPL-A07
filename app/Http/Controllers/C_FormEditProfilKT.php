<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateLenderProfileRequest;
use App\Models\Lender;
use App\Models\District;
use App\Models\Village;
use App\Services\ProfileUpdateService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class C_FormEditProfilKT extends Controller
{
    public function setFormEditProfilKT()
    {
        $user = Auth::user();
        $lender = Lender::with('village.district')->where('user_id', $user->id)->firstOrFail();
        $districts = District::orderBy('name')->get();
        $villages = Village::with('district')->orderBy('name')->get();

        return view('lenders.V_FormEditProfilKT', compact('lender', 'user', 'villages', 'districts'));
    }

    public function EditProfilKT(
        UpdateLenderProfileRequest $request,
        ProfileUpdateService $profileUpdateService
    ) {
        $user = Auth::user();
        $lender = Lender::where('user_id', $user->id)->firstOrFail();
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
            $lender,
            [
                'nik' => $validated['nik'],
                'phone' => $validated['phone'],
                'street' => $validated['street'],
                'village_id' => $validated['village_id'],
            ],
            $accountAttributes
        );

        return back()->with('success', 'Perubahan profil berhasil disimpan.');
    }
}
