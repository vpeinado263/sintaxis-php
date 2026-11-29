<?php
echo "<h1>ENFER-DATS</h1>";
echo "<h2>Trabajo Práctico - Semana 10</h2>";
echo "<h3>Script: Validación de Edad</h3>";
echo "<hr>";

// Uso de Variables
$paciente = "NN";
$edad = 72;

echo "<h3>Validación de Edad del Paciente</h3>";
echo "Paciente: $paciente <br>";
echo "Edad: $edad años <br><br>";

// Estructura condicional
if ($edad >= 18) {
    echo "<strong>Resultado:</strong> Paciente mayor de edad.";
} else {
    echo "<strong>Resultado:</strong> Paciente menor de edad.";
}

?>