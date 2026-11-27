// Import required dependencies
const http = require('http');
const socketio = require('socket.io');

// Create a new HTTP server
const server = http.createServer();

// Initialize Socket.io by passing the server instance
const io = socketio(server);

// Define Socket.io event listeners
io.on('connection', (socket) => {
  console.log('A client connected.');

  // Handle socket events, such as receiving and emitting events

  socket.on('disconnect', () => {
    console.log('A client disconnected.');
  });
});

// Start the server and listen on a specific port
const port = 6001; // Replace with the desired port number
server.listen(port, () => {
  console.log(`Socket.io server running on port ${port}`);
});