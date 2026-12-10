<?php
require_once __DIR__ . '/delivery_helpers.php';

function getComplaintCategories()
{
    return [
        'Delivery Delay' => 'bi-truck',
        'Product Issue' => 'bi-box-seam',
        'Payment Query' => 'bi-credit-card',
        'Return & Refund' => 'bi-arrow-counterclockwise',
        'General Feedback' => 'bi-chat-heart',
    ];
}

function getComplaintStatuses()
{
    return [
        'Open' => 'warning',
        'In Progress' => 'info',
        'Resolved' => 'success',
    ];
}

function getComplaintStatusColor($status)
{
    return getComplaintStatuses()[$status] ?? 'secondary';
}

function getComplaintCategoryIcon($category)
{
    return getComplaintCategories()[$category] ?? 'bi-chat-dots';
}

function formatTicketNumber($id)
{
    return 'HL-T' . str_pad((string) (int) $id, 4, '0', STR_PAD_LEFT);
}

function isValidBangladeshPhone($phone)
{
    $digits = preg_replace('/[\s\-]/', '', (string) $phone);

    return (bool) preg_match('/^(?:\+?88)?01[3-9][0-9]{8}$/', $digits);
}

function getSupportContact()
{
    return [
        'email' => 'support@helia.com',
        'helpline' => '+880 1334331155',
        'helpline_link' => '+8801334331155',
        'hours' => '10:00 AM – 10:00 PM BST',
        'days' => 'Open 7 days a week',
        'coverage' => 'All 64 districts of Bangladesh',
    ];
}
