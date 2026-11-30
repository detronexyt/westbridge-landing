<?php
// Copy to config.php in the folder "westbridge-private" ONE LEVEL ABOVE the web root
// (next to the public_html / domain folder, not inside it), then fill in the values.
// This file is never uploaded into the public folder.
return [
    // Enquiry form (api/contact.php)
    'contact_to'        => 'deals@wb-finance.pl',        // inbox(es) that receive enquiries, comma separated
    'contact_from'      => 'formularz@wb-finance.pl',    // an existing mailbox on this home.pl account
    'contact_from_name' => 'Westbridge Finance',
    'contact_bcc'       => '',                       // optional copy, e.g. for testing

    // LinkedIn posts (api/linkedin-*.php), fill in only once the LinkedIn app is ready
    'client_id'     => '',
    'client_secret' => '',
    'redirect_uri'  => 'https://wb-finance.pl/api/linkedin-auth.php',
    'org_id'        => '145195961',
    'api_version'   => '202511',
    'post_count'    => 3,
    'cache_ttl'     => 3600,
    'admin_key'     => '',   // long random string, used once to open linkedin-auth.php?key=...
];
