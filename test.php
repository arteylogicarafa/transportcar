<?php
$token = "1780738.1h4xrRENw4pLZTLUWgCu1mMZWgmIetkdBq";
$phone = "584247774919";

// 1. OBTENER EL ID DEL CONTACTO
$ch = curl_init("https://ap.whapify.ai/api/contacts");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ["X-ACCESS-TOKEN: $token", "Content-Type: application/json"],
    CURLOPT_POSTFIELDS => json_encode(["phone" => $phone, "first_name" => "Test"])
]);
$res1 = json_decode(curl_exec($ch), true);
$id = $res1['data']['id'] ?? null;

// 2. ENVIAR EL MENSAJE SI TENEMOS EL ID
if ($id) {
    $url = "https://ap.whapify.ai/api/contacts/$id/send_content";
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        "type" => "whatsapp_template",
        "template" => "hello_world",
        "lang" => "en_US"
    ]));
    $res2 = curl_exec($ch);
    echo "Respuesta final: " . $res2;
} else {
    echo "No se pudo crear el contacto. Respuesta: " . json_encode($res1);
}

curl_close($ch);
?>