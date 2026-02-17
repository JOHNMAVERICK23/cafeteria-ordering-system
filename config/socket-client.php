<?php
/**
 * Socket Client - Para i-broadcast ang updates sa WebSocket Server
 * Ginagamit ng API para magpadala ng messages sa connected clients
 */

class SocketClient {
    private $host = 'localhost';
    private $port = 4005;
    private $timeout = 5;
    
    /**
     * Magpadala ng message sa WebSocket server
     */
    public function broadcast($type, $data) {
        try {
            $socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
            
            if (!$socket) {
                error_log("Socket creation failed");
                return false;
            }
            
            // Set socket timeout
            socket_set_option($socket, SOL_SOCKET, SO_SNDTIMEO, ['sec' => $this->timeout, 'usec' => 0]);
            socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, ['sec' => $this->timeout, 'usec' => 0]);
            
            // Connect to WebSocket server
            if (!@socket_connect($socket, $this->host, $this->port)) {
                error_log("Failed to connect to socket server at {$this->host}:{$this->port}");
                socket_close($socket);
                return false;
            }
            
            // Prepare message
            $message = json_encode([
                'type' => $type,
                'data' => $data,
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            
            // Send message
            $written = socket_write($socket, $message);
            
            if ($written === false) {
                error_log("Failed to write to socket");
                socket_close($socket);
                return false;
            }
            
            socket_close($socket);
            return true;
            
        } catch (Exception $e) {
            error_log("SocketClient Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * I-notify ang order placement
     */
    public static function notifyOrderPlaced($orderId, $total, $cashierName) {
        $client = new self();
        return $client->broadcast('order_placed', [
            'order_id' => $orderId,
            'total' => $total,
            'cashier_name' => $cashierName,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * I-notify ang order status change
     */
    public static function notifyOrderStatusUpdated($orderId, $status, $staffName) {
        $client = new self();
        return $client->broadcast('order_status_updated', [
            'order_id' => $orderId,
            'status' => $status,
            'staff_name' => $staffName,
            'updated_at' => date('Y-m-d H:i:s')
        ]);
    }
}
?>
