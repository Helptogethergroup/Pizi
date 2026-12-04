<?php

return [
    // Recharging a meter and switching the power on or off act on a real meter. They stay OFF until this is set to true
    // in the server's env file, after the real Frontier has been tried.
    'actions_enabled' => (bool) env('FRONTIER_ACTIONS_ENABLED', false),

    // Safety limits for one recharge, in rupees (Frontier has its own minimum on top of this).
    'recharge_min' => 50,
    'recharge_max' => 20000,

    // The document names the calls "recharge" and "supplyon"/"supplyoff" in one place and "PostPayment" in another,
    // so the first name is tried and, if Frontier answers 404, the next one.
    'recharge_endpoints' => ['recharge', 'PostPayment'],
    'supply_endpoints' => ['on' => ['supplyon', 'SupplyOn'], 'off' => ['supplyoff', 'SupplyOff']],
];
