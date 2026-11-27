<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Ratchet\ComponentInterface;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;
use Ratchet\Server\IoServer;

use Ratchet\WebSocket\MessageComponentInterface;
use Ratchet\ConnectionInterface;


    class StreamController extends Controller implements MessageComponentInterface
    {
        protected $clients;
    
        public function __construct()
        { 
            $this->clients = new \SplObjectStorage();
        }  
    
        public function stream()
        {
            $streamUrl = '167.99.92.105:8000/mibawastudios/hls/live_tv.m3u8';
    
            $server = new \Ratchet\App('localhost', 6001);
            $server->route('/live-stream', $this, ['*']);
            $server->run();
        }  
    
        public function onOpen(ConnectionInterface $conn)
        {
            $this->clients->attach($conn);
            Log::info('WebSocket connection opened.');
        }
    
        public function onClose(ConnectionInterface $conn)
        {
            $this->clients->detach($conn);
            Log::info('WebSocket connection closed.');
        }
    
        public function onError(ConnectionInterface $conn, \Exception $e)
        {
            Log::error('WebSocket error: ' . $e->getMessage());
            $conn->close();
        }
    
        public function onMessage(ConnectionInterface $from, $msg)
        {
            // Handle any incoming messages if required
        }
    }
