<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGovernmentAccountBySuperadminRequest;
use App\Models\User;
use App\Models\Village;
use App\Models\District;
use App\Models\Government;
use Illuminate\Support\Facades\DB;

class C_FormTambahAkunPenggunaSA_Pemerintah extends Controller
{
    public function setFormTambahAkunPenggunaSA_Pemerintah()
    {
        $districts = District::orderBy('name')->get();
        $villages = Village::with('district')->orderBy('name')->get();

        return view(
            'superadmin.V_FormTambahAkunPenggunaSA_Pemerintah',
            compact('villages', 'districts')
        );
    }

    public function SimpanTambahAkunPemerintah(
        StoreGovernmentAccountBySuperadminRequest $request
    ) {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'username' => $validated['username'],
                'password' => $validated['password'],
                'email' => $validated['email'],
                'role_id' => 2,
            ]);

            Government::create([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'street' => $validated['street'],
                'village_id' => $validated['village_id'],
                'user_id' => $user->id,
            ]);
        }, 3);

        return back()->with('success', 'Data Akun Pemerintah berhasil dibuat.');
    }
}
