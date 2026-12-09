<?php

namespace Virtue\JWT\Algorithms;

use PHPUnit\Framework\TestCase;
use Virtue\JWK\Key\AKP;
use Virtue\JWK\Key\OpenSSL;
use Virtue\JWT\SignFailed;
use Virtue\JWT\Token;
use Virtue\JWT\VerificationFailed;

/**
 * Before PHP 8.4 the openssl extension cannot sign or verify without a digest.
 *
 * @requires PHP < 8.4
 */
class PostQuantumRuntimeTest extends TestCase
{
    public function testVerifierRejectsMLDSABeforePhp84(): void
    {
        $verifier = new OpenSSLVerify(new AKP\PublicKey('key-1', 'ML-DSA-44', 'public-key'));

        $this->expectException(VerificationFailed::class);
        $this->expectExceptionMessage('Algorithm ML-DSA-44 needs PHP 8.4 or later');

        $verifier->verify(Token::ofString('eyJhbGciOiJNTC1EU0EtNDQifQ.eyJzdWIiOiJmcm9kbyJ9.c2ln'));
    }

    public function testSignerRejectsMLDSABeforePhp84(): void
    {
        if (OPENSSL_VERSION_NUMBER < 0x30500000) {
            $this->markTestSkipped('OpenSSL before 3.5 cannot load the ML-DSA key');
        }
        $seed = 'MDQCAQAwCwYJYIZIAWUDBAMRBCKAIAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA';
        $pem = "-----BEGIN PRIVATE KEY-----\n{$seed}\n-----END PRIVATE KEY-----";
        $signer = new OpenSSLSign(new OpenSSL\PrivateKey('ML-DSA-44', $pem));

        $this->expectException(SignFailed::class);
        $this->expectExceptionMessage('Algorithm ML-DSA-44 needs PHP 8.4 or later');

        $signer->sign('message');
    }
}
