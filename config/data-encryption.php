<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Personal data encryption key
    |--------------------------------------------------------------------------
    |
    | A base64-encoded 32-byte key used for reversible encryption of names,
    | emails, dates and notes. Generate with:
    |     echo "base64:$(openssl rand -base64 32)"
    |
    | Keep this key safe: losing it means the stored data cannot be decrypted.
    |
    */

    'key' => env('DATA_ENCRYPTION_KEY'),

];
