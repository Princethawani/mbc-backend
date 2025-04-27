// Import required dependencies
const http = require('http');
const socketio = require('socket.io');

// Create a new HTTP server
const server = http.createServer();

// Initialize Socket.io by passing the server instance
const io = socketio(server);

// Define Socket.io event listeners
// io.on('connection', (socket) => {
//   console.log('A client connected.');

//   // Handle socket events, such as receiving and emitting events

//   socket.on('disconnect', () => {
//     console.log('A client disconnected.');
//   });
// });

io.on('connection', (socket) => {
    console.log('WebSocket client connected');

    const streamUrl = 'http://167.99.92.105:8000/mibawastudios/hls/live_tv.m3u8'; // Replace with the actual stream URL
    socket.emit('liveTVEndpoint', streamUrl);

    socket.on('disconnect', () => {
        console.log('WebSocket client disconnected');
    });
});

// io.on('connection', (socket) => {
//     console.log('A client connected.');
  
//     // Emit the "live TV" endpoint to the connected client
//     socket.emit('liveTVEndpoint', process.env.LIVE_TV_URL || 'http://localhost:8000/livetv/stream-url');
  
//     // Handle other socket events as needed
  
//     socket.on('disconnect', () => {
//       console.log('A client disconnected.');
//     });
//   });

// Start the server and listen on a specific port
const port = 6001; // Replace with the desired port number
server.listen(port, () => {
  console.log(`Socket.io server running on port ${port}`);
});