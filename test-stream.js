const io = require('socket.io-client');

const socket = io('http://localhost:6001'); // Replace with the appropriate URL of your Socket.io server

socket.on('connect', () => {
  console.log('WebSocket connected');

  socket.on('liveTVEndpoint', (url) => {
    console.log('Received live TV stream URL:', url);
    // You can perform further actions with the URL, such as displaying it or using it for streaming purposes.
    // You can also test the stream by attempting to play it using an appropriate media player.
  });
});

socket.on('disconnect', () => {
  console.log('WebSocket disconnected');
});