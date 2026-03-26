<?php

return [
    // Thermal receipt paper width (common: 58 or 80).
    'paper_width_mm' => (int) env('RECEIPT_PAPER_WIDTH_MM', 80),

    // Note: browsers cannot auto-select a printer; this is a "preferred/default"
    // name for UI/help text and for future server-side printing integrations.
    'printer_name' => env('RECEIPT_PRINTER_NAME', 'EC-PM-80330'),
];

