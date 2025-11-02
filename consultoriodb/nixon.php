<?php

// 1. Definir la contraseña del usuario (la que viene del formulario de registro o login)
$password_simple = "admin123";

// 2. CREACIÓN DEL HASH (Para guardar en la base de datos)
// PASSWORD_DEFAULT asegura que PHP siempre use el algoritmo de hashing más fuerte y recomendado.
$password_hash = password_hash($password_simple, PASSWORD_DEFAULT);

echo "Contraseña Original: " . $password_simple . "\n";
echo "Hash Generado (para DB): " . $password_hash . "\n\n";

// --- SIMULACIÓN DE LOGIN O VERIFICACIÓN ---

// 3. Verificación del Hash (Al momento del Login)
// La función password_verify() compara la contraseña simple (input) con el hash almacenado (DB)
// y retorna TRUE si coinciden. Es la ÚNICA forma correcta de verificar.

$password_ingresada_login = "miContraseñaSecreta123"; // Contraseña que ingresa el usuario
$hash_almacenado = $password_hash; // Hash recuperado de la columna 'password_hash'

if (password_verify($password_ingresada_login, $hash_almacenado)) {
    echo "¡VERIFICACIÓN EXITOSA! El usuario puede acceder.";
    // Aquí iría la lógica para iniciar sesión.
} else {
    echo "¡ERROR DE VERIFICACIÓN! Contraseña incorrecta.";
    // Aquí iría la lógica para denegar el acceso.
}

?>