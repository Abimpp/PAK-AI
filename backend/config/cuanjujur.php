<?php
return [
    'key' => env('GEMINI_API_KEY'),
    'model' => env('GEMINI_MODEL', 'gemini-flash-lite-latest'),
    'fee' => (float) env('CJ_FEE', 0.20), // potongan aplikasi (0.20 = 20%)
    'cse_key' => env('GOOGLE_CSE_KEY'),
    'cse_cx' => env('GOOGLE_CSE_CX'),
];
