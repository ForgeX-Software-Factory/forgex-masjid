<?php

return [

    /*
    | Verbatim ayah text (Tanzil Uthmani 1.1, CC BY 3.0) shown for the opening
    | and closing ayahs of khatmah schedule rows. Off by default: per
    | docs/09-QURAN-TEXT-AND-FONT.md it may only be enabled for a release once
    | the approved font is bundled and the text has passed reviewer QA.
    */
    'text' => [
        'enabled' => (bool) env('QURAN_TEXT_ENABLED', false),
        'path' => resource_path('quran/tanzil/quran-uthmani.xml'),
        'sha256' => 'c5052534d63d3856ce25413ff464d0b609f90169a202a1615aa8707efec81244',
        'attribution' => [
            'source' => 'Tanzil Project',
            'url' => 'https://tanzil.net',
            'license' => 'CC BY 3.0',
        ],
    ],

];
