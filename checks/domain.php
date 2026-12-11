<?php
require __DIR__.'/../app/Domain/OrderRules.php';
use App\Domain\OrderRules;
function check(bool $ok): void { if (!$ok) throw new RuntimeException('Assertion failed'); }
function rejects(callable $fn): void { try { $fn(); } catch (DomainException) { return; } throw new RuntimeException('Expected rejection'); }
check(OrderRules::normalize([['sku'=>'b','quantity'=>2],['sku'=>'A','quantity'=>1]]) === ['A'=>1,'B'=>2]);
foreach ([[], [['sku'=>'A','quantity'=>0]], [['sku'=>'A','quantity'=>'2']], [['sku'=>'A','quantity'=>10001]], [['sku'=>' A ','quantity'=>1],['sku'=>'a','quantity'=>2]], [['sku'=>'$','quantity'=>1]], [['sku'=>'A']]] as $bad) rejects(fn()=>OrderRules::normalize($bad));
check(OrderRules::transition('placed','cancelled'));
check(OrderRules::transition('placed','fulfilled'));
check(!OrderRules::transition('cancelled','cancelled'));
check(!OrderRules::transition('fulfilled','fulfilled'));
rejects(fn()=>OrderRules::transition('fulfilled','cancelled'));
rejects(fn()=>OrderRules::transition('cancelled','fulfilled'));
rejects(fn()=>OrderRules::transition('placed','unknown'));
echo "15 domain checks passed\n";
