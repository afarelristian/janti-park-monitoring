<?php
// app/helpers/format_helper.php

function format_rupiah(float|int|string $amount): string
{
    return 'Rp' . number_format((float)$amount, 0, ',', '.');
}

function format_category(string $category): string
{
    return match ($category) {
        'motor'          => 'Motor',
        'mobil'          => 'Mobil',
        'kereta_kelinci' => 'Kereta Kelinci',
        'mini_bus'       => 'Mini Bus',
        default          => ucfirst(str_replace('_', ' ', $category)),
    };
}
