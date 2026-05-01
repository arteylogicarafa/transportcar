<?php
$_GET['id'] = 47;
// We need to capture the output so it doesn't flood the terminal
ob_start();
include 'reserva_form.php';
$output = ob_get_clean();

// Check if $reserva is set at the end of the execution (it's global)
if (isset($reserva)) {
    echo "Reserva is set!\n";
    print_r($reserva);
} else {
    echo "Reserva is NOT set!\n";
}
echo "Editar is: " . ($editar ? 'true' : 'false') . "\n";
