<?php

/*
|--------------------------------------------------------------------------
| Selera platform
|--------------------------------------------------------------------------
|
| Settings of the platform itself, not of a single restaurant. Contact
| details left empty are not shown on the landing page.
|
*/

return [

    'contact_email' => env('SELERA_CONTACT_EMAIL'),

    // As people write it, e.g. 0812-3456-7890 or +62 812 3456 7890.
    'contact_whatsapp' => env('SELERA_CONTACT_WHATSAPP'),

];
