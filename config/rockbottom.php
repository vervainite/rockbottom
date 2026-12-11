<?php

return [
    // Only this admin account gets the storefront shortcut into the control room.
    'owner_user_id' => 1,
    'owner_email' => 'vervainite@gmail.com',

    'max_active_products' => 10,
    'max_qty' => 10,
    'shipping_fee' => 80.00,
    'free_shipping_at' => 1500.00,
    'order_statuses' => ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'],
    'profile_upload_max' => 5 * 1024 * 1024,

    'card_styles' => [
        'reef'   => ['label' => 'Deep Reef',     'note' => 'Ink water, kelp and coral.',        'group' => 'house'],
        'dune'   => ['label' => 'Warm Dune',     'note' => 'Sun-bleached paper and rose ink.',  'group' => 'house'],
        'moon'   => ['label' => 'Moon Tide',     'note' => 'Plum night and salt stars.',        'group' => 'house'],
        'scrap'  => ['label' => 'Paper Scrap',   'note' => 'Taped notes and ruler lines.',      'group' => 'house'],
        'bubble' => ['label' => 'Bubblegum',     'note' => 'Lilac fizz and soft bubbles.',      'group' => 'house'],

        'void'   => ['label' => 'Void Ink',      'note' => 'Black water and ember scratches.',  'group' => 'dark'],
        'ash'    => ['label' => 'Ash Charcoal',  'note' => 'Smoke, bone and amber grit.',       'group' => 'dark'],
        'raven'  => ['label' => 'Raven Wing',    'note' => 'Cold blue-black with silver dust.', 'group' => 'dark'],
        'rust'   => ['label' => 'Rust & Bone',   'note' => 'Oxblood leather and rust.',         'group' => 'dark'],
        'crypt'  => ['label' => 'Crypt Moss',    'note' => 'Wet stone and toxic green.',        'group' => 'dark'],

        'linen'  => ['label' => 'Sea Linen',     'note' => 'Washed cloth and quiet teal.',      'group' => 'soft'],
        'sage'   => ['label' => 'Sage Wash',     'note' => 'Faded herb and soft moss.',         'group' => 'soft'],
        'clay'   => ['label' => 'Soft Clay',     'note' => 'Warm putty and dusty rose.',        'group' => 'soft'],
        'fog'    => ['label' => 'Morning Fog',   'note' => 'Cool grey with pale blue ink.',     'group' => 'soft'],
        'honey'  => ['label' => 'Honey Milk',    'note' => 'Cream paper and warm honey.',       'group' => 'soft'],

        'blush'  => ['label' => 'Blush Paper',   'note' => 'Powder pink and pencil lines.',     'group' => 'pink'],
        'rose'   => ['label' => 'Rose Ink',      'note' => 'Deep rose and wine lettering.',     'group' => 'pink'],
        'petal'  => ['label' => 'Petal Press',   'note' => 'Pressed petals and lilac fizz.',    'group' => 'pink'],
        'cherry' => ['label' => 'Cherry Fizz',   'note' => 'Soda pink and cherry dots.',        'group' => 'pink'],
        'mauve'  => ['label' => 'Mauve Hour',    'note' => 'Dusk mauve and soft plum.',         'group' => 'pink'],

        'slate'    => ['label' => 'Slate Storm',    'note' => 'Grey peaks and drifting veil.',  'group' => 'stone'],
        'cinder'   => ['label' => 'Cinder Smoke',   'note' => 'Ash ridge under warm char.',     'group' => 'stone'],
        'obsidian' => ['label' => 'Obsidian Vein',  'note' => 'Black monolith, bone crystal.',  'group' => 'stone'],
        'quarry'   => ['label' => 'Quarry Dust',    'note' => 'Cut stone and dusty haze.',      'group' => 'stone'],
        'wraith'   => ['label' => 'Smoke Wraith',   'note' => 'Pale fog, drowned peaks.',       'group' => 'stone'],
    ],

    'card_style_groups' => [
        'house' => 'The house five',
        'dark'  => 'Darker & edgier',
        'soft'  => 'Soft focus',
        'pink'  => 'Pink shades',
        'stone' => 'Smoke & stone',
    ],
];
