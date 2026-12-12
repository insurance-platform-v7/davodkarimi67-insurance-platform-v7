<?php


declare(strict_types=1);

namespace App\Services\Auth;

use InvalidArgumentException;

final class TotpService
{
    private const PERIOD = 30;
    private const DIGITS = 6;
    private const SECRET_BYTES = 20;

    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(): string
    {
        return $this->base32Encode(random_bytes(self::SECRET_BYTES));
    }

    public function provisioningUri(
        string $secret,
        string $accountName,
        string $issuer = 'Insurance Platform'
    ): string
    {
        $this->base32Decode($secret);

        if ($accountName === '' || $issuer === '') {
            throw new InvalidArgumentException(
                'Account name and issuer are required.'
            );
        }

        $label = rawurlencode($issuer . ':' . $accountName);

        return 'otpauth://totp/' . $label . '?' . http_build_query([
                'secret' => $secret,
                'issuer' => $issuer,
                'algorithm' => 'SHA1',
                'digits' => self::DIGITS,
                'period' => self::PERIOD,
            ], '', '&', PHP_QUERY_RFC3986);
    }

    public function verify(
        string $secret,
        string $code,
        ?int   $timestamp = null,
        int    $window = 1
    ): bool
    {
        if (!preg_match('/^\d{6}$/D', $code)) {
            return false;
        }

        if ($window < 0 || $window > 2) {
            throw new InvalidArgumentException(
                'Window must be between 0 and 2.'
            );
        }

        try {
            $key = $this->base32Decode($secret);
        } catch (InvalidArgumentException) {
            return false;
        }

        $timestamp ??= time();
        $counter = intdiv($timestamp, self::PERIOD);

        for ($offset = -$window; $offset <= $window; $offset++) {
            if ($counter + $offset < 0) {
                continue;
            }

            $expected = $this->generateCode(
                $key,
                $counter + $offset
            );

            if (hash_equals($expected, $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generates a code for a Unix timestamp.
     *
     * Exposed to support deterministic RFC 6238 tests.
     */
    public function codeAt(string $secret, int $timestamp): string
    {
        if ($timestamp < 0) {
            throw new InvalidArgumentException(
                'Timestamp must not be negative.'
            );
        }

        return $this->generateCode(
            $this->base32Decode($secret),
            intdiv($timestamp, self::PERIOD)
        );
    }

    private function generateCode(string $key, int $counter): string
    {
        $high = intdiv($counter, 0x100000000);
        $low = $counter % 0x100000000;

        $message = pack('N2', $high, $low);
        $hash = hash_hmac('sha1', $message, $key, true);

        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;

        $binary =
            ((ord($hash[$offset]) & 0x7F) << 24) |
            (ord($hash[$offset + 1]) << 16) |
            (ord($hash[$offset + 2]) << 8) |
            ord($hash[$offset + 3]);

        $modulo = 10 ** self::DIGITS;

        return str_pad(
            (string)($binary % $modulo),
            self::DIGITS,
            '0',
            STR_PAD_LEFT
        );
    }

    private function base32Encode(string $data): string
    {
        $bits = '';
        $encoded = '';

        foreach (str_split($data) as $character) {
            $bits .= str_pad(
                decbin(ord($character)),
                8,
                '0',
                STR_PAD_LEFT
            );
        }

        foreach (str_split($bits, 5) as $chunk) {
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0');
            }

            $encoded .= self::BASE32_ALPHABET[(int) bindec($chunk)];
        }

        return $encoded;
    }

    private function base32Decode(string $secret): string
    {
        $secret = strtoupper(rtrim($secret, '='));

        if (
            $secret === '' ||
            !preg_match('/^[A-Z2-7]+$/D', $secret)
        ) {
            throw new InvalidArgumentException(
                'Invalid Base32 secret.'
            );
        }

        $bits = '';

        foreach (str_split($secret) as $character) {
            $position = strpos(
                self::BASE32_ALPHABET,
                $character
            );

            if ($position === false) {
                throw new InvalidArgumentException(
                    'Invalid Base32 secret.'
                );
            }

            $bits .= str_pad(
                decbin($position),
                5,
                '0',
                STR_PAD_LEFT
            );
        }

        $bytes = '';

        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $bytes .= chr((int) bindec($chunk));
            }
        }

        if ($bytes === '') {
            throw new InvalidArgumentException(
                'Invalid Base32 secret.'
            );
        }

        return $bytes;
    }
}
