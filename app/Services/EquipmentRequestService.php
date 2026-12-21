<?php

namespace App\Services;

use App\Models\EquipmentRequest;
use App\Models\EquipmentRequestLog;
use App\Models\Lender;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class EquipmentRequestService
{
    public function create(Lender $lender, UploadedFile $pdfFile, int $categoryId): EquipmentRequest
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($lender, $pdfFile, $categoryId, &$storedPath) {
                $lockedLender = Lender::query()
                    ->lockForUpdate()
                    ->findOrFail($lender->id);

                $hasPendingRequest = EquipmentRequest::query()
                    ->where('lender_id', $lockedLender->id)
                    ->where('is_approved', 'process')
                    ->exists();

                abort_if(
                    $hasPendingRequest,
                    409,
                    'Kelompok tani masih memiliki pengajuan bantuan yang sedang diproses.'
                );

                $request = EquipmentRequest::create([
                    'lender_id' => $lender->id,
                    'product_category_id' => $categoryId,
                    'is_approved' => 'process',
                ]);

                $fileName = $request->equipment_request_number . '-' . Str::uuid() . '.pdf';
                $storedPath = 'pdf_files/' . $fileName;

                $stored = Storage::disk('public')->putFileAs(
                    'pdf_files',
                    $pdfFile,
                    $fileName
                );

                if ($stored === false) {
                    throw new RuntimeException('Proposal PDF could not be stored.');
                }

                $request->update(['pdf_file_name' => $fileName]);

                EquipmentRequestLog::create([
                    'equipment_request_id' => $request->id,
                ]);

                return $request->fresh(['productCategory', 'lender']);
            }, 3);
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('public')->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function decide(int $requestId, string $decision): EquipmentRequest
    {
        if (!in_array($decision, ['accepted', 'rejected'], true)) {
            throw new RuntimeException('Unsupported equipment request decision.');
        }

        return DB::transaction(function () use ($requestId, $decision) {
            $request = EquipmentRequest::query()
                ->lockForUpdate()
                ->findOrFail($requestId);

            abort_unless($request->is_approved === 'process', 409, 'Pengajuan ini sudah diputuskan.');

            $request->update(['is_approved' => $decision]);

            return $request->fresh();
        }, 3);
    }
}
