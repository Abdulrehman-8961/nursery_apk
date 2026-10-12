<?php

return [
    'recurring' => [
        'daily' => [
            'title' => 'Daily Risk Assessment',
            'frequency' => 'Every day',
            'categories' => [
                'Opening Checks' => [
                    'Fire exits clear', 'Fire doors operational', 'Windows secure', 'Doors and locks operational',
                    'Room temperature suitable', 'Lighting operational', 'Floors free from hazards',
                    'Furniture safe and secure', 'Toys and resources checked', 'Damaged equipment removed',
                    'Cleaning products stored safely', 'First aid box available', 'Emergency contact information available',
                ],
                'Indoor Environment' => [
                    'Baby equipment checked', 'Sleep area safe', 'Bedding clean', 'No choking hazards',
                    'Electrical equipment safe', 'Blind cords secured', 'Toilets clean and stocked',
                    'Handwashing facilities available', 'Nappy changing area clean',
                ],
                'Outdoor Area' => [
                    'Garden gate secure', 'Fencing secure', 'Outdoor surfaces safe', 'Outdoor equipment checked',
                    'Litter removed', 'Sand and water play checked', 'Weather conditions suitable',
                    'Sun protection available', 'Plants checked for hazards',
                ],
                'Children & Daily Care' => [
                    'Attendance register completed', 'Children signed in/out', 'Allergies checked',
                    'Medication requirements reviewed', 'Individual risk plans reviewed', 'Ratios maintained', 'Visitors recorded',
                ],
            ],
        ],
        'weekly' => [
            'title' => 'Weekly Risk Assessment',
            'frequency' => 'Every week',
            'categories' => [
                'Indoor Checks' => [
                    'Toys inspected', 'Furniture inspected', 'Storage areas checked', 'Cupboards and drawers checked',
                    'Baby equipment inspected', 'Cleaning routines reviewed', 'Infection control reviewed',
                ],
                'Outdoor Checks' => [
                    'Climbing equipment inspected', 'Bikes and ride-on toys inspected', 'Outdoor storage checked',
                    'Garden maintained', 'Fencing inspected', 'Gates and catches inspected',
                ],
                'Safety & Compliance' => [
                    'Accident records reviewed', 'Incident records reviewed', 'Safeguarding concerns reviewed',
                    'First aid supplies checked', 'Emergency procedures reviewed', 'Staff aware of safety procedures',
                ],
            ],
        ],
        'monthly' => [
            'title' => 'Monthly Risk Assessment',
            'frequency' => 'Every month',
            'categories' => [
                'Equipment' => [
                    'Equipment inspection completed', 'Cots checked', 'Highchairs checked', 'Pushchairs checked',
                    'Safety gates checked', 'Electrical equipment checked', 'Unsafe equipment removed',
                ],
                'Health & Safety' => [
                    'Accident trends reviewed', 'Incident trends reviewed', 'Risk assessments reviewed',
                    'Cleaning products stored safely', 'Food storage checked', 'Fridge temperatures checked', 'Kitchen safety reviewed',
                ],
                'Safeguarding' => [
                    'Visitor records reviewed', 'Confidentiality procedures reviewed', 'Photo permissions reviewed',
                    'Safeguarding information current',
                ],
                'Staff' => [
                    'Training records reviewed', 'First Aid certificates checked', 'Safeguarding training checked',
                    'Staffing ratios reviewed', 'Staff facilities reviewed',
                ],
            ],
        ],
        'annual' => [
            'title' => 'Annual Risk Assessment',
            'frequency' => 'Every year',
            'categories' => [
                'Premises' => [
                    'Full premises inspection', 'Fire risk assessment review', 'Security review',
                    'Emergency evacuation review', 'Lockdown procedure review', 'Lone working review',
                ],
                'Policies' => [
                    'Safeguarding Policy', 'Health & Safety Policy', 'Fire Safety Policy', 'Medication Policy',
                    'Behaviour Policy', 'Complaints Policy', 'SEND Policy', 'Equality Policy',
                    'Data Protection Policy', 'Risk Assessment Policy',
                ],
                'Equipment' => ['Full equipment audit', 'Outdoor equipment review', 'Furniture review', 'Safety equipment review'],
                'Staff' => [
                    'Staff suitability checks', 'DBS monitoring', 'Training needs review',
                    'Supervision records review', 'Staff wellbeing review',
                ],
                'Children' => [
                    'Individual risk assessments reviewed', 'SEND support plans reviewed', 'Medical care plans reviewed',
                    'Allergy plans reviewed', 'Emergency contacts reviewed',
                ],
            ],
        ],
    ],
    'additional' => [
        'child-specific' => [
            'label' => 'Child Specific',
            'types' => ['allergy' => 'Allergy', 'asthma' => 'Asthma', 'epilepsy' => 'Epilepsy', 'dietary-requirements' => 'Dietary Requirements', 'mobility-needs' => 'Mobility Needs', 'behaviour-support' => 'Behaviour Support', 'medication' => 'Medication', 'send-support' => 'SEND Support'],
        ],
        'activities' => [
            'label' => 'Activities',
            'types' => ['cooking' => 'Cooking', 'baking' => 'Baking', 'water-play' => 'Water Play', 'sand-play' => 'Sand Play', 'messy-play' => 'Messy Play', 'gardening' => 'Gardening', 'trips-outings' => 'Trips & Outings', 'visitors' => 'Visitors', 'sleep-routines' => 'Sleep Routines'],
        ],
        'events' => [
            'label' => 'Events',
            'types' => ['new-equipment' => 'New Equipment', 'building-work' => 'Building Work', 'staff-changes' => 'Staff Changes', 'new-child-starting' => 'New Child Starting', 'after-accident' => 'After Accident', 'after-complaint' => 'After Complaint', 'after-safeguarding-concern' => 'After Safeguarding Concern'],
        ],
    ],
    'additional_items' => [
        'The specific hazard, need or change has been clearly described',
        'Children and adults who may be affected have been identified',
        'Existing controls and supervision arrangements have been reviewed',
        'Additional controls or reasonable adjustments have been recorded',
        'Emergency, communication and consent arrangements have been checked',
        'A responsible person and review point have been agreed',
    ],
];
