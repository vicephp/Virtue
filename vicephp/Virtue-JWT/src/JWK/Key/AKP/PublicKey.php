<?php

namespace Virtue\JWK\Key\AKP;

use Virtue\Encoding\ASN1;
use Virtue\JWK\AsymmetricKey;
use Virtue\JWT\Base64Url;

/**
 * Algorithm Key Pair public key, RFC 9964: the algorithm alone defines the key.
 *
 * @phpstan-type AKPKey = array{
 *  kty: 'AKP',
 *  kid: string,
 *  alg: key-of<PublicKey::OID>,
 *  pub: string,
 * }
 */
class PublicKey implements AsymmetricKey
{
    public const OID = [
        'ML-DSA-44' => '2.16.840.1.101.3.4.3.17',
        'ML-DSA-65' => '2.16.840.1.101.3.4.3.18',
        'ML-DSA-87' => '2.16.840.1.101.3.4.3.19',
        // draft-ietf-cose-sphincs-plus, not yet an RFC
        'SLH-DSA-SHA2-128s' => '2.16.840.1.101.3.4.3.20',
        'SLH-DSA-SHAKE-128s' => '2.16.840.1.101.3.4.3.26',
    ];

    /** @var string */
    private $id;
    /** @var key-of<PublicKey::OID> */
    private $alg;
    /** @var string */
    private $public;

    public function __construct(string $id, string $alg, string $public)
    {
        assert(key_exists($alg, self::OID), "Algorithm {$alg} is not supported");
        $this->id = $id;
        $this->alg = $alg;
        $this->public = $public;
    }

    /** @return AKPKey */
    public function jsonSerialize(): array
    {
        return [
            'kty' => 'AKP',
            'alg' => $this->alg,
            'kid' => $this->id,
            'pub' => $this->public,
        ];
    }

    public function asPem(): string
    {
        return "-----BEGIN PUBLIC KEY-----\n" .
            \chunk_split(ASN1::seq(
                ASN1::seq(ASN1::oid(self::OID[$this->alg])),
                ASN1::bitstr(Base64Url::decode($this->public))
            )->__toString(), 64) .
            "-----END PUBLIC KEY-----";
    }

    public function alg(): string
    {
        return $this->alg;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function passphrase(): string
    {
        throw new \Exception(__METHOD__ . ' is not implemented yet');
    }

    public function withPassphrase(string $passphrase): void
    {
        throw new \Exception(__METHOD__ . ' is not implemented yet');
    }
}
