<?php
$content = file_get_contents('index-temp.js');
preg_match_all('/.{0,60}Nosotros limpiamos\. Tú disfrutas\..{0,60}/', $content, $matches);
foreach($matches[0] as $match) {
    echo "FOUND: " . htmlspecialchars($match) . "\n";
}
