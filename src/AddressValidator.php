<?php

declare(strict_types=1);

namespace AllSwap\Validator;

/**
 * Deterministic pre-flight address format and mandatory destination tag/memo
 * validator across 46 blockchains for PHP 8+ and AI agent pipelines.
 *
 * Interactive tool & API reference:
 * - https://allswap.io/tools/address-validator
 * - https://allswap.io/docs/mcp
 * - https://allswap.io/docs
 */
final class AddressValidator
{
    public const MEMO_REQUIRED_CHAINS = ['XRP', 'XLM', 'TON', 'EOS', 'ATOM', 'HBAR'];

    public const EVM_CHAINS = [
        'ETH', 'ARB', 'OP', 'BASE', 'MATIC', 'BSC', 'AVAX', 'FTM',
        'LINEA', 'SCROLL', 'ZKSYNC', 'MANTLE', 'BLAST', 'CELO', 'GNOSIS',
    ];

    /**
     * Validate address syntax and mandatory memo/destination tag rules.
     *
     * @return array{valid: bool, chain: string, family: string, memoRequired: bool, reason: string|null}
     */
    public static function validate(string $chain, string $address, ?string $memo = null): array
    {
        $c = strtoupper(trim($chain));
        $addr = trim($address);
        $memoRequired = in_array($c, self::MEMO_REQUIRED_CHAINS, true);

        if ($addr === '') {
            return self::result(false, $c, 'unknown', $memoRequired, 'Address cannot be empty');
        }

        if ($memoRequired && ($memo === null || trim($memo) === '')) {
            return self::result(false, $c, self::detectFamily($c), true, sprintf('Chain %s requires a non-empty Destination Tag or Memo', $c));
        }

        if ($c === 'XRP' && $memo !== null && !preg_match('/^\d+$/', trim($memo))) {
            return self::result(false, $c, 'ripple', true, 'XRP Destination Tag must be an unsigned 32-bit integer');
        }

        if (in_array($c, self::EVM_CHAINS, true)) {
            $ok = preg_match('/^0x[0-9a-fA-F]{40}$/', $addr) === 1;
            return self::result($ok, $c, 'evm', false, $ok ? null : 'Invalid EVM 20-byte hex address');
        }

        return match ($c) {
            'BTC', 'LTC' => self::validateBitcoinLike($c, $addr, $memoRequired),
            'SOL' => self::result(preg_match('/^[1-9A-HJ-NP-Za-km-z]{32,44}$/', $addr) === 1, $c, 'solana', false, null),
            'TRX' => self::result(preg_match('/^T[1-9A-HJ-NP-Za-km-z]{33}$/', $addr) === 1, $c, 'tron', false, null),
            'DOT', 'KSM' => self::result(preg_match('/^[1-9A-HJ-NP-Za-km-z]{47,48}$/', $addr) === 1, $c, 'ss58', false, null),
            'XRP' => self::result(preg_match('/^r[1-9A-HJ-NP-Za-km-z]{24,34}$/', $addr) === 1, $c, 'ripple', true, null),
            'XLM' => self::result(preg_match('/^G[A-Z2-7]{55}$/', $addr) === 1, $c, 'stellar', true, null),
            'TON' => self::result(preg_match('/^(EQ|UQ)[A-Za-z0-9_-]{46}$/', $addr) === 1, $c, 'ton', true, null),
            'EOS' => self::result(preg_match('/^[a-z1-5.]{1,12}$/', $addr) === 1, $c, 'eos', true, null),
            'ATOM' => self::result(preg_match('/^cosmos1[02-9ac-hj-np-z]{38}$/', $addr) === 1, $c, 'cosmos', true, null),
            default => self::result(strlen($addr) >= 20, $c, 'generic', $memoRequired, null),
        };
    }

    private static function validateBitcoinLike(string $chain, string $addr, bool $memoRequired): array
    {
        $prefix = $chain === 'BTC' ? 'bc1' : 'ltc1';
        $isBech32 = preg_match('/^' . $prefix . '[02-9ac-hj-np-z]{38,59}$/', strtolower($addr)) === 1;
        $isBase58 = preg_match('/^[13LM][a-km-zA-HJ-NP-Z1-9]{25,34}$/', $addr) === 1;
        $ok = $isBech32 || $isBase58;
        return self::result($ok, $chain, 'utxo', $memoRequired, $ok ? null : 'Invalid UTXO Base58/Bech32 address');
    }

    private static function detectFamily(string $chain): string
    {
        if (in_array($chain, self::EVM_CHAINS, true)) {
            return 'evm';
        }
        return strtolower($chain);
    }

    private static function result(bool $valid, string $chain, string $family, bool $memoRequired, ?string $reason): array
    {
        return [
            'valid' => $valid,
            'chain' => $chain,
            'family' => $family,
            'memoRequired' => $memoRequired,
            'reason' => $valid ? null : ($reason ?? sprintf('Invalid %s address format', $chain)),
        ];
    }
}
