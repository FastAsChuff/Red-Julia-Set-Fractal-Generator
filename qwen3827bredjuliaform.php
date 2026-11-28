<?php
// generate_fractal.php

// Define expected fields
$fields = ['creal', 'cimag', 'xstart', 'xend', 'ystart', 'height', 
'width'];

// Validate all inputs are numeric and cast to float
$validated = [];
foreach ($fields as $field) {
    if (!isset($_POST[$field]) || !is_numeric($_POST[$field])) {
        http_response_code(400);
        die("Error: invalid or missing value for '$field'.");
    }
    $validated[$field] = floatval($_POST[$field]);
}

// Sanity checks for dimensions
if ($validated['height'] <= 0 || $validated['width'] <= 0) {
    http_response_code(400);
    die("Error: height and width must be positive numbers.");
}

// Build the command string
$command = sprintf(
    "/var/www/julia/redjulia.bin %s %s %s %s %s %s %s && /var/www/julia/copyjulia.sh\n",
    $validated['creal'],
    $validated['cimag'],
    $validated['xstart'],
    $validated['xend'],
    $validated['ystart'],
    $validated['height'],
    $validated['width']
);

// Open socket to the fractal service
$host = '127.0.0.1';
$port = 8181;

$socket = @fsockopen($host, $port, $errno, $errstr, 5);
if ($socket === false) {
    http_response_code(502);
    die("Error: could not connect to fractal service on port $port 
($errstr).");
}

// Give the service up to 30 seconds to generate the image
socket_set_timeout($socket, 30);

// Send the command string
$result = fwrite($socket, $command);
if ($result === false) {
    fclose($socket);
    http_response_code(502);
    die("Error: failed to send command to fractal service.");
}

// Read the response (may contain multiple lines or partial data)
$response = '';
while (!feof($socket)) {
    $line = fgets($socket);
    if ($line === false) {
        break; // timeout or read error
    }
    $response .= $line;
}
fclose($socket);

// Check the response
$response = trim($response);
$strlenresponse = strlen($response);
$responseOK = '';
if ($strlenresponse >= 2) {
  $responseOK = substr($response, $strlenresponse - 2,2);
}
if ($responseOK === 'OK') {
    // Redirect the user to the generated image
    header('Location: juliaset.jpg');
    exit;
} else {
    http_response_code(502);
    die('Error creating fractal image'."\n".$response);
}
?>

