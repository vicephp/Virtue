<?php

namespace Virtue\JWT\Algorithms;

use PHPUnit\Framework\TestCase;
use Virtue\JWK\Key\OpenSSL;
use Virtue\JWK\KeySet;
use Virtue\JWT\Base64Url;
use Virtue\JWT\Token;
use Virtue\JWT\VerificationFailed;

/**
 * SLH-DSA for JOSE, draft-ietf-cose-sphincs-plus-11. Needs PHP 8.4+ and OpenSSL 3.5+.
 */
class SLHDSATest extends TestCase
{
    protected function setUp(): void
    {
        if (PHP_VERSION_ID < 80400 || OPENSSL_VERSION_NUMBER < 0x30500000) {
            $this->markTestSkipped('SLH-DSA needs PHP 8.4+ and OpenSSL 3.5+');
        }
    }

    /**
     * Example keys from Appendix B.1 of the draft, the private key wrapped as PKCS#8.
     *
     * @return \Generator<string,array{array<string,string>,string}>
     */
    public function draftKeys(): \Generator
    {
        yield 'SLH-DSA-SHA2-128s' => [
            [
                'use' => 'sig',
                'kty' => 'AKP',
                'alg' => 'SLH-DSA-SHA2-128s',
                'kid' => 'slh-dsa-sha2-128s-kid',
                'pub' => 'gx0mJiyVpykGUadiOiZkGlz45QEF4Wg7ZUrKZ8xEdWo',
            ],
            'MFICAQAwCwYJYIZIAWUDBAMUBEA/V3Yzit5AQS3T0OQf+GYFQ8fmZvXZNmR92nquzaheOYMdJiYslacpBlGnYjomZBpc+OUBBeFoO2VKymfMRHVq',
        ];
        yield 'SLH-DSA-SHAKE-128s' => [
            [
                'use' => 'sig',
                'kty' => 'AKP',
                'alg' => 'SLH-DSA-SHAKE-128s',
                'kid' => 'slh-dsa-shake-128s-kid',
                'pub' => '8xZ2yPTqmi2jGnrys5dViQ695jplAfXxYPeK6ty3JLo',
            ],
            'MFICAQAwCwYJYIZIAWUDBAMaBEArP2WOAdfWvJVLacTtn8q18hqCYrk56nUKsFhByArvkPMWdsj06potoxp68rOXVYkOveY6ZQH18WD3iurctyS6',
        ];
    }

    /**
     * @dataProvider draftKeys
     * @param array<string,string> $jwk
     */
    public function testSignsTokenVerifiableWithDraftPublicKey(array $jwk, string $private): void
    {
        $token = $this->sign($jwk, $private);

        $this->assertSame($jwk['alg'], $token->headers('alg'));
        $this->assertSame(7856, strlen($token->signature()));
        Token::ofString((string) $token)->verifyWith(new JWKS(KeySet::fromArray([$jwk])));
    }

    /**
     * @dataProvider draftKeys
     * @param array<string,string> $jwk
     */
    public function testRejectsTamperedSignature(array $jwk, string $private): void
    {
        [$header, $payload, $signature] = explode('.', (string) $this->sign($jwk, $private));
        $signature = Base64Url::decode($signature);
        $signature[0] = chr(ord($signature[0]) ^ 1);
        $tampered = Token::ofString("$header.$payload." . Base64Url::encode($signature));

        $this->expectException(VerificationFailed::class);
        $this->expectExceptionMessage('Could not verify signature.');

        $tampered->verifyWith(new JWKS(KeySet::fromArray([$jwk])));
    }

    /** @param array<string,string> $jwk */
    private function sign(array $jwk, string $private): Token
    {
        $pem = "-----BEGIN PRIVATE KEY-----\n" . \chunk_split($private, 64) . "-----END PRIVATE KEY-----";
        $signer = new OpenSSLSign(new OpenSSL\PrivateKey($jwk['alg'], $pem));

        return (new Token(['kid' => $jwk['kid']], ['sub' => 'frodo']))->signWith($signer);
    }
}
