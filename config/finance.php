<?php

return [
    'default_commission_basis_points' => 500,
    'timezone' => 'Asia/Damascus',
    // Historical orders have no agreed rate snapshot. Never invent a retroactive commission.
    'legacy_commission_basis_points' => 0,
];
