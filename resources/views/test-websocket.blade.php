<!DOCTYPE html>
<html>
<head>
    <title>WebSocket Test</title>
</head>
<body>
    <h1>WebSocket Test</h1>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/socket.io/4.1.3/socket.io.js"></script>
    <script>
        const socket = io('http://localhost:6001'); // Replace with your Socket.io server URL

        socket.on('connect', () => {
            console.log('WebSocket connected');

            socket.on('liveTVEndpoint', (url) => {
                console.log('Received live TV stream URL:', url);
                // You can perform further actions with the URL, such as displaying it or using it for streaming purposes.
            });
        });

        socket.on('disconnect', () => {
            console.log('WebSocket disconnected');
        });
    </script>
</body>
</html>
