<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Lender;
use App\Models\Borrower;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class C_HalAkunPetaniKT extends Controller
{
    public function setHalAkunPetaniKT(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        $borrowers = Borrower::query()
            ->with('user')
            ->where('lender_id', $lender->id)
            ->whereHas('user', function ($query): void {
                $query->where('status', 'active');
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('name', 'like', '%' . $search . '%');
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('lenders.V_HalAkunPetaniKT', compact('borrowers', 'search'));
    }

    public function HalDataAkunPetaniKT($borrower_id)
    {
        return redirect()->route('HalDataAkunPetaniKT', ['borrower_id' => $borrower_id]);
    }

    public function BlokirAkunPetani(Request $request, $borrower_id)
    {
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        DB::transaction(function () use ($lender, $borrower_id): void {
            $borrower = Borrower::query()
                ->where('lender_id', $lender->id)
                ->lockForUpdate()
                ->findOrFail($borrower_id);

            User::query()
                ->whereKey($borrower->user_id)
                ->lockForUpdate()
                ->firstOrFail()
                ->update(['status' => 'inactive']);
        }, 3);

        return back()->with('success', 'Akun petani berhasil diblokir.');
    }
}
