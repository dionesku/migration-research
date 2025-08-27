<?php return [
    'plugin' => [
        'name' => 'Short Link',
        'description' => 'The plugin implements the mechanism of short links inside the site.',
        'author' => 'Andrei Shilov',
    ],
    'permissions' => [
        'settings' => [
            'name' => 'Manage Short Link settings'
        ],
        'edit' => [
            'name' => 'Editing of Short Link list'
        ]
    ],
    'settings' => [
        'config' => [
            'name' => 'Short Link',
            'description' => 'Short Link settings'
        ]
    ],
    'models' => [
        'link' => [
            'name' => 'Short Links',
            'attributes' => [
                'code' => 'Code',
                'link' => 'Link',
            ],
            'columns' => [
                'code' => [
                    'label' => 'Code'
                ],
                'link' => [
                    'label' => 'Link'
                ],
            ],
            'fields' => [
                'code' => [
                    'label' => 'Code'
                ],
                'link' => [
                    'label' => 'Link'
                ],
            ]
        ],
        'settings' => [
            'attributes' => [
                'code_length' => 'Code Length',
            ],
            'fields' => [
                'code_length' => [
                    'label' => 'Code length',
                    'description' => '',
                ]
            ]
        ]
    ],
    'formwidgets' => [
        'shortlinkcode' => [
            'name' => 'Short Link code generator',
            'description' => 'Field for generating short link code',
        ]
    ]
];