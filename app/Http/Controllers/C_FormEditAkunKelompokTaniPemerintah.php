<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateLenderAccountByGovernmentRequest;
use App\Models\District;
use App\Models\Lender;
use App\Models\User;
use App\Models\Village;
use App\Services\ProfileUpdateService;
use App\Support\EncryptedRouteId;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class C_FormEditAkunKelompokTaniPemerintah extends Controller
{
    public function setFormEditAkunKelompokTaniPemerintah($lender_id)
    {
        $lenderId = EncryptedRouteId::resolve((string) $lender_id);
        $lender = Lender::with('village.district')->findOrFail($lenderId);
        $user = User::findOrFail($lender->user_id);
        $districts = District::orderBy('name')->get();
        $villages = Village::with('district')->orderBy('name')->get();

        return view('government.V_FormEditAkunKelompokTaniPemerintah', compact('lender', 'user', 'villages', 'districts'));
    }

    public function SimpanEditAkunKelompokTani(
        UpdateLenderAccountByGovernmentRequest $request,
        $lender_id,
        ProfileUpdateService $profileUpdateService
    ) {
        $lenderId = EncryptedRouteId::resolve((string) $lender_id);
        $lender = Lender::findOrFail($lenderId);
        $targetUser = User::findOrFail($lender->user_id);
        $governmentUser = Auth::user();
        $validated = $request->validated();

        if (!Hash::check($validated['governmentPassword'], $governmentUser->password)) {
            return back()->withInput()->with('error', 'Kata sandi Anda salah, silakan coba lagi.');
        }

        $accountAttributes = [
            'username' => $validated['username'],
            'email' => $validated['email'],
        ];

        if (!empty($validated['password'])) {
            $accountAttributes['password'] = $validated['password'];
        }

        $profileUpdateService->update(
            $targetUser,
            $lender,
            [
                'phone' => $validated['phone'],
                'street' => $validated['street'],
                'village_id' => $validated['village_id'],
            ],
            $accountAttributes
        );

        return back()->with('success', 'Data akun kelompok tani berhasil diperbarui.');
    }
}
