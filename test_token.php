<?php
// diagnostico.php
$token = '1780738.1h4xrRENw4pLZTLUWgCu1mMZWgmIetkdBq';
$tel   = '584247774919';

$ch = curl_init("https://ap.whapify.ai/api/contacts/{$tel}");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => [
        'X-ACCESS-TOKEN: ' . $token,
        'Accept: application/json',
    ],
]);
$resp = curl_exec($ch);
echo "GET contacto: $resp\n\n";