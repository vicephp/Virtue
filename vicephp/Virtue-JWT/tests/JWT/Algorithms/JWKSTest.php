<?php

namespace Virtue\JWT\Algorithms;

use PHPUnit\Framework\TestCase;
use Virtue\JWK\Key\OpenSSL\PrivateKey;
use Virtue\JWK\Key\RSA\PublicKey;
use Virtue\JWK\KeySet;
use Virtue\JWT\Base64Url;
use Virtue\JWT\Token;
use Virtue\JWT\VerificationFailed;
use Webmozart\Assert\Assert;

class JWKSTest extends TestCase
{
    public function testVerify(): void
    {
        $key = \openssl_pkey_new();
        $this->assertNotFalse($key);
        $private = '';
        \openssl_pkey_export($key, $private);
        Assert::string($private);
        $private = new PrivateKey('RS256', $private);

        $details = \openssl_pkey_get_details($key);
        $this->assertNotFalse($details);
        Assert::isMap($details['rsa']);
        Assert::string($details['rsa']['n']);
        Assert::string($details['rsa']['e']);
        $public = new PublicKey(
            'key-1',
            'RS256',
            Base64Url::encode($details['rsa']['n']),
            Base64Url::encode($details['rsa']['e'])
        );
        $keySet = new KeySet([$public]);

        $token = new Token(['kid' => 'key-1'], []);
        $signed = $token->signWith(new OpenSSLSign($private));

        $signed->verifyWith(new JWKS($keySet));
        // Pass this test if no exception is thrown
        $this->addToAssertionCount(1);
    }

    public function testVerifyFailWhenNoKeyIsFound(): void
    {
        $token = new Token(['kid' => 'key-1'], []);

        $this->expectException(VerificationFailed::class);
        $this->expectExceptionCode(VerificationFailed::ON_KEY);
        $this->expectExceptionMessage('No key found for kid: key-1');

        $token->verifyWith(new JWKS(new KeySet()));
    }

    public function testVerifyFailWhenKeyIdIsMissing(): void
    {
        $token = new Token([], []);

        $this->expectException(VerificationFailed::class);
        $this->expectExceptionCode(VerificationFailed::ON_TYPE);
        $this->expectExceptionMessage('Key id is missing.');

        $token->verifyWith(new JWKS(new KeySet()));
    }

    public function testVerifyFailWhenAlgorithmDoesNotMatchKey(): void
    {
        $key = \openssl_pkey_new();
        $this->assertNotFalse($key);
        $private = '';
        \openssl_pkey_export($key, $private);
        Assert::string($private);

        $details = \openssl_pkey_get_details($key);
        $this->assertNotFalse($details);
        Assert::isMap($details['rsa']);
        Assert::string($details['rsa']['n']);
        Assert::string($details['rsa']['e']);
        $public = new PublicKey(
            'key-1',
            'RS256',
            Base64Url::encode($details['rsa']['n']),
            Base64Url::encode($details['rsa']['e'])
        );

        // validly signed, but with another algorithm than the key is meant for
        $token = new Token(['kid' => 'key-1'], []);
        $signed = $token->signWith(new OpenSSLSign(new PrivateKey('RS512', $private)));

        $this->expectException(VerificationFailed::class);
        $this->expectExceptionCode(VerificationFailed::ON_ALGORITHM);
        $this->expectExceptionMessage("Algorithm 'RS512' does not match the key for kid: key-1");

        $signed->verifyWith(new JWKS(new KeySet([$public])));
    }

    public function testVerifyFailWrongKey(): void
    {
        $this->expectException(VerificationFailed::class);

        $key = \openssl_pkey_new();
        $this->assertNotFalse($key);
        $private = '';
        \openssl_pkey_export($key, $private);

        Assert::string($private);
        $private = new PrivateKey('RS256', $private);
        $public = new PublicKey('key-1', 'RS256', 'wrong', 'wrong');
        $keySet = new KeySet([$public]);

        $token = new Token(['kid' => 'key-1'], []);
        $signed = $token->signWith(new OpenSSLSign($private));

        $signed->verifyWith(new JWKS($keySet));
    }
}
