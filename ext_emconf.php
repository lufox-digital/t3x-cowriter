<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

$EM_CONF[$_EXTKEY] = [
    'title'          => 'AI Cowriter',
    'description'    => 'Helps editors write, revise and translate content with AI, and suggests page titles, URLs, SEO and social media texts. Image generation, tabs or accordions and audience variants can be switched on. Requires Composer.',
    'category'       => 'be',
    'author'         => 'Team der Lufox Digital GmbH',
    'author_email'   => '',
    'author_company' => 'Lufox Digital GmbH',
    'version'        => '3.28.14',
    'state'          => 'stable',
    'constraints'    => [
        'depends' => [
            'php'          => '8.2.0-8.9.99',
            'typo3'        => '13.4.0-14.99.99',
            'rte_ckeditor' => '13.4.0-14.99.99',
            'nr_llm'       => '0.43.9-0.56.99',
        ],
        'conflicts' => [],
        'suggests'  => [
            'contexts' => '5.0.4-5.99.99',
        ],
    ],
];
