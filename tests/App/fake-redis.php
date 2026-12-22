<?php

declare(strict_types=1);

$server = stream_socket_server('tcp://127.0.0.1:0');
echo stream_socket_get_name($server, false)."\n";

while (true) {
    $client = @stream_socket_accept($server, 30);
    if (false === $client) {
        exit;
    }
    while (false !== $line = fgets($client)) {
        $words = [];
        for ($i = (int) substr($line, 1); $i > 0; --$i) {
            fgets($client);
            $words[] = trim((string) fgets($client));
        }
        file_put_contents($argv[1], implode(' ', $words)."\n", \FILE_APPEND);
        fwrite($client, 'PING' === strtoupper($words[0] ?? '') ? "+PONG\r\n" : "+OK\r\n");
    }
}
