<?php
declare(strict_types=1);

// Grouping is shared by the owner forms and the defaults for older installations.
function layout_fields(): array {
    return [
        'Identity' => [
            'brand' => 'Mohammad Moin', 'name' => 'Mohammad Moin Uddin Moin',
            'role' => 'Software developer', 'location' => 'Bangladesh',
            'availability' => 'Open to software engineering opportunities',
        ],
        'Introduction' => [
            'headline' => 'Software for the web', 'headline_accent' => '& applied AI.',
            'education' => 'B.Sc. in Computer Science & Engineering',
            'institution' => 'Khulna University of Engineering & Technology',
        ],
        'Sections and navigation' => [
            'work_label' => 'Projects', 'work_heading' => 'Selected projects', 'additional_heading' => 'Additional projects',
            'work_intro' => 'A selection of my work across web applications, developer tools, and machine learning.',
            'expertise_label' => 'Skills', 'expertise_heading' => 'Technical expertise',
            'about_label' => 'About', 'about_heading' => 'Behind the projects',
            'contact_label' => 'Contact', 'contact_heading' => 'Get in touch.',
            'work_button' => 'Explore projects', 'resume_button' => 'View résumé',
        ],
    ];
}

function default_sections(): array {
    return [
        ['title' => 'Web development', 'text' => 'Responsive interfaces and the systems behind them.', 'detail' => 'React, JavaScript, PHP, Node.js'],
        ['title' => 'Applied AI & data', 'text' => 'Working with models and evaluating their predictions.', 'detail' => 'Python, TensorFlow, Scikit-learn, OpenCV'],
        ['title' => 'Engineering foundations', 'text' => 'Algorithms, data structures, and maintainable software.', 'detail' => 'C++, Java, SQL, Git'],
    ];
}

function project_case_fields(): array {
    return ['objective' => 'Objective', 'approach' => 'Technical approach', 'architecture' => 'System architecture',
        'features' => 'Key features', 'contribution' => 'Individual contribution', 'challenges' => 'Implementation challenges',
        'status' => 'Project status'];
}

