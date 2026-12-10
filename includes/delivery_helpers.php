<?php
function getFreeDeliveryThreshold()
{
    return 2000;
}

function getDeliveryZones()
{
    return [
        'Inside Dhaka' => [
            'label' => 'Inside Dhaka Metro',
            'short' => 'Inside Dhaka',
            'fee' => 60,
            'days' => '1 to 2 days',
            'icon' => 'bi-buildings',
            'note' => 'Standard doorstep delivery by our own riders across Dhaka Metro.',
        ],
        'Outside Dhaka' => [
            'label' => 'Outside Dhaka (Nationwide)',
            'short' => 'Outside Dhaka',
            'fee' => 120,
            'days' => '2 to 5 days',
            'icon' => 'bi-truck',
            'note' => 'Nationwide courier delivery to every upazila in all 64 districts.',
        ],
    ];
}

function isValidDeliveryZone($zoneKey)
{
    return is_string($zoneKey) && isset(getDeliveryZones()[$zoneKey]);
}

function getSelectedDeliveryZone()
{
    $zoneKey = $_SESSION['delivery_zone'] ?? '';

    return isValidDeliveryZone($zoneKey) ? $zoneKey : 'Inside Dhaka';
}

function setSelectedDeliveryZone($zoneKey)
{
    if (!isValidDeliveryZone($zoneKey)) {
        return false;
    }

    $_SESSION['delivery_zone'] = $zoneKey;

    return true;
}

function getDeliveryZoneLabel($zoneKey)
{
    $zones = getDeliveryZones();

    return isset($zones[$zoneKey]) ? $zones[$zoneKey]['label'] : (string) $zoneKey;
}

function qualifiesForFreeDelivery($subtotal)
{
    return $subtotal >= getFreeDeliveryThreshold();
}

function calculateShippingFee($subtotal, $zoneKey)
{
    if ($subtotal <= 0 || qualifiesForFreeDelivery($subtotal)) {
        return 0.0;
    }

    $zones = getDeliveryZones();
    $zone = $zones[$zoneKey] ?? $zones['Outside Dhaka'];

    return (float) $zone['fee'];
}

function getFreeDeliveryProgress($subtotal)
{
    $threshold = getFreeDeliveryThreshold();
    $remaining = max(0, round($threshold - $subtotal, 2));

    return [
        'threshold' => $threshold,
        'remaining' => $remaining,
        'percent' => (int) min(100, floor($subtotal / $threshold * 100)),
        'unlocked' => $remaining <= 0,
    ];
}

function renderFreeDeliveryProgress($subtotal)
{
    $progress = getFreeDeliveryProgress($subtotal);

    if ($progress['unlocked']) {
        $icon = 'bi-patch-check-fill';
        $message = '<strong>You have unlocked Free Nationwide Delivery!</strong> Delivery costs BDT 0 to any of the 64 districts.';
    } else {
        $icon = 'bi-truck';
        $message = 'Add <strong>BDT ' . e(number_format($progress['remaining'], 2)) . '</strong> more to unlock <strong>Free Nationwide Delivery</strong>.';
    }

    $html = '<div class="delivery-progress' . ($progress['unlocked'] ? ' is-unlocked' : '') . '">';
    $html .= '<div class="delivery-progress-text"><i class="bi ' . e($icon) . '" aria-hidden="true"></i><span>' . $message . '</span></div>';
    $html .= '<div class="progress delivery-progress-bar" role="progressbar" aria-label="Progress towards free delivery" aria-valuenow="' . e($progress['percent']) . '" aria-valuemin="0" aria-valuemax="100">';
    $html .= '<div class="progress-bar" style="width: ' . e($progress['percent']) . '%"></div>';
    $html .= '</div>';
    $html .= '<div class="delivery-progress-scale"><span>BDT 0</span><span>Free from BDT ' . e(number_format($progress['threshold'])) . '</span></div>';
    $html .= '</div>';

    return $html;
}

function renderShippingAmount($shippingFee, $standardFee)
{
    if ($shippingFee <= 0) {
        $html = '<span class="shipping-free">';

        if ($standardFee > 0) {
            $html .= '<s class="text-body-secondary fw-normal me-1">BDT ' . e(number_format($standardFee, 2)) . '</s>';
        }

        return $html . 'FREE</span>';
    }

    return 'BDT ' . e(number_format($shippingFee, 2));
}

function isValidTrackingCode($code)
{
    return is_string($code) && preg_match('/^HL-TRK-[0-9]{5,}$/', $code) === 1;
}

function createTrackingCode(PDO $pdo)
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE tracking_code = ?');

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $code = 'HL-TRK-' . random_int(10000, 99999);
        $stmt->execute([$code]);

        if ((int) $stmt->fetchColumn() === 0) {
            return $code;
        }
    }

    throw new RuntimeException('Could not create a unique tracking code.');
}

function assignTrackingCode(PDO $pdo, $orderId)
{
    $stmt = $pdo->prepare('UPDATE orders SET tracking_code = ? WHERE id = ? AND tracking_code IS NULL');
    $stmt->execute([createTrackingCode($pdo), $orderId]);

    $stmt = $pdo->prepare('SELECT tracking_code FROM orders WHERE id = ?');
    $stmt->execute([$orderId]);

    return (string) $stmt->fetchColumn();
}
