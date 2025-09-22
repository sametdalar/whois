<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'WhoisLookup.php';

$response = ['success' => false, 'data' => null, 'error' => null];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (isset($input['domain']) && !empty(trim($input['domain']))) {
        $domain = trim($input['domain']);
        $whois = new WhoisLookup();
        
        try {
            $result = $whois->lookup($domain);
            
            if (isset($result['error'])) {
                $response['error'] = $result['error'];
            } else {
                $response['success'] = true;
                $response['data'] = $result;
            }
        } catch (Exception $e) {
            $response['error'] = 'Sorgu sırasında bir hata oluştu: ' . $e->getMessage();
        }
    } else {
        $response['error'] = 'Domain adı gerekli';
    }
} else {
    $response['error'] = 'Geçersiz istek metodu';
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
