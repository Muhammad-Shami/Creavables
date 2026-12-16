<?php

// Options and prices (Rs.) for the Live Cake Designer.
// The same list is used for the live preview and for the final price on the server.
return [
    'shapes' => [
        'round' => ['label' => 'Round', 'price' => 0],
        'square' => ['label' => 'Square', 'price' => 200],
        'heart' => ['label' => 'Heart', 'price' => 400],
    ],
    'sizes' => [
        '1lb' => ['label' => '1 LB', 'price' => 1800, 'scale' => 0.78],
        '2lb' => ['label' => '2 LB', 'price' => 3200, 'scale' => 0.86],
        '3lb' => ['label' => '3 LB', 'price' => 4500, 'scale' => 0.93],
        '4lb' => ['label' => '4 LB', 'price' => 5800, 'scale' => 1],
        // "quote_only" choices have no fixed price: they can be requested but not added to the cart.
        'other' => ['label' => 'Other / Discuss with team', 'price' => 0, 'scale' => 0.9, 'quote_only' => true],
    ],
    'tiers' => [
        '1' => ['label' => '1 Tier', 'price' => 0],
        '2' => ['label' => '2 Tiers', 'price' => 1500],
        '3' => ['label' => '3 Tiers', 'price' => 3000],
    ],
    'sponges' => [
        'vanilla' => ['label' => 'Vanilla', 'price' => 0, 'color' => '#F3DFA2'],
        'chocolate' => ['label' => 'Chocolate', 'price' => 0, 'color' => '#5B3A29'],
        'red-velvet' => ['label' => 'Red Velvet', 'price' => 300, 'color' => '#A4243B'],
        'coffee' => ['label' => 'Coffee', 'price' => 200, 'color' => '#8B5E3C'],
        'butterscotch' => ['label' => 'Butterscotch', 'price' => 200, 'color' => '#D9A441'],
        'fruit' => ['label' => 'Fruit', 'price' => 200, 'color' => '#F4A261'],
        'other' => ['label' => 'Other / Discuss with team', 'price' => 0, 'color' => '#D8CFC8', 'quote_only' => true],
    ],
    'frostings' => [
        'vanilla-cream' => ['label' => 'Vanilla Cream', 'color' => '#FFF3D6'],
        'blush-pink' => ['label' => 'Blush Pink', 'color' => '#F8CACA'],
        'chocolate' => ['label' => 'Chocolate', 'color' => '#6B3E26'],
        'baby-blue' => ['label' => 'Baby Blue', 'color' => '#BFE0F5'],
        'mint' => ['label' => 'Mint', 'color' => '#C9EBD6'],
        'lavender' => ['label' => 'Lavender', 'color' => '#DCCDF2'],
    ],
    'toppings' => [
        'sprinkles' => ['label' => 'Sprinkles', 'price' => 150],
        'fresh-berries' => ['label' => 'Fresh Berries', 'price' => 400],
        'chocolate-drip' => ['label' => 'Chocolate Drip', 'price' => 300],
        'macarons' => ['label' => 'Macarons', 'price' => 500],
        'edible-flowers' => ['label' => 'Edible Flowers', 'price' => 350],
        'gold-leaf' => ['label' => 'Gold Leaf', 'price' => 600],
    ],
];
