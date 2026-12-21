<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateBorrowerProfileRequest;
use App\Models\Borrower;
use App\Models\District;
use App\Models\Village;
use App\Services\ProfileUpdateService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class C_FormEditProfilPetani extends Controller
{
    public function setFormEditProfilPetani()
    {
        $user = Auth::user();
        $borrower = Borrower::with('village.district')->where('user_id', $user->id)->firstOrFail();
        $districts = District::orderBy('name')->get();
        $villages = Village::with('district')->orderBy('name')->get();

        return view('borrowers.V_FormEditProfilPetani', compact('borrower', 'user', 'villages', 'districts'));
    }

    public function EditProfilPetani(
        UpdateBorrowerProfileRequest $request,
        ProfileUpdateService $profileUpdateService
    ) {
        $user = Auth::user();
        $borrower = Borrower::where('user_id', $user->id)->firstOrFail();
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
            $borrower,
            [
                'phone' => $validated['phone'],
                'street' => $validated['street'],
                'village_id' => $validated['village_id'],
            ],
            $accountAttributes
        );

        return back()->with('success', 'Perubahan profil berhasil disimpan.');
    }
}
