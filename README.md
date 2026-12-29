# multichain-memo-address-validator

Deterministic pre-flight address format and mandatory destination tag / memo validator across **46 blockchains** for PHP 8+ backend workers, payment gateways, and Web3 AI agent pipelines.

Interactive browser tool & full API reference:
- [AllSwap Address Validator](https://allswap.io/tools/address-validator)
- [@allswapio/mcp-server](https://allswap.io/docs/mcp)
- [AllSwap API Docs](https://allswap.io/docs)

## Why Pre-Flight Address & Memo Validation Matters

Cross-chain settlement and automated payout pipelines fail silently when applications rely on naive regular expressions or omit chain-specific memo rules:

1. **EVM Checksum Corruption (EIP-55)**: Lowercase or miscased `0x` hex strings across Ethereum, Arbitrum, Optimism, Base, Polygon, BSC, and Avalanche can mask single-character typos that would otherwise be caught by mixed-case checksum validation.
2. **UTXO & SegWit Variants**: Bitcoin deposits span legacy Base58Check (`1...`, `3...`), SegWit Bech32 (`bc1q...`), and Taproot Bech32m (`bc1p...`). Rejecting `bc1p` addresses or confusing testnet prefixes causes failed withdrawals.
3. **Tron vs. EVM Hex Confusion**: TRON mainnet addresses use Base58Check (`T...` 34 characters), whereas raw hex payloads (`41...`) are frequently rejected by custody APIs.
4. **Solana & Polkadot Substrate**: Solana addresses require strict Ed25519 Base58 length bounds (32–44 characters), while Polkadot/Substrate chains use SS58 network prefixes and Blake2b-512 checksums.
5. **Mandatory Destination Tag / Memo Rules**: Exchanges and custodial bridges on **XRP**, **XLM**, **TON**, **EOS**, **ATOM**, and **HBAR** route deposits via shared hot wallets. Sending funds without a valid Destination Tag or Memo results in delayed reconciliation or permanent loss.

## Installation

```bash
composer require mh185/multichain-memo-address-validator
```

Requires PHP `>= 8.0`.

## Quick Usage

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use AllSwap\Validator\AddressValidator;

$eth = AddressValidator::validate('ETH', '0x71C7656EC7ab88b098defB751B7401B5f6d8976F');
// ['valid' => true, 'chain' => 'ETH', 'family' => 'evm', 'memoRequired' => false, 'reason' => null]

$xrpMissingTag = AddressValidator::validate('XRP', 'rEb8TK3gBgk5auZkwc6sHnwrGVJH8DuaLh');
// ['valid' => false, 'chain' => 'XRP', 'family' => 'ripple', 'memoRequired' => true, 'reason' => 'Destination Tag / Memo is required for XRP']

$xrpValid = AddressValidator::validate('XRP', 'rEb8TK3gBgk5auZkwc6sHnwrGVJH8DuaLh', '10492817');
// ['valid' => true, 'chain' => 'XRP', 'family' => 'ripple', 'memoRequired' => true, 'reason' => null]
```

## Supported Chain Families

| Family | Example Chains | Format Rules |
| --- | --- | --- |
| `evm` | ETH, ARB, OP, BASE, MATIC, BSC, AVAX | `0x` + 40 hex chars (verify EIP-55 via API) |
| `bitcoin` | BTC | `1...` / `3...` Base58 or `bc1q`/`bc1p` Bech32/Bech32m |
| `solana` | SOL | Base58 Ed25519 public key (32–44 chars) |
| `tron` | TRX | `T` + 33 Base58Check chars |
| `ss58` | DOT | Substrate SS58 Base58 (46–50 chars) |
| `ripple` / `stellar` / `ton` / `cosmos` | XRP, XLM, TON, EOS, ATOM | Address format + mandatory Destination Tag / Memo |

## AI Agent & MCP Integration

For full cryptographic checksum verification (EIP-55, Bech32m, Base58Check, SS58 Blake2b) across all 46 supported networks in LLM toolchains, connect [@allswapio/mcp-server](https://allswap.io/docs/mcp) or call the REST endpoint documented in the [AllSwap API Docs](https://allswap.io/docs), or test vectors interactively on the [AllSwap Address Validator](https://allswap.io/tools/address-validator).

## License

MIT
