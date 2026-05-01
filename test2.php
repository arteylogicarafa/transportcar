<?php

$api_token = "1780738.1h4xrRENw4pLZTLUWgCu1mMZWgmIetkdBq";
$telefono  = "573133056428"; // sin + ni espacios

echo "<h2>PASO 1 - Crear contacto</h2>";

$ch = curl_init("https://ap.whapify.ai/api/contacts");
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_HTTPHEADER     => [
        "X-ACCESS-TOKEN: $api_token",
        "Content-Type: application/json"
    ],
    CURLOPT_POSTFIELDS => json_encode([
        "phone"      => $telefono,
        "first_name" => "Juan",
        "last_name"  => "Perez"
    ])
]);

$r1     = curl_exec($ch);
$http1  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err1   = curl_error($ch);
curl_close($ch);

echo "HTTP: <b>$http1</b><br>";
echo "cURL error: <pre>$err1</pre>";
echo "Raw: <pre>" . htmlspecialchars($r1) . "</pre>";

$data       = json_decode($r1, true);
$contact_id = $data['data']['id'] ?? null;

if (!$contact_id) {
    die("<div style='background:#f8d7da;padding:10px'>No se pudo obtener contact_id. Revisa la respuesta de arriba.</div>");
}

echo "<div style='background:#d4edda;padding:10px'>Contact ID obtenido: <b>$contact_id</b></div>";

echo "<h2>PASO 2 - Enviar hello_world (UTILITY, en_US)</h2>";

$ch = curl_init("https://ap.whapify.ai/api/contacts/$contact_id/send_content");
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_HTTPHEADER     => [
        "X-ACCESS-TOKEN: $api_token",
        "Content-Type: application/json"
    ],
    CURLOPT_POSTFIELDS => json_encode([
        "type"     => "whatsapp_template",
        "template" => "hello_world",
        "lang"     => "en_US"
    ])
]);

$r2    = curl_exec($ch);
$http2 = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err2  = curl_error($ch);
curl_close($ch);

echo "HTTP: <b>$http2</b><br>";
echo "cURL error: <pre>$err2</pre>";
echo "Raw: <pre>" . htmlspecialchars($r2) . "</pre>";

if ($http2 == 200) {
    echo "<div style='background:#d4edda;padding:10px'>
        <b>API respondió 200 OK</b><br>
        Revisa WhatsApp en el número: +$telefono<br>
        Puede tardar 1-2 minutos en llegar.
    </div>";
} else {
    echo "<div style='background:#f8d7da;padding:10px'>Error HTTP: $http2 — revisa Raw arriba</div>";
}
?>