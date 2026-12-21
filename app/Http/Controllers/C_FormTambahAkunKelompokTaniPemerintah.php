<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLenderAccountByGovernmentRequest;
use App\Models\User;
use App\Models\Lender;
use App\Models\Village;
use App\Models\District;
use Illuminate\Support\Facades\DB;

class C_FormTambahAkunKelompokTaniPemerintah extends Controller
{
    public function setFormTambahAkunKelompokTaniPemerintah()
    {
        $districts = District::orderBy('name')->get();
        $villages = Village::with('district')->orderBy('name')->get();

        return view(
            'government.V_FormTambahAkunKelompokTaniPemerintah',
            compact('villages', 'districts')
        );
    }

    public function SimpanTambahAkunKelompokTani(
        StoreLenderAccountByGovernmentRequest $request
    ) {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'username' => $validated['username'],
                'password' => $validated['password'],
                'email' => $validated['email'],
                'role_id' => 4,
            ]);

            Lender::create([
                'name' => $validated['name'],
                'nik' => $validated['nik'],
                'phone' => $validated['phone'],
                'street' => $validated['street'],
                'village_id' => $validated['village_id'],
                'user_id' => $user->id,
            ]);
        }, 3);

        return back()->with('success', 'Data Akun Kelompok Tani berhasil dibuat.');
    }
}
