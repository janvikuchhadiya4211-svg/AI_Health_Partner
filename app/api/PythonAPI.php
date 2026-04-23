<?php
// Simple helper to communicate with Python AI Microservice
class PythonAPI {
    private $base_url = "http://localhost:8000"; // Assuming FastAPI runs here

    public function callEndpoint($endpoint, $data) {
        $url = $this->base_url . $endpoint;
        $ch = curl_init($url);
        
        $payload = json_encode($data);
        
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        
        $response = curl_exec($ch);
        
        if (curl_errno($ch)) {
            error_log("cURL Error: " . curl_error($ch));
            curl_close($ch);
            return false;
        }
        
        curl_close($ch);
        return json_decode($response, true);
    }
}
?>
