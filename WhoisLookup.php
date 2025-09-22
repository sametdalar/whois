<?php
class WhoisLookup {
    private $whoisServers = [
        'com' => 'whois.verisign-grs.com',
        'net' => 'whois.verisign-grs.com',
        'org' => 'whois.pir.org',
        'info' => 'whois.afilias.net',
        'biz' => 'whois.neulevel.biz',
        'us' => 'whois.nic.us',
        'uk' => 'whois.nominet.uk',
        'de' => 'whois.denic.de',
        'fr' => 'whois.afnic.fr',
        'tr' => 'whois.nic.tr',
        'edu' => 'whois.educause.edu',
        'gov' => 'whois.nic.gov',
        'mil' => 'whois.nic.mil',
        'int' => 'whois.iana.org'
    ];

    public function lookup($domain) {
        try {
            // Domain'i temizle ve doğrula
            $domain = $this->cleanDomain($domain);
            
            if (!$this->isValidDomain($domain)) {
                return ['error' => 'Geçersiz domain formatı. Lütfen geçerli bir domain adı girin (örn: example.com)'];
            }

            // TLD'yi çıkar
            $tld = $this->extractTld($domain);
            
            // Whois sunucusunu bul
            $whoisServer = $this->getWhoisServer($tld);
            
            if (!$whoisServer) {
                return ['error' => "Bu TLD (.$tld) için whois sunucusu bulunamadı. Desteklenen uzantılar: " . implode(', ', array_map(function($t) { return '.' . $t; }, $this->getSupportedTlds()))];
            }

            // Whois sorgusu yap
            $whoisData = $this->queryWhois($domain, $whoisServer);
            
            // Veriyi parse et
            $parsedData = $this->parseWhoisData($whoisData, $tld);
            
            // Eğer hiçbir bilgi bulunamadıysa
            if (empty($parsedData['domain']) && empty($parsedData['registrar']) && empty($parsedData['name_servers'])) {
                return ['error' => 'Bu domain için whois bilgisi bulunamadı. Domain mevcut olmayabilir veya kayıtlı olmayabilir.'];
            }
            
            return $parsedData;
            
        } catch (Exception $e) {
            return ['error' => 'Sorgu sırasında hata oluştu: ' . $e->getMessage()];
        }
    }

    private function cleanDomain($domain) {
        // http:// ve www. kısımlarını kaldır
        $domain = preg_replace('/^https?:\/\//', '', $domain);
        $domain = preg_replace('/^www\./', '', $domain);
        $domain = strtolower(trim($domain));
        
        return $domain;
    }

    private function isValidDomain($domain) {
        // Basit domain validasyonu
        return preg_match('/^[a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?(\.[a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?)*$/', $domain);
    }

    private function extractTld($domain) {
        $parts = explode('.', $domain);
        return end($parts);
    }

    private function getWhoisServer($tld) {
        return isset($this->whoisServers[$tld]) ? $this->whoisServers[$tld] : null;
    }

    private function queryWhois($domain, $server) {
        $timeout = 15;
        $port = 43;
        $maxResponseSize = 1024 * 1024; // 1MB max response
        $responseSize = 0;
        
        $fp = @fsockopen($server, $port, $errno, $errstr, $timeout);
        
        if (!$fp) {
            throw new Exception("Whois sunucusuna bağlanılamadı: $server ($errno: $errstr)");
        }

        // Timeout ayarla
        stream_set_timeout($fp, $timeout);
        
        fwrite($fp, $domain . "\r\n");
        
        $response = '';
        $startTime = time();
        
        while (!feof($fp) && $responseSize < $maxResponseSize) {
            $line = fgets($fp, 1024);
            if ($line === false) {
                break;
            }
            
            $response .= $line;
            $responseSize += strlen($line);
            
            // Timeout kontrolü
            if (time() - $startTime > $timeout) {
                fclose($fp);
                throw new Exception("Whois sorgusu zaman aşımına uğradı");
            }
        }
        
        fclose($fp);
        
        if (empty($response)) {
            throw new Exception("Whois sunucusundan yanıt alınamadı");
        }
        
        return $response;
    }

    private function parseWhoisData($data, $tld) {
        $parsed = [
            'domain' => '',
            'registrar' => '',
            'creation_date' => '',
            'expiry_date' => '',
            'updated_date' => '',
            'name_servers' => [],
            'status' => [],
            'raw_data' => $data
        ];

        $lines = explode("\n", $data);
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            if (empty($line) || strpos($line, '%') === 0) {
                continue;
            }

            // Domain adı
            if (preg_match('/^Domain Name:\s*(.+)/i', $line, $matches)) {
                $parsed['domain'] = strtoupper(trim($matches[1]));
            }
            
            // Registrar
            if (preg_match('/^Registrar:\s*(.+)/i', $line, $matches)) {
                $parsed['registrar'] = trim($matches[1]);
            }
            
            // Creation Date
            if (preg_match('/^Creation Date:\s*(.+)/i', $line, $matches)) {
                $parsed['creation_date'] = $this->formatDate(trim($matches[1]));
            }
            
            // Expiry Date
            if (preg_match('/^Registry Expiry Date:\s*(.+)/i', $line, $matches)) {
                $parsed['expiry_date'] = $this->formatDate(trim($matches[1]));
            }
            
            // Updated Date
            if (preg_match('/^Updated Date:\s*(.+)/i', $line, $matches)) {
                $parsed['updated_date'] = $this->formatDate(trim($matches[1]));
            }
            
            // Name Servers
            if (preg_match('/^Name Server:\s*(.+)/i', $line, $matches)) {
                $parsed['name_servers'][] = strtolower(trim($matches[1]));
            }
            
            // Status
            if (preg_match('/^Status:\s*(.+)/i', $line, $matches)) {
                $parsed['status'][] = trim($matches[1]);
            }
        }

        // TLD'ye özel parsing
        if ($tld === 'tr') {
            $parsed = $this->parseTurkishWhois($data, $parsed);
        }

        return $parsed;
    }

    private function parseTurkishWhois($data, $parsed) {
        $lines = explode("\n", $data);
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            if (preg_match('/^Domain Name:\s*(.+)/i', $line, $matches)) {
                $parsed['domain'] = strtoupper(trim($matches[1]));
            }
            
            if (preg_match('/^Organization:\s*(.+)/i', $line, $matches)) {
                $parsed['registrar'] = trim($matches[1]);
            }
            
            if (preg_match('/^Created On:\s*(.+)/i', $line, $matches)) {
                $parsed['creation_date'] = $this->formatDate(trim($matches[1]));
            }
            
            if (preg_match('/^Expires On:\s*(.+)/i', $line, $matches)) {
                $parsed['expiry_date'] = $this->formatDate(trim($matches[1]));
            }
        }
        
        return $parsed;
    }

    private function formatDate($dateString) {
        if (empty($dateString)) {
            return '';
        }
        
        // Farklı tarih formatlarını dene
        $formats = [
            'Y-m-d\TH:i:s\Z',
            'Y-m-d\TH:i:s.u\Z',
            'Y-m-d H:i:s',
            'd-m-Y',
            'd.m.Y',
            'Y-m-d'
        ];
        
        foreach ($formats as $format) {
            $date = DateTime::createFromFormat($format, $dateString);
            if ($date !== false) {
                return $date->format('d.m.Y H:i:s');
            }
        }
        
        return $dateString;
    }

    public function getSupportedTlds() {
        return array_keys($this->whoisServers);
    }
}
?>
