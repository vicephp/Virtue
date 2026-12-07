<?php

namespace Virtue\JWT\Algorithms;

use PHPUnit\Framework\TestCase;
use Virtue\JWK\Key\AKP;
use Virtue\JWK\Key\OpenSSL;
use Virtue\JWK\KeySet;
use Virtue\JWT\Base64Url;
use Virtue\JWT\Token;
use Virtue\JWT\VerificationFailed;
use Webmozart\Assert\Assert;

/**
 * ML-DSA for JOSE, RFC 9964. Needs PHP 8.4+ and OpenSSL 3.5+.
 */
class MLDSATest extends TestCase
{
    /**
     * PKCS#8 private keys holding the all-zero seed that the RFC 9964 examples use.
     */
    private const SEED_PEM = [
        'ML-DSA-44' => 'MDQCAQAwCwYJYIZIAWUDBAMRBCKAIAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA',
        'ML-DSA-65' => 'MDQCAQAwCwYJYIZIAWUDBAMSBCKAIAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA',
        'ML-DSA-87' => 'MDQCAQAwCwYJYIZIAWUDBAMTBCKAIAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA',
    ];

    protected function setUp(): void
    {
        if (PHP_VERSION_ID < 80400 || OPENSSL_VERSION_NUMBER < 0x30500000) {
            $this->markTestSkipped('ML-DSA needs PHP 8.4+ and OpenSSL 3.5+');
        }
    }

    /** @return \Generator<string,array{array<string,string>,string}> */
    public function rfc9964Vectors(): \Generator
    {
        $json = file_get_contents(__DIR__ . '/fixtures/rfc9964.json');
        Assert::string($json);
        $vectors = json_decode($json, true);
        Assert::isList($vectors);
        foreach ($vectors as $vector) {
            Assert::isMap($vector);
            Assert::isMap($vector['jwk']);
            Assert::allString($vector['jwk']);
            Assert::string($vector['jws']);
            $jwk = $vector['jwk'];
            unset($jwk['priv']);
            Assert::string($jwk['alg']);
            yield $jwk['alg'] => [$jwk + ['use' => 'sig'], $vector['jws']];
        }
    }

    /**
     * The RFC examples sign a text payload, which is not a JWT, so check the key against the raw signature.
     *
     * @dataProvider rfc9964Vectors
     * @param array<string,string> $jwk
     */
    public function testPublicKeyVerifiesRfc9964Signature(array $jwk, string $jws): void
    {
        [$header, $payload, $signature] = explode('.', $jws);
        $public = new AKP\PublicKey($jwk['kid'], $jwk['alg'], $jwk['pub']);

        $this->assertSame(1, \openssl_verify("$header.$payload", Base64Url::decode($signature), $public->asPem(), 0));
    }

    /**
     * @dataProvider rfc9964Vectors
     * @param array<string,string> $jwk
     */
    public function testVerifiesTokenWithKeyFromKeySet(array $jwk): void
    {
        $token = $this->signedToken($jwk);

        $token->verifyWith(new JWKS(KeySet::fromArray([$jwk])));
        $this->addToAssertionCount(1);
    }

    /**
     * @dataProvider rfc9964Vectors
     * @param array<string,string> $jwk
     */
    public function testRejectsTamperedSignature(array $jwk): void
    {
        [$header, $payload, $signature] = explode('.', (string) $this->signedToken($jwk));
        $signature = Base64Url::decode($signature);
        $signature[0] = chr(ord($signature[0]) ^ 1);
        $tampered = Token::ofString("$header.$payload." . Base64Url::encode($signature));

        $this->expectException(VerificationFailed::class);
        $this->expectExceptionMessage('Could not verify signature.');

        $tampered->verifyWith(new JWKS(KeySet::fromArray([$jwk])));
    }

    /**
     * Signing with the RFC 9964 seed must verify against the RFC 9964 public key.
     *
     * @dataProvider rfc9964Vectors
     * @param array<string,string> $jwk
     */
    public function testSignsTokenVerifiableWithRfc9964PublicKey(array $jwk): void
    {
        $signer = new OpenSSLSign(new OpenSSL\PrivateKey($jwk['alg'], $this->seedPem($jwk['alg'])));

        $token = (new Token(['kid' => $jwk['kid']], ['sub' => 'frodo']))->signWith($signer);

        $this->assertSame($jwk['alg'], $token->headers('alg'));
        Token::ofString((string) $token)->verifyWith(new JWKS(KeySet::fromArray([$jwk])));
    }

    private function seedPem(string $alg): string
    {
        return "-----BEGIN PRIVATE KEY-----\n" . self::SEED_PEM[$alg] . "\n-----END PRIVATE KEY-----";
    }

    /**
     * A token as another ML-DSA implementation would issue it.
     *
     * @param array<string,string> $jwk
     */
    private function signedToken(array $jwk): Token
    {
        $unsigned = new Token(['alg' => $jwk['alg'], 'kid' => $jwk['kid']], ['sub' => 'frodo']);
        $this->assertTrue(\openssl_sign($unsigned->withoutSig(), $signature, $this->seedPem($jwk['alg']), 0));
        Assert::string($signature);

        return Token::ofString($unsigned->withoutSig() . '.' . Base64Url::encode($signature));
    }
}
