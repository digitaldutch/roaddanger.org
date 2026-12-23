<?php

/**
 * A small proxy for the headless browser (see downloadUsingHeadlessBrowser in meta_parser_utils.php). Command line only.
 *
 * A web page can send the browser to any address: with a redirect, a script or a frame. The browser runs on the server,
 * so without this proxy a page could read internal services of the server. All traffic of the browser goes through this
 * proxy, which checks every host with checkPublicWebUrl and connects to the address that was checked.
 *
 * It listens on a free port of the computer itself, prints the port, and stops by itself after a while.
 */

if (PHP_SAPI !== 'cli') die('Script may only run from command line');

require_once __DIR__ . '/meta_parser_utils.php';

const PROXY_MAX_SECONDS = 75;
const PROXY_MAX_HEADER_BYTES = 65536;
const PROXY_MAX_BUFFER_BYTES = 1048576;
const PROXY_READ_BYTES = 65536;

/**
 * Connects to the host of a request, or returns null when the address is not allowed.
 */
function proxyConnect(string $url): mixed {
  static $checkedUrls = [];

  try {
    $checkedUrls[$url] ??= checkPublicWebUrl($url);
  } catch (InvalidArgumentException) {
    return null;
  }

  $ip = $checkedUrls[$url]['ips'][0];
  $address = 'tcp://' . (str_contains($ip, ':') ? "[$ip]" : $ip) . ':' . $checkedUrls[$url]['port'];
  $socket = @stream_socket_client($address, $errorCode, $errorText, 5);
  if ($socket === false) return null;

  stream_set_blocking($socket, false);
  return $socket;
}

/**
 * Handles the first request on a connection. Returns the socket of the website, or null when the request is refused.
 * $toServer gets the data that has to go to the website, $toClient the data for the browser.
 */
function proxyOpen(string $data, string &$toServer, string &$toClient): mixed {
  [$head, $body] = explode("\r\n\r\n", $data, 2);
  $lines = explode("\r\n", $head);
  [$method, $target, $version] = array_pad(explode(' ', array_shift($lines), 3), 3, 'HTTP/1.1');

  $socket = null;
  if ($method === 'CONNECT') {
    // https: the browser gets a tunnel to the website
    if (preg_match('/^(\[[0-9a-f:.]+\]|[^\/:@?#\[\]]+):443$/i', $target)) $socket = proxyConnect('https://' . $target . '/');
    if ($socket) {
      $toClient = "HTTP/1.1 200 Connection established\r\n\r\n";
      $toServer = $body;
    }
  } elseif (preg_match('/^(http:\/\/[^\/?#]+)(.*)$/i', $target, $match)) {
    $socket = proxyConnect($match[1] . '/');
    if ($socket) {
      // One request per connection: the next request can be for another website, which has to be checked too
      $lines = array_filter($lines, fn($line) => ! preg_match('/^(proxy-connection|connection|keep-alive):/i', $line));
      $path = str_starts_with($match[2], '/') ? $match[2] : '/' . $match[2];
      $toServer = "$method $path $version\r\n" . implode("\r\n", $lines) . "\r\nConnection: close\r\n\r\n" . $body;
    }
  }

  if (! $socket) $toClient = "HTTP/1.1 403 Forbidden\r\nContent-Length: 0\r\nConnection: close\r\n\r\n";
  return $socket;
}

$listener = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorText);
if ($listener === false) die("Proxy could not start: $errorText\n");
stream_set_blocking($listener, false);

$name = stream_socket_get_name($listener, false);
echo substr($name, strrpos($name, ':') + 1) . "\n";
flush();

// Each connection: client, server (null until the request is read), head, toServer, toClient, clientDone, serverDone
$connections = [];
$endTime = time() + PROXY_MAX_SECONDS;

while (time() < $endTime) {
  $read = [$listener];
  $write = [];
  foreach ($connections as $connection) {
    // Do not read more while the other side is slow
    if (! $connection->clientDone && strlen($connection->toServer) < PROXY_MAX_BUFFER_BYTES) $read[] = $connection->client;
    if ($connection->server && ! $connection->serverDone && strlen($connection->toClient) < PROXY_MAX_BUFFER_BYTES) $read[] = $connection->server;
    if ($connection->toClient !== '') $write[] = $connection->client;
    if ($connection->server && $connection->toServer !== '') $write[] = $connection->server;
  }

  $except = null;
  if (@stream_select($read, $write, $except, 1) === false) break;

  if (in_array($listener, $read, true)) {
    $client = @stream_socket_accept($listener, 0);
    if ($client) {
      stream_set_blocking($client, false);
      $connections[] = (object)['client' => $client, 'server' => null, 'head' => '', 'toServer' => '', 'toClient' => '', 'clientDone' => false, 'serverDone' => false];
    }
  }

  foreach ($connections as $key => $connection) {
    if (in_array($connection->client, $read, true)) {
      $data = (string)@fread($connection->client, PROXY_READ_BYTES);
      if ($data === '' && feof($connection->client)) {
        $connection->clientDone = true;
      } elseif ($connection->server) {
        $connection->toServer .= $data;
      } else {
        $connection->head .= $data;
        if (str_contains($connection->head, "\r\n\r\n")) {
          $connection->server = proxyOpen($connection->head, $connection->toServer, $connection->toClient);
          if (! $connection->server) $connection->clientDone = $connection->serverDone = true;
        } elseif (strlen($connection->head) > PROXY_MAX_HEADER_BYTES) {
          $connection->clientDone = true;
        }
      }
    }

    if ($connection->server && in_array($connection->server, $read, true)) {
      $data = (string)@fread($connection->server, PROXY_READ_BYTES);
      if ($data === '' && feof($connection->server)) $connection->serverDone = true;
      $connection->toClient .= $data;
    }

    if ($connection->toClient !== '' && in_array($connection->client, $write, true)) {
      $written = @fwrite($connection->client, $connection->toClient);
      if ($written === false) $connection->clientDone = true;
      else $connection->toClient = substr($connection->toClient, $written);
    }

    if ($connection->server && $connection->toServer !== '' && in_array($connection->server, $write, true)) {
      $written = @fwrite($connection->server, $connection->toServer);
      if ($written === false) $connection->serverDone = true;
      else $connection->toServer = substr($connection->toServer, $written);
    }

    // Ready when the website has sent everything, or when the browser closed the connection
    $browserGone = $connection->clientDone && ! $connection->serverDone;
    if ($browserGone || ($connection->serverDone && $connection->toClient === '')) {
      fclose($connection->client);
      if ($connection->server) fclose($connection->server);
      unset($connections[$key]);
    }
  }
}
