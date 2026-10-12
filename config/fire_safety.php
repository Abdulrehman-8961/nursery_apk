<?php

return [
    'map_fields' => [
        'main_exit' => 'Main exit',
        'alternative_exit' => 'Alternative emergency exit',
        'evacuation_routes' => 'Evacuation routes',
        'assembly_point' => 'Assembly point',
        'fire_alarm_points' => 'Fire alarm points',
        'fire_extinguishers' => 'Fire extinguishers',
        'first_aid_point' => 'First aid point',
        'special_assistance_areas' => 'Areas requiring special assistance',
    ],

    'procedure' => [
        'instructions' => "Raise the alarm and prioritise the safe evacuation of all children. Use the nearest safe, clearly signed exit and move directly to the site-specific assembly point. Take the attendance register and confirm that every child, staff member and visitor is accounted for. Call the fire and rescue service once everyone is safely outside, contact parents where required, and do not re-enter until authorised.",
        'staff_responsibilities' => "Keep door keys and a working mobile phone readily accessible. Each practitioner evacuates their allocated key children and supports anyone who needs special assistance. The designated person takes the register, checks headcounts at the assembly point and reports the result to the person in charge.",
        'risk_notes' => "Test smoke alarms regularly, keep all fire exits and evacuation routes clear, review the escape route after any site or layout change, practise fire drills with the children, and retain a written record of every drill and follow-up action.",
        'reference_image' => 'images/fire-safety/fire-evacuation-procedure-reference.jpg',
    ],

    'risk_items' => [
        ['hazard' => 'Curtain strings', 'risk' => 'Children can wrap curtain strings around their necks.', 'control' => 'Keep or cut strings very short so children cannot reach them.'],
        ['hazard' => 'Heater', 'risk' => 'A hot heater can cause burns.', 'control' => 'Ensure the heater is guarded, supervised and never becomes dangerously hot.'],
        ['hazard' => 'Sharp knives and cleaning materials', 'risk' => 'Children can cut themselves or swallow harmful cleaning products.', 'control' => 'Store knives and cleaning materials on a high, locked shelf out of children\'s reach.'],
        ['hazard' => 'Fire exit signs', 'risk' => 'Missing or unclear signs can delay evacuation.', 'control' => 'Display clear, glow-in-the-dark fire exit signs above the front and alternative exit doors.'],
        ['hazard' => 'Kettle', 'risk' => 'Hot water and the kettle can cause serious burns.', 'control' => 'Keep the kettle at the back of the kitchen worktop with its lead out of reach.'],
        ['hazard' => 'Stairs', 'risk' => 'Children can trip or fall on the stairs.', 'control' => 'Supervise children whenever they use the stairs.'],
        ['hazard' => 'Stairs leading to basement', 'risk' => 'Children can trip or fall down the basement stairs.', 'control' => 'Fit and use a secure stair gate at the top of the stairs.'],
        ['hazard' => 'Low cupboards in the second room', 'risk' => 'Children can access unsafe items or be hurt by falling contents.', 'control' => 'Fit child locks or secure the handles so children cannot open the cupboards.'],
        ['hazard' => 'Glass doors', 'risk' => 'Glass can shatter and cause injury.', 'control' => 'Use toughened, safety-marked or shatter-resistant glass and check it regularly.'],
        ['hazard' => 'Hot water in bathroom', 'risk' => 'Hot water can cause burns.', 'control' => 'Keep hot-water controls out of children\'s reach and control the water temperature.'],
        ['hazard' => 'Toilet hygiene', 'risk' => 'Children can catch infections from germs on the toilet.', 'control' => 'Clean the toilet every day with an appropriate disinfectant.'],
        ['hazard' => 'Toilet height', 'risk' => 'Shorter children can fall when getting on or off the toilet.', 'control' => 'Place a suitable child step directly in front of the toilet and supervise as needed.'],
        ['hazard' => 'Toilet brush', 'risk' => 'The brush may carry germs or cleaning chemicals.', 'control' => 'Keep it inaccessible and never leave children unattended in the bathroom.'],
        ['hazard' => 'Changing station', 'risk' => 'Children can fall from the changing surface.', 'control' => 'Never leave a child unattended on the changing station.'],
        ['hazard' => 'Fire', 'risk' => 'Fire can cause smoke inhalation, burns, injury or death.', 'control' => 'Check smoke alarms regularly and maintain clear, practised evacuation routes.'],
        ['hazard' => 'Walking through kitchen to reach garden', 'risk' => 'Children can touch hot, sharp or otherwise dangerous kitchen items.', 'control' => 'Keep the kitchen safe and escort children through it under direct supervision.'],
    ],
];
