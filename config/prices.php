<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Price Uploads
    |--------------------------------------------------------------------------
    |
    | Weekly Excel price files are kept on this disk as history. The disk must
    | be local: the spreadsheet reader opens the stored file by its path.
    |
    */

    'disk' => env('PRICES_DISK', 'local'),

    'directory' => 'price-uploads',

    'max_upload_kilobytes' => (int) env('PRICES_MAX_UPLOAD_KILOBYTES', 40960),

    /*
    |--------------------------------------------------------------------------
    | Search
    |--------------------------------------------------------------------------
    |
    | similarity_threshold: minimal pg_trgm whole-word similarity of the query
    | to a product name or active ingredient; spaces are also ignored, so
    | «ношпа» finds «Но-шпа».
    | relative_gap: once a close match is found, products scoring more than
    | this below it are left out, so a cheaper look-alike cannot win.
    | skeleton_score: the score of a name whose consonants start with the
    | query's consonants, which catches typos in vowels («анолгин»).
    | suggestion_threshold: how close a name must be to be suggested when
    | the search finds nothing.
    | min_query_length: shorter queries match nearly every product.
    | autocomplete: how many names the search box suggests while typing.
    | corrected_below: when the best match scores below this, the query
    | was most likely misspelt and the page says which name it showed.
    | popular: queries offered on the empty search page.
    | stale_after_days: older prices get a warning on the search page.
    | offers_per_variant: how many of the cheapest pharmacies «Где дешевле»
    | shows for each variant (dosage form, dose, pack size) of a drug.
    | dates: how many of the last published uploads (dates of observation)
    | the search compares, the active one being the last.
    | positions_shown: the most positions the results table lists.
    |
    */

    'search' => [
        'similarity_threshold' => (float) env('PRICES_SEARCH_THRESHOLD', 0.4),
        'relative_gap' => 0.15,
        'skeleton_score' => 0.6,
        'suggestions' => 5,
        'suggestion_threshold' => 0.3,
        'min_query_length' => 2,
        'autocomplete' => 8,
        'corrected_below' => 0.75,
        'popular' => ['цитрамон', 'парацетамол', 'азитромицин', 'но-шпа', 'аналгин', 'амоксициллин', 'ибупрофен', 'омепразол'],
        'stale_after_days' => 7,
        'offers_per_variant' => 3,
        'dates' => 4,
        'positions_shown' => 150,
    ],

    /*
    |--------------------------------------------------------------------------
    | Analytics
    |--------------------------------------------------------------------------
    |
    | own_pharmacy: the sheet name of our own price list. Its prices are shown
    | apart and never count as a market source.
    | review_min_score: candidate pairs of positions offered for review score
    | at least this (trigram similarity of the names, in percent; 98 for one
    | name whose other position only leaves out the form or the dose).
    | bulk_max_names: names one bulk price request may hold; the page sends a
    | long list in parts of this size.
    |
    */

    'analytics' => [
        'own_pharmacy' => env('PRICES_OWN_PHARMACY', 'HayyrlyDerman'),
        'per_page' => 100,
        'market_per_page' => 40,
        'review_per_page' => 12,
        'review_min_score' => 60,
        'bulk_max_names' => 200,
        'bulk_candidates' => 8,
        'cache_hours' => 24,
    ],

    'history' => [
        // How many of the last published uploads (weeks) the price history shows.
        'uploads' => 8,
    ],

];
