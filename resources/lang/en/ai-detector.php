<?php

// The strings of the entry. The ones in "ui" go to the browser as they are; :name and {0} are filled in there.
return [
    'ui' => [
        'ai_text' => 'AI text :percent%',
        'to_rewrite' => ':count to rewrite ↓',
        'badge_hint' => 'An orange bar or tint marks text that reads as AI-written: rewrite it. Yellow: the detectors disagree, reread. Hover a passage for a hint; click to jump to the next orange passage.',
        'not_run' => 'AI check: not run yet',
        'stale' => 'Text changed since the check: recheck',
        'too_short' => 'AI check: too little text',
        'english_only' => 'AI check: English only',
        'failed' => 'AI check failed',
        'checked' => 'Checked :when',
        'recheck' => 'Recheck',
        'checking' => 'Checking…',
        'marks_view' => 'Marks view',
        'highlight' => 'Highlight passages',
        'bars' => 'Side bars only',
        'off' => 'Hide marks',
        'likely_ai' => 'Likely AI',
        'likely_human' => 'Likely human',
        'unsure' => 'Unsure',
        'one_word' => '1 word',
        'words' => '{0} words',
        'share_ai' => 'AI {0}%',
        'share_human' => 'Human {0}%',
    ],

    'errors' => [
        '401' => 'The AI check needs a valid AssetFeed API key.',
        '402' => 'Not enough credits for this check.',
        '429' => 'Too many checks at once. Try again in a minute.',
        '503' => 'The detector is busy, try again in a minute.',
        'unreachable' => 'Could not reach the AI detector.',
        'too_long' => 'This text is too long to check.',
    ],
];
