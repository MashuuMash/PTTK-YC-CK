const io = require('socket.io')(3000, {
  cors: { origin: '*' }
});

io.on('connection', socket => {
  console.log('User connected', socket.id);

  // Join a room for a specific note to isolate events
  socket.on('joinNote', noteId => {
    socket.join(`note_${noteId}`);
    console.log(`Socket ${socket.id} joined room note_${noteId}`);
  });

  // Receive edits from one client and broadcast to others
  socket.on('editNote', (data) => {
    console.log('Received editNote:', data);
  if (!data || !data.noteId || !data.changes) {
    console.warn('Invalid editNote data received:', data);
    return;
  }

  const { noteId, changes } = data;
  socket.to(`note_${noteId}`).emit('noteUpdated', {
  noteId,
  ...changes
});

});


  socket.on('disconnect', () => {
    console.log('User disconnected', socket.id);
  });
});
