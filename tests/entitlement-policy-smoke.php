<?php
/** Run: php tests/entitlement-policy-smoke.php (no WordPress database needed). */
declare(strict_types=1);
define('ABSPATH', __DIR__);
require dirname(__DIR__) . '/src/Includes/Project/Composition/Import/ComponentEntitlementPolicy.php';
use ProjectPress\Includes\Project\Composition\Import\ComponentEntitlementPolicy as Policy;
$policy = new Policy();
$now = time();
$active = ['verified' => true, 'status' => 'active', 'project_id' => 10, 'scope' => 'project', 'restrictions_approved' => true, 'valid_from' => $now - 100, 'valid_until' => $now + 100];
$cases = [
    ['free global', Policy::FREE, 10, [], true, 'global'],
    ['restricted free approved', Policy::FREE_RESTRICTED, 10, $active, true, 'project'],
    ['restricted free other project', Policy::FREE_RESTRICTED, 11, $active, false, 'project'],
    ['single purchase project', Policy::SINGLE_USE, 10, $active, true, 'project'],
    ['single purchase other project', Policy::SINGLE_USE, 11, $active, false, 'project'],
    ['restricted purchase approved', Policy::SINGLE_USE_RESTRICTED, 10, $active, true, 'project'],
    ['restricted purchase unapproved', Policy::SINGLE_USE_RESTRICTED, 10, array_replace($active, ['restrictions_approved' => false]), false, 'project'],
    ['reusable global', Policy::REUSABLE, 11, array_replace($active, ['scope' => 'global']), true, 'global'],
    ['reusable project only', Policy::REUSABLE, 11, $active, false, 'project'],
    ['subscription global', Policy::SUBSCRIPTION, 11, array_replace($active, ['scope' => 'global']), true, 'project'],
    ['subscription expired', Policy::SUBSCRIPTION, 10, array_replace($active, ['valid_until' => $now - 1]), false, 'project'],
    ['subscription pending', Policy::SUBSCRIPTION, 10, array_replace($active, ['status' => 'pending']), false, 'project'],
    ['subscription unverified', Policy::SUBSCRIPTION, 10, array_replace($active, ['verified' => false]), false, 'project'],
    ['unknown model', 'unclassified', 10, $active, false, 'project'],
];
$failures = 0;
foreach ($cases as [$name, $model, $project, $rights, $allowed, $scope]) {
    $result = $policy->evaluate($model, $project, $rights, $now);
    if (($result['allowed'] ?? null) !== $allowed || ($allowed && ($result['scope'] ?? null) !== $scope)) {
        fwrite(STDERR, "FAIL: {$name}: " . json_encode($result) . PHP_EOL);
        $failures++;
    } else { echo "PASS: {$name}" . PHP_EOL; }
}
exit($failures ? 1 : 0);
