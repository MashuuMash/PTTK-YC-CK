const io = require('socket.io')(3000, {
  cors: { origin: '*' }
});

// In-memory store for demo (use DB for production)
const noteContents = {};

io.on('connection', socket => {
  console.log('User connected', socket.id);

  socket.on('joinNote', noteId => {
    socket.join(`note_${noteId}`);
    console.log(`Socket ${socket.id} joined room note_${noteId}`);
    // Send the latest content to the new user
    socket.emit('noteUpdated', {
      noteId,
      content: noteContents[noteId] || ''
    });
  });

  socket.on('editNote', (data) => {
    if (!data || !data.noteId || !data.changes) {
      console.warn('Invalid editNote data received:', data);
      return;
    }
    const { noteId, changes } = data;
    // Save latest content in memory
    if (typeof changes.content === 'string') {
      noteContents[noteId] = changes.content;
    }
    // Broadcast to others
    socket.to(`note_${noteId}`).emit('noteUpdated', {
      noteId,
      ...changes
    });
  });

  socket.on('disconnect', () => {
    console.log('User disconnected', socket.id);
  });
});