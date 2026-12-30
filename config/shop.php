<?php

return [
    'couriers' => [
        'reguler' => ['name' => 'Reguler', 'cost' => 15000],
        'express' => ['name' => 'Express', 'cost' => 25000],
        'same_day' => ['name' => 'Same Day', 'cost' => 40000],
    ],
    'payment_methods' => [
        'qris' => 'QRIS',
        'bank_transfer' => 'Transfer Bank',
        'virtual_account' => 'Virtual Account',
    ],
];
