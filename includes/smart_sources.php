<?php

function smartSourceHosts(): array {
    return array_values(array_filter(array_map('trim',explode(',',strtolower((string)getenv('SMART_CMS_API_HOSTS'))))));
}

function smartSourceHost(string $url): string {
    $parts = parse_url($url);
    $host = strtolower($parts['host'] ?? '');
    if (strlen($url)>1000 || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])
        || isset($parts['fragment']) || ($parts['port'] ?? 443) !== 443 || !in_array($host,smartSourceHosts(),true)
        || !preg_match('/^[a-z0-9.-]+$/D',$host)) throw new InvalidArgumentException('ใช้ HTTPS จากโดเมนที่ผู้ดูแลเซิร์ฟเวอร์ระบุไว้');
    return $host;
}

function smartFetchSource(string $url,array $mapping): array {
    $host = smartSourceHost($url);
    $addresses = dns_get_record($host,DNS_A | DNS_AAAA);
    $address = '';
    foreach ($addresses ?: [] as $record) {
        $candidate = $record['ip'] ?? $record['ipv6'] ?? '';
        if (filter_var($candidate,FILTER_VALIDATE_IP,FILTER_FLAG_GLOBAL_RANGE)) {
            $address = str_contains($candidate,':') ? '['.$candidate.']' : $candidate;
            break;
        }
    }
    if (!$address) throw new RuntimeException('ไม่พบที่อยู่สาธารณะของ API');
    $response = '';
    $curl = curl_init($url);
    curl_setopt_array($curl,[CURLOPT_RESOLVE=>[$host.':443:'.$address],CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
        CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>6,
        CURLOPT_HTTPHEADER=>['Accept: application/json'],CURLOPT_WRITEFUNCTION=>static function ($handle,$chunk) use (&$response) {
            if (strlen($response)+strlen($chunk)>1048576) return 0;
            $response .= $chunk;
            return strlen($chunk);
        }]);
    $ok = curl_exec($curl);
    $status = curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    if (!$ok || $status < 200 || $status >= 300) throw new RuntimeException('API ตอบกลับผิดปกติหรือเกินขนาด');
    $data = json_decode($response,true,48,JSON_THROW_ON_ERROR);
    if ($mapping['items'] !== '') $data = $data[$mapping['items']] ?? null;
    if (!is_array($data) || !array_is_list($data)) throw new RuntimeException('ฟิลด์รายการต้องเป็นอาร์เรย์ JSON');
    $rows = [];
    foreach (array_slice($data,0,500) as $item) {
        if (!is_array($item)) continue;
        $row = [];
        foreach (['title','text','url','image','alt','year','category'] as $key) {
            $value = $item[$mapping[$key] ?? ''] ?? '';
            $row[$key] = is_scalar($value) ? mb_substr((string)$value,0,1200) : '';
        }
        if ($row['title'] !== '') $rows[] = $row;
    }
    return $rows;
}
