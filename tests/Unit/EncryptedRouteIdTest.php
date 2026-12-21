<?php

namespace Tests\Unit;

use App\Support\EncryptedRouteId;
use Illuminate\Contracts\Encryption\DecryptException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class EncryptedRouteIdTest extends TestCase
{
    public function test_it_decodes_a_valid_encrypted_positive_integer(): void
    {
        self::assertSame(123, EncryptedRouteId::resolve(Crypt::encrypt(123)));
    }

    public function test_it_returns_not_found_for_invalid_ciphertext(): void
    {
        try {
            EncryptedRouteId::resolve('not-a-valid-encrypted-id');
            self::fail('Invalid encrypted identifiers must not resolve.');
        } catch (HttpException $exception) {
            self::assertSame(404, $exception->getStatusCode());
        }
    }

    public function test_it_rejects_decrypted_non_numeric_values(): void
    {
        try {
            EncryptedRouteId::resolve(Crypt::encrypt('unexpected-value'));
            self::fail('Non-numeric route identifiers must not resolve.');
        } catch (HttpException $exception) {
            self::assertSame(404, $exception->getStatusCode());
        }
    }
}
