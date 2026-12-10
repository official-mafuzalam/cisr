<?php

$universityEmailDomains = array_map(
    static fn (string $domain): string => strtolower(trim($domain)),
    explode(',', (string) env('UNIVERSITY_EMAIL_DOMAINS', '')),
);

return [
    'university_email_domains' => array_values(array_filter($universityEmailDomains)),
];
