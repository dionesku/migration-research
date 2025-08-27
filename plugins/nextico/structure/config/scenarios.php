<?php

return [
    'scenariosESIndex' => 'scenarios_20200308', 

    'dataTypesSettings' => [
        // settings for the combination of Type and Variable fields 
        '1_1' => [
            'label' => 'Confidence in estimation', 
            'min' => 0, 
            'max' => 100,
            'unit' => 'percentage',
        ], 
        '1_2' => [
            'label' => 'Confidence in estimation', 
            'min' => 0, 
            'max' => 100,
            'unit' => 'percentage',
        ], 
        '1_3' => [
            'label' => 'Confidence in estimation', 
            'min' => 0, 
            'max' => 100,
            'unit' => 'percentage',
        ], 
        '1_4' => [
            'label' => 'Confidence in estimation', 
            'min' => 0, 
            'max' => 100,
            'unit' => 'percentage',
        ], 
        '1_6' => [
            'label' => 'Confidence in estimation', 
            'min' => 0, 
            'max' => 100,
            'unit' => 'percentage',
        ], 

        '2_1' => [
            'label' => 'Asylum applications', 
            'subtitle' => 'What would be the number of first-time asylum applications in the year 2030 in the EU-28 in each of the scenarios?', 
            'min' => 0, 
            'max' => 1200,
            'unit' => 'thousands', 
            'averageLineLabel' => '2009-18 average',
            'averageLineValue' => 557.89,
        ], 
        '2_2' => [
            'label' => 'High-skilled inflows', 
            'subtitle' => 'What would be the number of first-time residence permits issued for highly skilled workers in the year 2030 in the EU-28 in each of the scenarios?', 
            'min' => 0, 
            'max' => 200,
            'unit' => 'thousands', 
            'averageLineLabel' => '2009-18 average',
            'averageLineValue' => 45,
        ], 
        '2_3' => [
            'label' => 'Irregular border crossings', 
            'subtitle' => 'What would be the number of irregular border-crossings in the year 2030 in the EU-28 in each of the scenarios?', 
            'min' => 0, 
            'max' => 550,
            'unit' => 'thousands', 
            'averageLineLabel' => '2009-18 average',
            'averageLineValue' => 349,
        ], 
        '2_4' => [
            'label' => 'Labour inflows', 
            'subtitle' => 'What would be the number of first-time residence permits issued for migrant workers in the year 2030 in the EU-28 in each of the scenarios?', 
            'min' => 0, 
            'max' => 1800,
            'unit' => 'thousands', 
            'averageLineLabel' => '2009-18 average',
            'averageLineValue' => 708,
        ], 
        '2_6' => [
            'label' => 'Total inflows', 
            'subtitle' => 'In total,  how many immigrants would be estimated to come to the EU-28 in 2030 in each scenario?', 
            'min' => 0, 
            'max' => 5,
            'unit' => 'millions', 
            'averageLineLabel' => '2008-17 average',
            'averageLineValue' => 1.9,
        ], 

        '3_5' => [
            'label' => 'Relative probability of migration scenarios', 
            'subtitle' => 'What is the likelihood of each of the scenarios becoming a reality in 2030 measured by a percentage between 0 (very unlikely) and 100 (very likely)?',
            'min' => 0, 
            'max' => 100,
            'unit' => 'percentage'
        ],

    ],

    'dataStructure' => [
        'scenarios' => [
            1 => [
                'id' => 1,
                'label' => '1: Econ. convergence and unilateralism', 
                'source_key' => '1: Econ. convergence and unilateralism', 
                'violinColor' => '#1EA0EB',
            ],
            2 => [
                'id' => 2,
                'label' => '2: Econ. convergence and multilateralism', 
                'source_key' => '2: Econ. convergence and multilateralism', 
                'violinColor' => '#00BC0A',
            ],
            3 => [
                'id' => 3,
                'label' => '3: Econ. divergence and unilateralism', 
                'source_key' => '3: Econ. divergence and unilateralism', 
                'violinColor' => '#D3D613',
            ],
            4 => [
                'id' => 4,
                'label' => '4: Econ. divergence and multilateralism', 
                'source_key' => '4: Econ. divergence and multilateralism', 
                'violinColor' => '#EA1E1F',
            ],
        ],
        'waves' => [
            1 => [
                'label' => 'Round 1',
                // as it appears in the source XLSX file, used for import mapping 
                'source_key' => 'Round 1', 
            ],
            2 => [
                'label' => 'Round 2',
                'source_key' => 'Round 2', 
            ],
            // 3 => [
            //     'label' => 'Round 3',
            //     'source_key' => 'Round 3', 
            // ],
        ],
        'types' => [
            // 1 => [
            //     'label' => 'Confidence in estimation',
            //     'source_key' => 'Confidence in estimation', 
            //     'variables' => [
            //         1 => 'First-time asylum applications',
            //         2 => 'High-skilled inflows',
            //         3 => 'Irregular border crossings',
            //         4 => 'Labour inflows',
            //         6 => 'Total inflows',
            //     ],
            // ],
            2 => [
                'label' => 'Estimation of inflows',
                'source_key' => 'Estimation of inflows', 
                'variables' => [
                    1 => 'First-time asylum applications',
                    2 => 'High-skilled inflows',
                    3 => 'Irregular border crossings',
                    4 => 'Labour inflows',
                    6 => 'Total inflows',
                ],
            ],
            3 => [
                'label' => 'Likelihood of scenarios',
                'source_key' => 'Probability of scenarios', 
                'variables' => [
                    5 => 'Likelihood of scenarios',
                ],
            ],
        ],

        // as it appears in the source XLSX file, used for import mapping 
        'variables' => [
            1 => 'First-time asylum applications',
            2 => 'High-skilled inflows',
            3 => 'Irregular border crossings',
            4 => 'Labour inflows',
            5 => 'Probability of scenarios',
            6 => 'Total inflows',
        ], 

        'residence_in_eu_28' => [
            1 => [
                'label' => 'Inside the EU-28',
                'source_key' => 'Yes', 
            ],
            2 => [
                'label' => 'Outside the EU-28',
                'source_key' => 'No', 
            ],
        ],
        
        'expert_countries' => [
            1 => 'Australia',
            2 => 'Austria',
            3 => 'Belgium',
            4 => 'Canada',
            5 => 'Colombia',
            6 => 'Costa Rica',
            7 => 'Croatia',
            8 => 'Czechia',
            9 => 'El Salvador',
            10 => 'Estonia',
            11 => 'Finland',
            12 => 'France',
            13 => 'Germany',
            14 => 'Ghana',
            15 => 'Greece',
            16 => 'Indonesia',
            17 => 'Ireland',
            18 => 'Italy',
            19 => 'Jamaica',
            20 => 'Kenya',
            21 => 'Luxembourg',
            22 => 'Madagascar',
            23 => 'Malta',
            24 => 'Mexico',
            25 => 'Morocco',
            27 => 'Namibia',
            28 => 'Netherlands',
            29 => 'New Zealand',
            30 => 'Nigeria',
            31 => 'Norway',
            32 => 'Panama',
            33 => 'Philippines',
            34 => 'Poland',
            35 => 'Portugal',
            36 => 'Qatar',
            37 => 'Serbia',
            38 => 'Spain',
            39 => 'Sweden',
            40 => 'Switzerland',
            41 => 'Thailand',
            42 => 'Tunisia',
            43 => 'Turkey',
            44 => 'United Kingdom',
            45 => 'United States',
            46 => 'NA',
        ],
        'expert_groups' => [
            3 => 'Practitioner (civil servant, policy-maker)',
            4 => 'Scholar (university professor, researcher)',
            2 => 'Other',
            5 => 'NA',
        ],
        'expert_experiences' => [
            1 => 'Drivers',
            2 => 'Forecasting',
            3 => 'Area expert',
            4 => 'Scenarios',
            6 => 'Others',
            7 => 'NA',
        ],
        'expert_academics' => [
            6 => 'Political science',
            8 => 'Sociology',
            1 => 'Demography',
            2 => 'Economics',
            3 => 'Law',
            5 => 'Others',
            9 => 'NA',
        ],
        'expert_regions' => [
            1 => 'Africa',
            2 => 'Americas',
            3 => 'Asia',
            4 => 'Europe',
            6 => 'Oceania',
            7 => 'NA',
        ],
        'years_cat' => [
            0 => '0 - 4', 
            1 => '5 - 9', 
            2 => '10 - 14', 
            3 => '15 - 19', 
            4 => '>=20', 
        ],
        'panel' => [
            0 => 0, 
            1 => 1,
        ],
    ],
];
