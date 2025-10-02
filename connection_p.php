<?php
$database = 'mvrdb4w';
$database2 = 'mvrdb2w';
$user = 'dashboard2';
$password = '6d6v3Y8FcaPh';


$hostname = "192.168.22.138";
$port     = 50000;         

$conn_string = "DRIVER={IBM DB2 ODBC DRIVER};AUTHENTICATION=SERVER;DATABASE=$database;" .
                "HOSTNAME=$hostname;PORT=$port;PROTOCOL=TCPIP;UID=$user;PWD=$password;";       
$conn = db2_connect($conn_string, '', '');                                             //4w database connection
$conn_string2 = "DRIVER={IBM DB2 ODBC DRIVER};AUTHENTICATION=SERVER;DATABASE=$database2;" .
                 "HOSTNAME=$hostname;PORT=$port;PROTOCOL=TCPIP;UID=$user;PWD=$password;";               //2w database connection
$conn2 = db2_connect($conn_string2, '', '');

if (!$conn || !$conn2) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode([
        'error' => 'Database connection failed',
        'details' => db2_conn_errormsg()
    ]);
    exit;
}
?>