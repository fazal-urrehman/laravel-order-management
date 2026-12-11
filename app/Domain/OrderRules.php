<?php
namespace App\Domain;
use DomainException;
final class OrderRules {
    /** @return array<string,int> */
    public static function normalize(array $lines): array {
        if (!array_is_list($lines) || count($lines)<1 || count($lines)>50) throw new DomainException('Supply 1 to 50 lines.');
        $result = [];
        foreach ($lines as $line) {
            if (!is_array($line) || !is_string($line['sku'] ?? null) || !is_int($line['quantity'] ?? null)) throw new DomainException('Each line requires a SKU and integer quantity.');
            $sku = strtoupper(trim($line['sku']));
            $qty = $line['quantity'];
            if (!preg_match('/^[A-Z][A-Z0-9-]{0,39}$/D', $sku) || $qty<1 || $qty>10000) throw new DomainException('Invalid SKU or quantity.');
            if (isset($result[$sku])) throw new DomainException('Duplicate SKU: '.$sku);
            $result[$sku] = $qty;
        }
        ksort($result, SORT_STRING);
        return $result;
    }
    public static function transition(string $current, string $target): bool {
        if (!in_array($target, ['cancelled','fulfilled'], true)) throw new DomainException('Unknown target status.');
        if ($current === $target) return false;
        if ($current !== 'placed') throw new DomainException('Terminal orders cannot change status.');
        return true;
    }
}
