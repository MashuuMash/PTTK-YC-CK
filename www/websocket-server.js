const io = require('socket.io')(3000, {
  cors: { origin: '*' }
});

// In-memory store for demo (use DB for production)
const documentContents = {};

io.on('connection', socket => {
  console.log('User connected', socket.id);

  socket.on('joindocument', documentId => {
    socket.join(`document_${documentId}`);
    console.log(`Socket ${socket.id} joined room document_${documentId}`);
    // Send the latest content to the new user
    socket.emit('documentUpdated', {
      documentId,
      content: documentContents[documentId] || ''
    });
  });

  socket.on('editdocument', (data) => {
    if (!data || !data.documentId || !data.changes) {
      console.warn('Invalid editdocument data received:', data);
      return;
    }
    const { documentId, changes } = data;
    // Save latest content in memory
    if (typeof changes.content === 'string') {
      documentContents[documentId] = changes.content;
    }
    // Broadcast to others
    socket.to(`document_${documentId}`).emit('documentUpdated', {
      documentId,
      ...changes
    });
  });

  socket.on('disconnect', () => {
    console.log('User disconnected', socket.id);
  });
});