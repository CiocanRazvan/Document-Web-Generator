<?php

namespace Dog\Traits;

trait AuthHelper {
    
    /**
     * Extrage token-ul JWT din headerele request-ului, 
     * ocolind limitarile serverului Apache.
     */
    public function getBearerToken() {
        $authHeader = '';
        
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        } elseif (function_exists('apache_request_headers')) {
            $requestHeaders = apache_request_headers();
            if (isset($requestHeaders['Authorization'])) {
                $authHeader = $requestHeaders['Authorization'];
            }
        }

        if (empty($authHeader)) {
            return null;
        }

        return str_replace('Bearer ', '', $authHeader);
    }
}
?>