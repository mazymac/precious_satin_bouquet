<?php
/*
|--------------------------------------------------------------------------
| CATALOG OPTIONS (single source of truth)
|--------------------------------------------------------------------------
| Used by customize.php (what the customer sees) and cart_action.php
| (what the server accepts and charges). Change prices HERE only.
|
| wrappers / ribbons: name => [extra price, swatch CSS]
| designs:            name => extra price
| flowers:            category (lowercase) => flower type => tiers
|                     (the chosen tier price REPLACES the base bouquet price)
*/

return [

    'wrappers' => [
        'Red'                      => [0,   '#c0152f'],
        'Black'                    => [0,   '#1a1a1a'],
        'White'                    => [0,   '#ffffff'],
        'Pink'                     => [0,   '#f4a6c0'],
        'Purple'                   => [0,   '#7b3fa0'],
        'Gold'                     => [0,   '#d4af37'],
        'Transparent & White'      => [50,  'linear-gradient(135deg, #dcecf4 50%, #ffffff 50%)'],
        'Black & Gold'             => [50,  'linear-gradient(135deg, #1a1a1a 50%, #d4af37 50%)'],
        'Purple & Pink'            => [50,  'linear-gradient(135deg, #7b3fa0 50%, #f4a6c0 50%)'],
        'Baby Pink & Fuchsia Pink' => [50,  'linear-gradient(135deg, #f8c8dc 50%, #d6247f 50%)'],
        'White & Gold'             => [50,  'linear-gradient(135deg, #ffffff 50%, #d4af37 50%)'],
        'Custom Wrapper'           => [100, 'conic-gradient(#c0152f, #d4af37, #2f5fc4, #7b3fa0, #c0152f)'],
    ],

    'designs' => [
        'Plain'       => 0,
        'With Design' => 20,
    ],

    'ribbons' => [
        'Red'    => [0,  '#c0152f'],
        'Black'  => [0,  '#1a1a1a'],
        'Blue'   => [0,  '#2f5fc4'],
        'White'  => [0,  '#ffffff'],
        'Pink'   => [0,  '#f4a6c0'],
        'Purple' => [0,  '#7b3fa0'],
        'Gold'   => [0,  '#d4af37'],
        'Lace'   => [25, 'repeating-linear-gradient(45deg, #ffffff 0 3px, #e8dde2 3px 6px)'],
    ],

    'flowers' => [

        'glitter' => [
            'Roses' => [
                'one'   => 'rose',
                'many'  => 'roses',
                'tiers' => [1 => 65, 3 => 215, 5 => 240, 9 => 595, 11 => 720, 18 => 1000],
            ],
            'Plumeria Flower' => [
                'one'   => 'plumeria flower',
                'many'  => 'plumeria flowers',
                'tiers' => [9 => 220, 15 => 320, 18 => 380],
            ],
        ],

        'satin bouquet' => [
            'Regular Roses' => [
                'one'   => 'rose',
                'many'  => 'roses',
                'tiers' => [1 => 65, 3 => 199, 5 => 320, 9 => 575, 11 => 700, 18 => 1000],
            ],
            'Regular Plumeria Flower' => [
                'one'   => 'plumeria flower',
                'many'  => 'plumeria flowers',
                'tiers' => [9 => 199, 15 => 300, 18 => 360],
            ],
        ],

    ],
];