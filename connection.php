<?php
$database = 'mvrdb4w';
$database2 = 'mvrdb2w';
$user = 'db2inst1';
$password = 'sapphire';


$hostname = "192.168.22.148";
$port     = 50000;         

$conn_string = "DRIVER={IBM DB2 ODBC DRIVER};AUTHENTICATION=SERVER;DATABASE=$database;" .
                "HOSTNAME=$hostname;PORT=$port;PROTOCOL=TCPIP;UID=$user;PWD=$password;";       
$conn = db2_connect($conn_string, '', '');                                             //4w database connection
$conn_string2 = "DRIVER={IBM DB2 ODBC DRIVER};AUTHENTICATION=SERVER;DATABASE=$database2;" .
                 "HOSTNAME=$hostname;PORT=$port;PROTOCOL=TCPIP;UID=$user;PWD=$password;";               //2w database connection
$conn2 = db2_connect($conn_string2, '', '');

?>