<?php
/**
 * HTTPS JSON feed client.
 */
class KitchenImportFeedClient
{
    public function fetch($url, $timeout = 180)
    {
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) ||
            strtolower($parts['scheme']) !== 'https' || strtolower($parts['host']) !== 'mebel.com') {
            throw new InvalidArgumentException('Feed URL must be an HTTPS URL on mebel.com.');
        }

        $body = false;
        $status = 0;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_CONNECTTIMEOUT => 25,
                CURLOPT_TIMEOUT => max(30, (int)$timeout),
                CURLOPT_USERAGENT => 'MODX-Mebel-Kitchen-Importer/0.1',
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => array('Accept: application/json'),
            ));
            $body = curl_exec($ch);
            if ($body === false) {
                $message = curl_error($ch);
                curl_close($ch);
                throw new RuntimeException('Feed download failed: ' . $message);
            }
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
            curl_close($ch);
            $effective = parse_url($effectiveUrl);
            if (!is_array($effective) || !isset($effective['host']) || strtolower($effective['host']) !== 'mebel.com') {
                throw new RuntimeException('Feed redirect left the mebel.com host.');
            }
        } else {
            $context = stream_context_create(array(
                'http' => array(
                    'method' => 'GET',
                    'timeout' => max(30, (int)$timeout),
                    'ignore_errors' => true,
                    'follow_location' => 0,
                    'header' => "Accept: application/json\r\nUser-Agent: MODX-Mebel-Kitchen-Importer/0.1\r\n",
                ),
                'ssl' => array('verify_peer' => true, 'verify_peer_name' => true),
            ));
            $body = @file_get_contents($url, false, $context);
            if (isset($http_response_header) && is_array($http_response_header)) {
                foreach ($http_response_header as $header) {
                    if (preg_match('~^HTTP/\S+\s+([0-9]{3})~', $header, $match)) {
                        $status = (int)$match[1];
                    }
                }
            }
            if ($body === false) {
                $error = error_get_last();
                throw new RuntimeException('Feed download failed: ' . (isset($error['message']) ? $error['message'] : 'unknown error'));
            }
        }

        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('Feed returned HTTP status ' . $status . '.');
        }
        if (!is_string($body) || trim($body) === '') {
            throw new RuntimeException('Feed response is empty.');
        }
        if (strlen($body) > 100 * 1024 * 1024) {
            throw new RuntimeException('Feed response is larger than the 100 MB safety limit.');
        }
        return $body;
    }
}
