<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use TypeError;
use ValueError;

final class EncryptedRouteId
{
    public static function resolve(string $encryptedId): int
    {
        try {
            $id = Crypt::decrypt($encryptedId);
        } catch (DecryptException | TypeError | ValueError $exception) {
            abort(404);
        }

        abort_unless(
            (is_int($id) || (is_string($id) && ctype_digit($id))) && (int) $id > 0,
            404
        );

        return (int) $id;
    }
}
