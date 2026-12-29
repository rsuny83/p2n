<?php

return [

    'minimum_age' => 18,

    'maximum_age' => 80,

    /*
    | Places offered in the location dropdown. People can also type another one.
    */

    'cities' => [
        'Aberdeen', 'Belfast', 'Birmingham', 'Blackburn', 'Bolton', 'Bradford', 'Brighton', 'Bristol',
        'Burnley', 'Bury', 'Cambridge', 'Cardiff', 'Coventry', 'Crawley', 'Derby', 'Dewsbury', 'Dudley',
        'Dundee', 'Edinburgh', 'Exeter', 'Glasgow', 'Gloucester', 'Halifax', 'High Wycombe', 'Huddersfield',
        'Hull', 'Leeds', 'Leicester', 'Liverpool', 'London', 'Luton', 'Manchester', 'Middlesbrough',
        'Milton Keynes', 'Newcastle upon Tyne', 'Newport', 'Northampton', 'Norwich', 'Nottingham', 'Oldham',
        'Oxford', 'Peterborough', 'Plymouth', 'Portsmouth', 'Preston', 'Reading', 'Rochdale', 'Rotherham',
        'Sheffield', 'Slough', 'Southampton', 'Stockton-on-Tees', 'Stoke-on-Trent', 'Sunderland', 'Swansea',
        'Swindon', 'Telford', 'Wakefield', 'Walsall', 'Watford', 'Woking', 'Wolverhampton', 'York',
    ],

    /*
    | Towns that count as near each other in the search and in match scores.
    */

    'regions' => [
        'Scotland' => ['Aberdeen', 'Dundee', 'Edinburgh', 'Glasgow'],
        'Northern Ireland' => ['Belfast'],
        'Wales' => ['Cardiff', 'Newport', 'Swansea'],
        'North East' => ['Middlesbrough', 'Newcastle upon Tyne', 'Stockton-on-Tees', 'Sunderland'],
        'North West' => ['Blackburn', 'Bolton', 'Burnley', 'Bury', 'Liverpool', 'Manchester', 'Oldham', 'Preston', 'Rochdale'],
        'Yorkshire' => ['Bradford', 'Dewsbury', 'Halifax', 'Huddersfield', 'Hull', 'Leeds', 'Rotherham', 'Sheffield', 'Wakefield', 'York'],
        'West Midlands' => ['Birmingham', 'Coventry', 'Dudley', 'Stoke-on-Trent', 'Telford', 'Walsall', 'Wolverhampton'],
        'East Midlands' => ['Derby', 'Leicester', 'Northampton', 'Nottingham'],
        'East' => ['Cambridge', 'Norwich', 'Peterborough'],
        'London and nearby' => ['Crawley', 'High Wycombe', 'London', 'Luton', 'Reading', 'Slough', 'Watford', 'Woking'],
        'South' => ['Brighton', 'Milton Keynes', 'Oxford', 'Portsmouth', 'Southampton'],
        'South West' => ['Bristol', 'Exeter', 'Gloucester', 'Plymouth', 'Swindon'],
    ],

    /*
    | What a match score is made of. The super admin sets the weights under Site rules.
    */

    'match_factors' => [
        'age' => 'Age',
        'location' => 'Location',
        'marital_status' => 'Marital status',
        'ethnicity' => 'Ethnic background',
        'education' => 'Education',
        'religious_practice' => 'Religious practice',
        'children' => 'Children',
        'relocate' => 'Moving home',
    ],

    /*
    | Answers people can choose from. Forms, validation and search filters all
    | read this list. Keys are stored in the database: change labels freely, but
    | keep a key once members have used it.
    */

    'options' => [
        'gender' => ['female' => 'Woman', 'male' => 'Man'],
        'marital_status' => [
            'never_married' => 'Never married',
            'divorced' => 'Divorced',
            'widowed' => 'Widowed',
            'annulled' => 'Annulled',
        ],
        'children' => [
            'none' => 'No children',
            'with_me' => 'Yes, living with me',
            'elsewhere' => 'Yes, living elsewhere',
        ],
        'ethnicity' => [
            'afghan' => 'Afghan',
            'african' => 'African',
            'arab' => 'Arab',
            'bangladeshi' => 'Bangladeshi',
            'caribbean' => 'Caribbean',
            'indian' => 'Indian',
            'kurdish' => 'Kurdish',
            'pakistani' => 'Pakistani',
            'persian' => 'Persian',
            'somali' => 'Somali',
            'south_east_asian' => 'South East Asian',
            'turkish' => 'Turkish',
            'white_british' => 'White British',
            'white_other' => 'White, other background',
            'mixed' => 'Mixed background',
            'other' => 'Another background',
        ],
        'education' => [
            'gcse' => 'GCSEs or equivalent',
            'a_level' => 'A levels or equivalent',
            'vocational' => 'Diploma or apprenticeship',
            'bachelors' => 'Bachelor\'s degree',
            'masters' => 'Master\'s degree',
            'doctorate' => 'Doctorate',
            'islamic' => 'Islamic studies',
            'other' => 'Something else',
        ],
        'residency' => [
            'citizen' => 'British or Irish citizen',
            'settled' => 'Settled status or ILR',
            'work_family' => 'Work or family visa',
            'student' => 'Student or graduate visa',
            'private' => 'Prefer not to say',
        ],
        'religious_practice' => [
            'very_practising' => 'Very practising',
            'practising' => 'Practising',
            'learning' => 'Learning and growing',
        ],
        'prayer' => [
            'five_daily' => 'Five times a day',
            'most' => 'Most prayers',
            'sometimes' => 'Sometimes',
            'working_on_it' => 'Working on it',
        ],
        'maslak' => [
            'sunni' => 'Sunni',
            'sunni_barelvi' => 'Sunni, Barelvi',
            'sunni_deobandi' => 'Sunni, Deobandi',
            'salafi' => 'Salafi or Ahle Hadith',
            'shia' => 'Shia',
            'muslim' => 'Just Muslim',
            'private' => 'Prefer not to say',
        ],
        'hijab_or_beard' => [
            'female' => [
                'hijab' => 'I wear hijab',
                'niqab' => 'I wear niqab',
                'sometimes' => 'Sometimes',
                'no' => 'I do not wear hijab',
            ],
            'male' => [
                'full_beard' => 'Full beard',
                'short_beard' => 'Short beard',
                'no' => 'No beard',
            ],
        ],
        'photo_privacy' => [
            'accepted' => 'People I accept',
            'members' => 'All members',
            'nobody' => 'Nobody',
        ],
        'smoking' => ['no' => 'I do not smoke', 'sometimes' => 'Occasionally', 'yes' => 'I smoke'],
        'relocate' => [
            'no' => 'No',
            'within_uk' => 'Within the UK',
            'abroad' => 'In the UK or abroad',
            'open' => 'We can decide together',
        ],
    ],

    /*
    | Short names of the questions, for places where a finished profile is shown.
    */

    'questions' => [
        'marital_status' => 'Marital status',
        'children' => 'Children',
        'ethnicity' => 'Ethnic background',
        'height_cm' => 'Height',
        'education' => 'Education',
        'occupation' => 'Occupation',
        'residency' => 'Status in the UK',
        'religious_practice' => 'Practice',
        'prayer' => 'Prayer',
        'maslak' => 'Maslak',
        'hijab_or_beard' => 'Hijab or beard',
        'smoking' => 'Smoking',
        'relocate' => 'Would move',
    ],

    /*
    | What each photo privacy choice means, shown next to the answer.
    */

    'report_reasons' => [
        'fake' => 'Not a real person, or not their own photos',
        'married' => 'Already married or not serious',
        'rude' => 'Rude or offensive',
        'indecent' => 'Indecent photos or messages',
        'money' => 'Asks for money',
        'misuse' => 'Misuses personal information',
        'casual' => 'Wants casual dating, not marriage',
        'other' => 'Something else',
    ],

    // Why the team suspends or removes an account. The member reads the reason in an email.
    'removal_reasons' => [
        'fake' => 'Fake or misleading information',
        'photos' => 'Inappropriate photos or content',
        'harassment' => 'Harassment or abusive behaviour',
        'scam' => 'Scams or asking for money',
        'misuse' => 'Misuse of personal information',
        'casual' => 'Casual dating instead of marriage',
        'repeated' => 'Repeated breaches of our rules',
        'request' => 'You asked us to close the account',
    ],

    'photo_privacy_hints' => [
        'accepted' => 'Photos open once interest is mutual.',
        'members' => 'Any approved member can see them.',
        'nobody' => 'Your profile is visible, your photos are blurred.',
    ],

];
