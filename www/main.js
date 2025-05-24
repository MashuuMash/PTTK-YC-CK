// Global application state
const appState = {
    auth: {
        isLoggedIn: false,
        isVerified: false,
        account: null
    },
    preferences: {
        font_size: 'medium',
        theme: 'light',
        note_color: 'default'
    },
    notes: [],
    labels: [],
    currentNoteId: null,
    isGridView: true
};


document.addEventListener('DOMContentLoaded', async () => {
    if (document.getElementById('uniq_profile1')) {

        // 1. Check authentication status
        const authResponse = await fetch('/setup.php');

        if (!authResponse.ok) throw new Error('Auth check failed');
        if (!authResponse.headers.get('content-type')?.includes('application/json')) {
            throw new Error('Invalid auth response');
        }

        const authData = await authResponse.json();
        Object.assign(appState, authData);
        console.log('Auth data:', authData);
        // 2. Apply preferences
        applyPreferences(appState.preferences);
    }

});


let pendingAction = null;
let pendingNoteId = null;
let editingNote = null;


let shareCheck = document.getElementById('userNotes');
// Function to initialize DOM elements
let domElements;
function initializeDOMElements() {
    domElements = {
        noteGrid: document.getElementById('noteGrid'),
        noteList: document.getElementById('noteList'),
        searchInput: document.getElementById('searchInput'),
        sortSelect: document.getElementById('sortSelect'),
        toggleViewBtn: document.getElementById('toggleViewBtn'),
        newNoteBtn: document.getElementById('newNoteBtn'),
        saveNoteBtn: document.getElementById('saveNoteBtn'),
        noteTitle: document.getElementById('noteTitle'),
        noteContent: document.getElementById('noteContent'),
        notePinned: document.getElementById('notePinned'),
        noteLabelsSelect: document.getElementById('noteLabelsSelect'),
        noteModalLabel: document.getElementById('noteModalLabel'),
        alertsContainer: document.getElementById('alertsContainer'),
        addLabelBtn: document.getElementById('addLabelBtn'),
        saveLabelsBtn: document.getElementById('saveLabelsBtn'),
        shareNoteModal: document.getElementById('shareNoteModal'),
        shareNoteForm: document.getElementById('shareNoteForm'),
        shareNoteSelect: document.getElementById('shareNoteSelect'),
        recipientEmailInput: document.getElementById('recipientEmailInput'),
        permissionSelect: document.getElementById('permissionSelect'),
        addRecipientBtn: document.getElementById('addRecipientBtn'),
        recipientList: document.getElementById('recipientList'),
    };
}



// Initialize application
async function initApp() {
    try {
        // 1. Check authentication status
        const authResponse = await fetch('/setup.php');

        if (!authResponse.ok) throw new Error('Auth check failed');
        if (!authResponse.headers.get('content-type')?.includes('application/json')) {
            throw new Error('Invalid auth response');
        }

        const authData = await authResponse.json();
        Object.assign(appState, authData);
        console.log('Auth data:', authData);
        // 2. Apply preferences
        applyPreferences(appState.preferences);

        // 3. Handle authentication state
        if (appState.auth.isLoggedIn) {
            initializeDOMElements(); 
            
            await Promise.all([fetchNotes(), fetchLabels()]);

            if (!appState.auth.isVerified) {
                showVerificationWarning();
            }

            setupNoteManagement();
        } else {
            redirectToLogin();
        }
    } catch (error) {
        console.error('Initialization error:', error);
        showAlert('Failed to initialize application', 'danger');
    }
}


document.addEventListener('DOMContentLoaded', function() {
    const sendCodeBtn = document.getElementById('sendCodeBtn');
    const otpSection = document.getElementById('otpSection');
    const emailInput = document.getElementById('email');
    const verifyForm = document.getElementById('verifyForm');
    if (sendCodeBtn && otpSection && emailInput && verifyForm) {
        sendCodeBtn.addEventListener('click', function() {
            if(emailInput.value.trim() !== "") {
                sendCodeBtn.disabled = true;
                fetch('forgot_password.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `action=send_otp&email=${encodeURIComponent(emailInput.value)}`
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        otpSection.style.display = 'block';
                    } else {
                        alert(data.error || 'Failed to send OTP');
                        sendCodeBtn.disabled = false;
                    }
                });
            }
        });
        verifyForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const otp = document.getElementById('otp').value;
            fetch('forgot_password.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=verify_otp&email=${encodeURIComponent(emailInput.value)}&otp=${encodeURIComponent(otp)}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.token) {

                    window.location.href = `reset_password.php?token=${encodeURIComponent(data.token)}`;
                } else {
                    alert(data.error || 'Invalid OTP');
                }
            });
        });
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const profilePic = document.getElementById('profilePic');
    const profilePicInput = document.getElementById('profilePicInput');
    const profilePicForm = document.getElementById('profilePicForm');

    if (profilePic && profilePicInput && profilePicForm) {
        profilePic.addEventListener('click', function() {
            profilePicInput.click();
        });

        profilePicInput.addEventListener('change', function() {
            if (profilePicInput.files.length > 0) {
                profilePicForm.submit();
            }
        });
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const countdownEl = document.getElementById('countdown');
    if (countdownEl) {
        let seconds = parseInt(countdownEl.textContent, 10) || 5;
        const interval = setInterval(() => {
            seconds--;
            countdownEl.textContent = seconds;
            if (seconds <= 0) {
                clearInterval(interval);
                window.location.href = '/login.php';
            }
        }, 1000);
    }
});

document.addEventListener('DOMContentLoaded', () => {

    if (document.getElementById('userNotes')) {

        initializeDOMElements();
        initApp();
        fetchSharedNoteIds();
        initializeShareNoteEvents();
    }

});

// Setup note management functionality
async function setupNoteManagement() {
    //fetch data
    await Promise.all([fetchNotes(), fetchLabels()]);
    updateLabelDropdown();
    //display notes
    displayNotes();
    setupEventListeners();

}

// Fetch data functions
async function fetchNotes() {
    try {
        const response = await fetch('/notes.php');
        if (!response.ok) throw new Error('Failed to fetch notes');

        const data = await response.json();
        //mpping labels array
        appState.notes = Array.isArray(data)
            ? data.map(note => ({
                ...note,
                labels: Array.isArray(note.labels) ? note.labels : []
            }))
            : [];
        return appState.notes;
    } catch (error) {
        console.error('Error fetching notes:', error);
        showAlert('Error loading notes', 'danger');
        return [];
    }
}


async function fetchLabels() {
    try {
        const response = await fetch('/labels.php');
        if (!response.ok) throw new Error('Failed to fetch labels');

        const data = await response.json();
        appState.labels = data.labels || [];
        updateLabelDropdown();
        return appState.labels;
    } catch (error) {
        console.error('Error fetching labels:', error);
        showAlert('Error loading labels', 'danger');
        return [];
    }
}

// UI Functions
function displayNotes(notesToDisplay = appState.notes) {
    console.log('displayNotes isGridView:', appState.isGridView);
    domElements.noteGrid.innerHTML = '';
    domElements.noteList.innerHTML = '';
    if (appState.isGridView) {
        domElements.noteGrid.style.display = 'flex';
        domElements.noteList.style.display = 'none';
        notesToDisplay.forEach(note => {
            const noteCard = createNoteCard(note);
            domElements.noteGrid.appendChild(noteCard);
        });
    } else {
        domElements.noteGrid.style.display = 'none';
        domElements.noteList.style.display = 'block';
        notesToDisplay.forEach(note => {
            const noteItem = createNoteListItem(note);
            domElements.noteList.appendChild(noteItem);
        });
    }
}

function createNoteCard(note) {
    const noteCard = document.createElement('div');
    const shareCheck = document.getElementById('userNotes');
    noteCard.className = `col-md-4 mb-3`;
    noteCard.innerHTML = `
    <div class="card h-100 note-card-content d-flex flex-column" data-id="${note.id}">
        <div class="card-body d-flex flex-column">
            <div class="mb-2">${getNoteStatusIcons(note)}</div>
            <h5 class="card-title">${escapeHtml(note.title)}</h5>
            <p class="card-text">
                ${note.is_locked
            ? '<span class="text-muted"><i class="bi bi-lock-fill"></i> Locked</span>'
            : escapeHtml(note.content.substring(0, 100)) + (note.content.length > 100 ? '...' : '')
        }
            </p>
            ${!note.is_locked ? `
            <div class="labels mb-2">
                ${(Array.isArray(note.labels) ? note.labels : []).map(labelId => {
            const label = appState.labels.find(l => l.id == labelId);
            return label ? `<span class="badge bg-secondary me-1">${escapeHtml(label.name)}</span>` : '';
        }).join('')}
            </div>
            ` : ''}
            <div class="mt-auto d-flex justify-content-end">
                <button class="btn btn-sm btn-primary edit-note-btn mr-2" data-id="${note.id}">
                    <i class="bi bi-pencil"></i>
                </button>
                ${shareCheck ? `
                <button class="btn btn-sm btn-warning lock-note-btn mr-2" data-id="${note.id}">
                    <i class="bi ${note.is_locked ? 'bi-lock-fill' : 'bi-unlock'}"></i>
                </button>
                <button class="btn btn-sm btn-danger delete-note-btn" data-id="${note.id}">
                    <i class="bi bi-trash"></i>
                </button>` : ``}
            </div>
        </div>
        <div class="card-footer text-muted">
            <small>Last updated: ${new Date(note.date_modified).toLocaleString()}</small>
        </div>
    </div>`;
    noteCard.querySelector('.card').addEventListener('click', function (e) {
        if (e.target.closest('button')) return;
        if (note.is_locked) {
            showLockUnlockModal(note.id);
        } else {
            showViewNoteModal(note);
        }
    });
    return noteCard;
}

function createNoteListItem(note) {
    const li = document.createElement('li');
    const shareCheck = document.getElementById('userNotes');
    li.className = `list-group-item`;
    li.innerHTML = `
        <div class="d-flex justify-content-between align-items-center">
            <div>
                ${getNoteStatusIcons(note)}
                <strong>${escapeHtml(note.title)}</strong>
            </div>
            <div>
                <button class="btn btn-sm btn-primary edit-note-btn me-1" data-id="${note.id}">
                    <i class="bi bi-pencil"></i>
                </button>
                ${shareCheck ? `
                <button class="btn btn-sm btn-warning lock-note-btn me-1" data-id="${note.id}">
                    <i class="bi ${note.is_locked ? 'bi-lock-fill' : 'bi-unlock'}"></i>
                </button>
                <button class="btn btn-sm btn-danger delete-note-btn" data-id="${note.id}">
                    <i class="bi bi-trash"></i>
                </button>` : ``}
            </div>
        </div>
        <div class="mt-2 mb-2">
            ${note.is_locked
            ? '<span class="text-muted"><i class="bi bi-lock-fill"></i> Locked</span>'
            : escapeHtml(note.content.substring(0, 200)) + (note.content.length > 200 ? '...' : '')
        }
        </div>
        ${!note.is_locked ? `
        <div class="labels mb-2">
            ${(Array.isArray(note.labels) ? note.labels : []).map(labelId => {
            const label = appState.labels.find(l => l.id == labelId);
            return label ? `<span class="badge bg-secondary me-1">${escapeHtml(label.name)}</span>` : '';
        }).join('')}
        </div>
        ` : ''}
        <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top card-footer">
            <small class="text-muted">Last updated: ${new Date(note.date_modified).toLocaleString()}</small>
        </div>
    `;

    li.addEventListener('click', function (e) {
        if (e.target.closest('button')) return;
        if (note.is_locked) {
            showLockUnlockModal(note.id);
        } else {
            showViewNoteModal(note);
        }
    });

    return li;
}

// Note CRUD Operations
async function saveNote() {
    const title = domElements.noteTitle.value.trim();
    const content = domElements.noteContent.value.trim();
    if (document.getElementById('userNotes')) {
        isPinned = domElements.notePinned.checked
    }
    else {
        isPinned = false;
    }
    const selectedLabels = Array.from(document.querySelectorAll('.label-checkbox:checked'))
        .map(checkbox => parseInt(checkbox.value));

    if (!title || !content) {
        showAlert('Title and content are required', 'warning');
        return;
    }

    // Get the current note if editing
    let is_locked = false;
    let noteId = appState.currentNoteId || null;
    if (noteId) {
        const note = appState.notes.find(n => n.id == noteId);
        if (note) {
            is_locked = !!note.is_locked;
        }
    }

    const noteData = {
        id: noteId,
        title,
        content,
        is_pinned: isPinned,
        labels: selectedLabels,
        is_locked 
    };

    try {
        console.log('Saving note with data:', noteData);
        const response = await fetch('/notes.php', {
            method: noteId ? 'PUT' : 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(noteData)
        });

        if (response.status === 401) {
            showAlert('Please login to save notes', 'danger');
            window.location.href = '/login.php';
            return;
        }

        if (!response.ok) throw new Error('Failed to save note');

        $('#noteModal').modal('hide');

        await Promise.all([fetchNotes(), fetchLabels()]);
        displayNotes();
        showAlert('Note saved successfully!', 'success');
    } catch (error) {
        console.error('Error saving note:', error);
        showAlert('Error saving note. Please try again.', 'danger');
    }
}

async function openEditNoteModal(noteId = null) {
    //websocket setup
    if (socket == null) {
        initWebSocket();
    }

    if (noteId) {
        socket.emit('joinNote', noteId);

    } else {
        domElements.noteContent.removeEventListener('input', handleLocalEdit);
    }
    if (!domElements?.noteTitle || !domElements?.noteContent) {
        console.error('Required note modal elements not found');
        return;
    }

    appState.currentNoteId = noteId;
    const editOnlyFields = document.getElementById('editOnlyFields');

    if (noteId) {
        let note = appState.notes.find(n => n.id == noteId);
        try {
            const res = await fetch(`/notes.php?id=${noteId}`);
            if (res.ok) {
                note = await res.json();
            }
        } catch (e) {
            console.warn('Failed to fetch latest note data for edit:', e);
        }
        console.log('Editing note:', note);
        domElements.noteModalLabel.textContent = 'Edit Note';
        if (note) {
            domElements.noteTitle.value = note.title || '';
            domElements.noteContent.value = note.content || '';
            if (domElements.notePinned) {
                domElements.notePinned.checked = Boolean(note.is_pinned);
            }
            if (domElements.noteLabelsSelect?.options) {
                const noteLabels = Array.isArray(note.labels) ? note.labels : [];
                try {
                    const options = Array.from(domElements.noteLabelsSelect.options);
                    options.forEach(option => {
                        option.selected = noteLabels.includes(parseInt(option.value));
                    });
                } catch (e) {
                    console.error('Error processing label options:', e);
                }
            }
        }
        editingNote = note; 
        renderLabelChecklist(note.labels);
        if (editOnlyFields) editOnlyFields.style.display = '';
        displayNotes();
    } else {
        // New note
        domElements.noteModalLabel.textContent = 'New Note';
        domElements.noteTitle.value = '';
        domElements.noteContent.value = '';

        if (domElements.notePinned) {
            domElements.notePinned.checked = false;
        }

        if (domElements.noteLabelsSelect?.options) {
            try {
                const options = Array.from(domElements.noteLabelsSelect.options);
                options.forEach(option => {
                    option.selected = false;
                });
            } catch (e) {
                console.error('Error resetting label options:', e);
            }
        }

        // Hide pin and label section
        if (editOnlyFields) editOnlyFields.style.display = 'none';
        displayNotes();
    }

    $('#noteModal').modal('show');
}


async function deleteNote(noteId) {
    try {
        const response = await fetch(`/notes.php?id=${noteId}`, {
            method: 'DELETE'
        });

        if (response.status === 401) {
            showAlert('Please login to delete notes', 'danger');
            window.location.href = '/login.php';
            return;
        }

        if (!response.ok) throw new Error('Failed to delete note');

        await fetchNotes();
        displayNotes();
        showAlert('Note deleted successfully!', 'success');
    } catch (error) {
        console.error('Error deleting note:', error);
        showAlert('Error deleting note. Please try again.', 'danger');
    }
}

// Handling preferences
function applyPreferences(prefs) {
    // Map size
    const fontSizeMap = {
        small: '10px',
        medium: '16px',
        large: '20px'
    };
    const cssFontSize = fontSizeMap[prefs.font_size] || '16px';
    document.documentElement.style.setProperty('--font-size', cssFontSize);

    // Map color
    const noteColorMap = {
        default: { bg: '#fff', text: '#212529' },
        yellow: { bg: '#fffbe6', text: '#856404' },
        blue: { bg: '#e6f0ff', text: '#004085' },
        green: { bg: '#e6ffe6', text: '#155724' }
    };
    const color = noteColorMap[prefs.note_color] || noteColorMap.default;
    document.documentElement.style.setProperty('--note-color', color.bg);
    document.documentElement.style.setProperty('--note-text-color', color.text);
    document.body.className = prefs.theme;
}

function showVerificationWarning() {
    const existing = document.getElementById('verificationWarning');
    if (existing) existing.remove();

    const warningDiv = document.createElement('div');
    warningDiv.id = 'verificationWarning';
    warningDiv.className = 'alert alert-warning text-center shadow warningDiv';

    warningDiv.innerHTML = `
        <strong>Notice:</strong> Please verify your email address to access all features.
    `;
    document.body.appendChild(warningDiv);
}

function redirectToLogin() {
    if (!window.location.pathname.endsWith('/login.php')) {
        window.location.href = '/login.php?redirect=' + encodeURIComponent(window.location.pathname);
    }
}

function updateLabelDropdown() {
    if (!domElements.noteLabelsSelect) {
        console.warn('noteLabelsSelect element not found');
        return;
    }

    domElements.noteLabelsSelect.innerHTML = '';
    appState.labels.forEach(label => {
        const option = document.createElement('option');
        option.value = label.id;
        option.textContent = label.name;
        domElements.noteLabelsSelect.appendChild(option);
    });
}

function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.role = 'alert';
    alertDiv.innerHTML = `
        ${message}
    `;
    domElements.alertsContainer.prepend(alertDiv);
    setTimeout(() => alertDiv.remove(), 5000);
}

function escapeHtml(unsafe) {
    if (!unsafe) return '';
    return unsafe
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function setupEventListeners() {
    domElements.saveNoteBtn.addEventListener('click', saveNote);

    domElements.toggleViewBtn.addEventListener('click', () => {
        appState.isGridView = !appState.isGridView;
        console.log('Toggled isGridView:', appState.isGridView);
        domElements.toggleViewBtn.innerHTML = appState.isGridView
            ? '<i class="bi bi-list-ul"></i> List View'
            : '<i class="bi bi-grid"></i> Grid View';
        displayNotes();
    });

    // Sort select
    domElements.sortSelect.addEventListener('change', () => {
        const sortBy = domElements.sortSelect.value;

        const pinnedNotes = appState.notes.filter(n => n.is_pinned)
            .sort((a, b) => new Date(b.date_modified) - new Date(a.date_modified));
        let unpinnedNotes = appState.notes.filter(n => !n.is_pinned);

        if (sortBy === 'title') {
            unpinnedNotes.sort((a, b) => a.title.localeCompare(b.title));
        } else { 
            unpinnedNotes.sort((a, b) => new Date(b.date_modified) - new Date(a.date_modified));
        }

        const sortedNotes = [...pinnedNotes, ...unpinnedNotes];
        displayNotes(sortedNotes);
    });

    // Search input
    domElements.searchInput.addEventListener('input', () => {
        const query = domElements.searchInput.value.toLowerCase();
        if (!query) {
            if(shareCheck) {
            displayNotes();
            return;
        }
        else{
            displaySharedNotes();
            return;
        }
    }
        const filteredNotes = appState.notes.filter(note => {
            const labelNames = note.labels.map(labelId => {
                const label = appState.labels.find(l => l.id == labelId);
                return label ? label.name.toLowerCase() : '';
            }).join(' ');
            return note.title.toLowerCase().includes(query) ||
                note.content.toLowerCase().includes(query) ||
                labelNames.includes(query);
        });
        if(shareCheck) {
        displayNotes(filteredNotes);
        }
        else{
            displaySharedNotes(filteredNotes);
        }
    });

    // Modal hidden event
    $('#noteModal').on('hidden.bs.modal', async function () {
        console.log('Modal hidden');
        appState.currentNoteId = null;
        if (document.getElementById('userNotes')) {
            await fetchNotes();
            displayNotes();
        }
        else {
            await fetchSharedNotes();
            displayNotes();
        }
        autosaveNote();

    });

    // Event set up for edit and delete and lock buttons
    document.addEventListener('click', (e) => {
        // Edit
        if (e.target.closest('.edit-note-btn')) {
            const noteId = e.target.closest('.edit-note-btn').dataset.id;
            const note = appState.notes.find(n => n.id == noteId);
            if (!note) return;
            if (note.is_locked) {
                pendingAction = 'edit';
                pendingNoteId = noteId;
                showLockUnlockModal(noteId);
            } else {
                openEditNoteModal(noteId);
            }
        }
        
        if (document.getElementById('userNotes')) {
            // Delete
            if (e.target.closest('.delete-note-btn')) {
                const noteId = e.target.closest('.delete-note-btn').dataset.id;
                const note = appState.notes.find(n => n.id == noteId);
                if (!note) return;
                if (note.is_locked) {
                    pendingAction = 'delete';
                    pendingNoteId = noteId;
                    showLockUnlockModal(noteId);
                } else {
                    if (confirm('Are you sure you want to delete this note?')) {
                        deleteNote(noteId);
                    }
                }
            }
            // Lock/Unlock
            if (e.target.closest('.lock-note-btn')) {
                const noteId = e.target.closest('.lock-note-btn').dataset.id;
                const note = appState.notes.find(n => n.id == noteId);
                if (!note) return;

                if (!note.is_locked) {
                    showLockEnableModal(noteId);
                } else {
                    $('#lockOptionsModal').data('note-id', noteId).modal('show');
                }
            }

            // Dynamic fetch recipient list for selected note
            domElements.shareNoteSelect.addEventListener('change', async () => {
                const noteId = domElements.shareNoteSelect.value;
                if (!noteId) return;

                try {
                    const res = await fetch(`/getsharednote.php?note_id=${noteId}`, {
                        method: 'GET',
                        headers: { 'Content-Type': 'application/json' }
                    });
                    appState.currentNoteId = noteId;
                    const data = await res.json();

                    // Assuming data.recipients or similar is returned — let's define below how PHP should respond
                    console.log(data.recipients);
                    if (data.recipients && Array.isArray(data.recipients)) {
                        currentRecipients = data.recipients.map(r => ({
                            email: r.email,
                            user_id: r.id,
                            can_edit: parseInt(r.can_edit)
                        }));
                    } else {
                        currentRecipients = [];
                    }

                    renderRecipientList();
                } catch (err) {
                    console.error('Failed to load recipients:', err);
                    showAlert('Failed to load recipients for this note.', 'danger');
                }
            });
        }
    });



    if (document.getElementById('userNotes')) {
        domElements.newNoteBtn.addEventListener('click', () => {
            if (!appState.auth.isLoggedIn) {
                showAlert('Please login to create notes', 'warning');
                window.location.href = '/login.php';
                return;
            }
            openEditNoteModal();
        });
        //fetch new notes after each change
        $('#labelModal').on('hidden.bs.modal', async function () {
            console.log('Modal hidden');
            appState.currentNoteId = null;
            if (document.getElementById('userNotes')) {
                await fetchNotes();
                displayNotes();
            }
            else {
                await fetchSharedNotes();
                displayNotes();
            }
        });
        // Lock options switch modal
        $('#lockOptionChangeBtn').on('click', function () {
            const noteId = $('#lockOptionsModal').data('note-id');
            $('#lockOptionsModal').modal('hide');
            showLockChangeModal(noteId);
        });
        $('#lockOptionDisableBtn').on('click', function () {
            const noteId = $('#lockOptionsModal').data('note-id');
            $('#lockOptionsModal').modal('hide');
            showLockDisableModal(noteId);
        });


        // Enable lock modal 
        $('#lockEnableModalActionBtn').on('click', function () {
            const noteId = $('#lockEnableModal').data('note-id');
            const pw = $('#lockEnablePasswordInput').val();
            const pw2 = $('#lockEnablePasswordConfirmInput').val();
            lockNote(noteId, pw, pw2);
        });

        // Unlock modal
        $('#lockUnlockModalActionBtn').on('click', function () {
            const noteId = $('#lockUnlockModal').data('note-id');
            const pw = $('#lockUnlockPasswordInput').val();
            unlockNote(noteId, pw);
        });

        // Change password modal
        $('#lockChangeModalActionBtn').on('click', function () {
            const noteId = $('#lockChangeModal').data('note-id');
            const oldPw = $('#lockChangeOldPasswordInput').val();
            const newPw = $('#lockChangeNewPasswordInput').val();
            const newPw2 = $('#lockChangeNewPasswordConfirmInput').val();
            changeNotePassword(noteId, oldPw, newPw, newPw2);
        });

        // Disable password modal
        $('#lockDisableModalActionBtn').on('click', function () {
            const noteId = $('#lockDisableModal').data('note-id');
            const pw = $('#lockDisablePasswordInput').val();
            disableNotePassword(noteId, pw);
        });
    }
}




function getNoteStatusIcons(note) {
    let icons = '';
    if (note.is_pinned) {
        icons += '<i class="bi bi-pin-angle-fill text-primary me-1" title="Pinned"></i>';
    }
    if (note.is_locked) {
        icons += '<i class="bi bi-lock-fill text-warning me-1" title="Password Protected"></i>';
    }
    console.log('Shared note IDs:', sharedNoteIds);
    if (sharedNoteIds.has(Number(note.id))) {
        icons += '<i class="bi bi-people-fill text-success me-1" title="Shared"></i>';
    }
    return icons;
}

function renderLabelList(labels) {
    const container = document.getElementById('noteLabelsSelect');
    container.innerHTML = '';

    labels.forEach(label => {
        const row = document.createElement('div');
        row.className = 'd-flex align-items-center mb-2';

        // Label name input (autosave on change)
        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'form-control form-control-sm mr-2';
        input.value = label.name;
        input.style.maxWidth = '150px';
        input.dataset.id = label.id;
        input.addEventListener('change', async function () {
            const newName = this.value.trim();
            if (newName && newName !== label.name) {
                try {
                    const response = await fetch('/labels.php', {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: label.id, name: newName })
                    });
                    if (!response.ok) throw new Error('Failed to update label');
                    await fetchLabels();
                    renderLabelList(appState.labels);
                } catch (error) {
                    showAlert('Error updating label', 'danger');
                }
            }
        });

        const delBtn = document.createElement('button');
        delBtn.className = 'btn btn-sm btn-outline-danger ml-2';
        delBtn.innerHTML = '<i class="bi bi-trash"></i>';
        delBtn.addEventListener('click', async function () {
            if (confirm('Delete this label?')) {
                try {
                    const response = await fetch(`/labels.php?id=${label.id}`, { method: 'DELETE' });
                    if (!response.ok) throw new Error('Failed to delete label');
                    await fetchLabels();
                    renderLabelList(appState.labels);
                } catch (error) {
                    showAlert('Error deleting label', 'danger');
                }
            }
        });

        row.appendChild(input);
        row.appendChild(delBtn);
        container.appendChild(row);
    });
}

// Label Functions
// Function to handle label modal opening
function openLabelModal() {
    fetch('/labels.php')
        .then(res => res.json())
        .then(data => {
            window.labels = data.labels; // get the array
            const selectedLabelIds = window.selectedLabelIds || [];
            renderLabelList(window.labels, selectedLabelIds);
            $('#labelModal').modal('show');
        });
}


// Event listeners for label management
document.getElementById('addLabelBtn').addEventListener('click', async () => {
    const labelName = document.getElementById('newLabelInput').value.trim();
    if (!labelName) return;

    try {
        const response = await fetch('/labels.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ name: labelName })
        });

        if (!response.ok) throw new Error('Failed to create label');

        await fetchLabels();
        renderLabelList(appState.labels);
        document.getElementById('newLabelInput').value = '';
    } catch (error) {
        console.error('Error creating label:', error);
        showAlert('Error creating label', 'danger');
    }
});

function updateLabelDropdown() {
    const select = document.getElementById('filterLabelSelect');
    if (!select) return;
    select.innerHTML = '<option value="">All Labels</option>';
    appState.labels.forEach(label => {
        const option = document.createElement('option');
        option.value = label.id;
        option.textContent = label.name;
        select.appendChild(option);
    });
}


document.getElementById('filterLabelSelect').addEventListener('change', function () {
    const selectedLabelId = this.value;
    if (!selectedLabelId) {
        displayNotes();
        return;
    }
    const filteredNotes = appState.notes.filter(note =>
        Array.isArray(note.labels) && note.labels.includes(Number(selectedLabelId))
    );
    displayNotes(filteredNotes);
});


function renderLabelChecklist(selectedLabelIds = []) {
    const container = document.getElementById('noteLabelsChecklist');
    container.innerHTML = '';
    appState.labels.forEach(label => {
        const div = document.createElement('div');
        div.className = 'form-check form-check-inline mb-1';
        const input = document.createElement('input');
        input.type = 'checkbox';
        input.className = 'form-check-input label-checkbox';
        input.id = `labelCheck${label.id}`;
        input.value = label.id;
        input.checked = selectedLabelIds.includes(label.id);
        const labelEl = document.createElement('label');
        labelEl.className = 'form-check-label';
        labelEl.htmlFor = input.id;
        labelEl.textContent = label.name;
        div.appendChild(input);
        div.appendChild(labelEl);
        container.appendChild(div);
    });
}

// Autosave function
function autosaveNote() {
    const title = document.getElementById('noteTitle').value;
    const content = document.getElementById('noteContent').value;
    const noteId = appState.currentNoteId;
    const isPinned = domElements.notePinned?.checked || false;
    const selectedLabels = Array.from(document.querySelectorAll('.label-checkbox:checked'))
        .map(cb => parseInt(cb.value));
    let isLocked = false;
    if (editingNote && typeof editingNote.is_locked !== 'undefined') {
        isLocked = !!editingNote.is_locked;
    }
    let lockPassword = null;

    // Save to backend
    fetch('/notes.php', {
        method: noteId ? 'PUT' : 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            id: noteId || null,
            title,
            content,
            is_pinned: isPinned,
            labels: selectedLabels,
            is_locked: isLocked,
            lock_password: lockPassword
        })
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                //If note is newly created, store its id
                if (data.id && !noteId) {
                    appState.currentNoteId = data.id;
                }

                console.log('Note autosaved');

                //Emit changes via WebSocket to other clients
                if (socket && socket.connected && noteId) {
                    socket.emit('editNote', {
                        noteId: noteId,
                        changes: {
                            title,
                            content,
                            is_pinned: isPinned,
                            labels: selectedLabels,
                            is_locked: isLocked
                        }
                    });
                }

            } else {
                console.warn('Autosave failed:', data.message || 'Unknown error');
            }
        })
        .catch(err => console.error('Autosave error:', err));
}





// Show enable lock modal
function showLockEnableModal(noteId) {
    $('#lockEnableModal').data('note-id', noteId).modal('show');
}

// Show unlock modal
function showLockUnlockModal(noteId) {
    $('#lockUnlockModal').data('note-id', noteId).modal('show');
}

// Show change password modal
function showLockChangeModal(noteId) {
    $('#lockChangeModal').data('note-id', noteId).modal('show');
}

// Show disable password modal
function showLockDisableModal(noteId) {
    $('#lockDisableModal').data('note-id', noteId).modal('show');
}

// Helper to get full note data by id
function getNoteDataForLock(noteId) {
    const note = appState.notes.find(n => n.id == noteId);
    if (!note) return {};
    return {
        id: note.id,
        title: note.title,
        content: note.content,
        is_pinned: note.is_pinned,
        labels: note.labels
    };
}

// Enable lock 
async function lockNote(noteId, password, confirmPassword) {
    if (!password || password !== confirmPassword) {
        $('#lockEnableModalError').text('Passwords do not match or are empty.').show();
        return;
    }
    const noteData = getNoteDataForLock(noteId);
    try {
        const response = await fetch('/notes.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                ...noteData,
                is_locked: true,
                lock_password: password
            }) 
        });
        if (!response.ok) throw new Error('Failed to lock note');
        $('#lockEnableModal').modal('hide');
        await fetchNotes();
        displayNotes();
        showAlert('Note locked!', 'success');
    } catch (err) {
        $('#lockEnableModalError').text('Failed to lock note.').show();
    }
}

// Unlock note 
async function unlockNote(noteId, password) {
    if (!password) {
        $('#lockUnlockModalError').text('Password required.').show();
        return;
    }
    try {
        const response = await fetch(`/notes.php?id=${noteId}&action=verify_password`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ password })
        });
        const data = await response.json();
        if (data.success) {
            $('#lockUnlockModal').modal('hide');
            showAlert('Note unlocked!', 'success');
            $('#lockUnlockModal').on('hidden.bs.modal', async function handler() {
                $('#lockUnlockModal').off('hidden.bs.modal', handler);

                // Handle pending action
                if (pendingAction === 'edit') {
                    openEditNoteModal(pendingNoteId);
                } else if (pendingAction === 'delete') {
                    if (confirm('Are you sure you want to delete this note?')) {
                        deleteNote(pendingNoteId);
                    }
                } else {
                    // Default: just view
                    const noteRes = await fetch(`/notes.php?id=${noteId}`);
                    const note = await noteRes.json();
                    if (note && note.content !== undefined) {
                        showViewNoteModal(note);
                    } else {
                        showAlert('Failed to load note content', 'danger');
                    }
                }
                pendingAction = null;
                pendingNoteId = null;
            });
        } else {
            $('#lockUnlockModalError').text('Incorrect password.').show();
        }
    } catch (err) {
        $('#lockUnlockModalError').text('Failed to unlock note.').show();
    }
}

// Change password 
async function changeNotePassword(noteId, oldPassword, newPassword, confirmNewPassword) {
    if (!oldPassword || !newPassword || newPassword !== confirmNewPassword) {
        $('#lockChangeModalError').text('Please fill all fields and make sure new passwords match.').show();
        return;
    }
    const noteData = getNoteDataForLock(noteId);
    try {
        const response = await fetch('/notes.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                ...noteData,
                action: 'change_password',
                old_password: oldPassword,
                new_password: newPassword
            })
        });
        const data = await response.json();
        if (data.success) {
            $('#lockChangeModal').modal('hide');
            showAlert('Password changed!', 'success');
            await fetchNotes();
            displayNotes();
        } else {
            $('#lockChangeModalError').text(data.message || 'Failed to change password').show();
        }
    } catch (err) {
        $('#lockChangeModalError').text('Failed to change password.').show();
    }
}

// Disable password protection 
async function disableNotePassword(noteId, password) {
    if (!password) {
        $('#lockDisableModalError').text('Password required.').show();
        return;
    }
    const noteData = getNoteDataForLock(noteId);
    try {
        const response = await fetch('/notes.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                ...noteData,
                is_locked: false,
                lock_password: password
            })
        });
        const data = await response.json();
        if (data.success) {
            $('#lockDisableModal').modal('hide');
            showAlert('Password protection disabled!', 'success');
            await fetchNotes();
            displayNotes();
        } else {
            $('#lockDisableModalError').text(data.message || 'Failed to disable password').show();
        }
    } catch (err) {
        $('#lockDisableModalError').text('Failed to disable password.').show();
    }
}


function showViewNoteModal(note) {
    $('#viewNoteTitle').text(note.title);
    $('#viewNoteContent').text(note.content);

    // Images: note.images should be an array of URLs or base64 strings
    const imagesContainer = $('#viewNoteImages');
    imagesContainer.empty();
    if (Array.isArray(note.images)) {
        note.images.forEach(url => {
            imagesContainer.append(`<img src="${url}" class="img-fluid mb-2 mr-2" style="max-height:200px;">`);
        });
    }

    $('#viewNoteModal').modal('show');
}

// Share note functions
let sharedNoteIds = new Set();

async function fetchSharedNoteIds() {
    try {
        const response = await fetch('/checkShared.php');
        if (!response.ok) throw new Error('Failed to fetch shared note IDs');

        const data = await response.json();
        const ids = Array.isArray(data.note_ids) ? data.note_ids : [];

        sharedNoteIds = new Set(ids.map(Number)); // ensure numbers
        console.log('Shared note IDs:', sharedNoteIds);
    } catch (error) {
        console.error('Error fetching shared note IDs:', error);
    }
}
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('shareNotes')) {
        initializeDOMElements();
        initSharedApp();
    }
});

async function initSharedApp() {
    try {
        // 1. Check authentication status
        const authResponse = await fetch('/setup.php');

        if (!authResponse.ok) throw new Error('Auth check failed');
        if (!authResponse.headers.get('content-type')?.includes('application/json')) {
            throw new Error('Invalid auth response');
        }

        const authData = await authResponse.json();
        Object.assign(appState, authData);
        console.log('Auth data:', authData);
        // 2. Apply preferences
        applyPreferences(appState.preferences);

        // 3. Handle authentication state
        if (appState.auth.isLoggedIn) {
            // Load user data
            await Promise.all([fetchSharedNotes(), fetchLabels()]);


            if (!appState.auth.isVerified) {
                showVerificationWarning();
            }

            // Initialize UI for logged-in users
            setupSharedNoteManagement();
        } else {
            redirectToLogin();
        }
    } catch (error) {
        console.error('Initialization error:', error);
        showAlert('Failed to initialize application', 'danger');
    }
}

async function fetchSharedNotes() {
    try {
        const response = await fetch('/getsharednote.php');
        if (!response.ok) throw new Error('Failed to fetch notes');

        const data = await response.json();
        // Debug: log the raw data returned from backend
        console.log('Fetched shared notes (raw):', data);

        // Support both array and {notes: array} response
        const notesArr = Array.isArray(data) ? data : data.notes;
        appState.notes = Array.isArray(notesArr)
            ? notesArr.map(note => ({
                ...note,
                labels: Array.isArray(note.labels) ? note.labels : []
            }))
            : [];

        // Debug: log the updated appState.notes
        console.log('appState.notes after fetch:', appState.notes);

        return appState.notes;
    } catch (error) {
        console.error('Error fetching notes:', error);
        showAlert('Error loading notes', 'danger');
        return [];
    }
}


async function setupSharedNoteManagement() {
    //fetch data
    await Promise.all([fetchSharedNotes(), fetchLabels()]);
    updateLabelDropdown();
    //display notes
    displaySharedNotes();
    setupEventListeners();

}

function displaySharedNotes(notesToDisplay = appState.notes) {
    console.log('displayNotes isGridView:', appState.isGridView);
    domElements.noteGrid.innerHTML = '';
    domElements.noteList.innerHTML = '';
    if (appState.isGridView) {
        domElements.noteGrid.style.display = 'flex';
        domElements.noteList.style.display = 'none';
        notesToDisplay.forEach(note => {
            const noteCard = createSharedNoteCard(note);
            domElements.noteGrid.appendChild(noteCard);
        });
    } else {
        domElements.noteGrid.style.display = 'none';
        domElements.noteList.style.display = 'block';
        notesToDisplay.forEach(note => {
            const noteItem = createSharedNoteListItem(note);
            domElements.noteList.appendChild(noteItem);
        });
    }
}

function createSharedNoteCard(note) {
    const noteCard = document.createElement('div');
    noteCard.className = `col-md-4 mb-3`;

    noteCard.innerHTML = `
    <div class="card h-100 note-card-content d-flex flex-column" data-id="${note.id}">
        <div class="card-body d-flex flex-column">
            <h5 class="card-title">${escapeHtml(note.title)}</h5>
            <p class="card-text">
                ${escapeHtml(note.content.substring(0, 100))}${note.content.length > 100 ? '...' : ''}
            </p>
            <div class="mb-2">
                <span class="badge bg-${note.can_edit ? 'success' : 'secondary'}">
                    ${note.can_edit ? 'Editable' : 'Read-Only'}
                </span>
            </div>
            <div class="mt-auto d-flex justify-content-end">
                ${note.can_edit ? `
                <button class="btn btn-sm btn-primary edit-note-btn me-2" data-id="${note.id}">
                    <i class="bi bi-pencil"></i>
                </button>` : ''}
            </div>
        </div>
        <div class="card-footer text-muted">
            <small>
                Shared by: ${escapeHtml(note.owner_email)}<br>
                Shared at: ${new Date(note.shared_at).toLocaleString()}
            </small>
        </div>
    </div>`;

    noteCard.querySelector('.card').addEventListener('click', function (e) {
        if (e.target.closest('button')) return;
        showViewNoteModal(note);
    });

    return noteCard;
}
function createSharedNoteListItem(note) {
    const li = document.createElement('li');
    const shareCheck = document.getElementById('userNotes');
    li.className = `list-group-item`;

    li.innerHTML = `
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong>${escapeHtml(note.title)}</strong>
            </div>
            <div>
                ${note.can_edit ? `
                <button class="btn btn-sm btn-primary edit-note-btn me-1" data-id="${note.id}">
                    <i class="bi bi-pencil"></i>
                </button>` : ''}
                ${shareCheck ? `
                <button class="btn btn-sm btn-warning lock-note-btn me-1" data-id="${note.id}">
                    <i class="bi ${note.is_locked ? 'bi-lock-fill' : 'bi-unlock'}"></i>
                </button>
                <button class="btn btn-sm btn-danger delete-note-btn" data-id="${note.id}">
                    <i class="bi bi-trash"></i>
                </button>` : ``}
            </div>
        </div>

        <div class="mt-2 mb-2">
            ${note.is_locked
                ? '<span class="text-muted"><i class="bi bi-lock-fill"></i> Locked</span>'
                : escapeHtml(note.content.substring(0, 200)) + (note.content.length > 200 ? '...' : '')}
        </div>

        ${!note.is_locked ? `
        <div class="labels mb-2">
            ${(Array.isArray(note.labels) ? note.labels : []).map(labelId => {
                const label = appState.labels.find(l => l.id == labelId);
                return label ? `<span class="badge bg-secondary me-1">${escapeHtml(label.name)}</span>` : '';
            }).join('')}
        </div>` : ''}

        <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top card-footer">
            <small class="text-muted">
                Shared by: ${escapeHtml(note.owner_email)}<br>
                Shared at: ${new Date(note.shared_at).toLocaleString()}<br>
                ${note.can_edit ? '<span class="text-success">Editable</span>' : '<span class="text-secondary">Read-Only</span>'}
            </small>
        </div>
    `;

    li.addEventListener('click', function (e) {
        if (e.target.closest('button')) return;
        if (note.is_locked) {
            showLockUnlockModal(note.id);
        } else {
            showViewNoteModal(note);
        }
    });

    return li;
}

//Share CRUD
let currentRecipients = [];

async function validateAndAddRecipient() {
    const email = domElements.recipientEmailInput.value.trim();
    const permission = domElements.permissionSelect.value;

    if (!email) return showAlert('Please enter an email.', 'warning');

    const data = await checkEmailExists(email);

    if (!data.exists || !data.user_id) {
        return showAlert('Email not found.', 'danger');
    }

    if (currentRecipients.some(r => r.email === email)) {
        return showAlert('Recipient already added.', 'warning');
    }

    const recipient = {
        email,
        user_id: data.user_id,
        can_edit: parseInt(permission)
    };

    currentRecipients.push(recipient);
    console.log('Current recipients:', currentRecipients);
    renderRecipientList();

    domElements.recipientEmailInput.value = '';
    domElements.permissionSelect.value = '0';
    submitShareNoteForm();
}


async function checkEmailExists(email) {
    try {
        const res = await fetch('check_email.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email })
        });

        const data = await res.json();
        return data; // { exists: true/false, user_id: optional }
    } catch (err) {
        console.error('Email check failed:', err);
        return { exists: false, error: true };
    }
}

async function deleteSharedRecipient(noteId, recipientId) {
    console.log('[DEBUG] Sending DELETE request to API with:', {
        note_id: parseInt(noteId),
        recipient_id: recipientId
    });
    
    try {
        const response = await fetch('/getsharednote.php', {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                note_id: parseInt(noteId),
                recipient_id: recipientId
            })
        });

        const result = await response.json();
        console.log('[DEBUG] Server response:', result);
        return result.success;
    } catch (error) {
        console.error('Delete failed', error);
        return false;
    }
}


function renderRecipientList(noteId) {


    domElements.recipientList.innerHTML = '';
    currentRecipients.forEach((recipient, index) => {
        const li = document.createElement('li');
        li.className = 'list-group-item d-flex justify-content-between align-items-center';

        const select = document.createElement('select');
        select.className = 'form-select w-auto mx-2';
        select.innerHTML = `
            <option value="0" ${recipient.can_edit === 0 ? 'selected' : ''}>Read Only</option>
            <option value="1" ${recipient.can_edit === 1 ? 'selected' : ''}>Can Edit</option>
        `;
        select.addEventListener('change', () => {
            currentRecipients[index].can_edit = parseInt(select.value);
            submitShareNoteForm();
        });

        const removeBtn = document.createElement('button');
        removeBtn.className = 'btn btn-sm btn-danger';
        removeBtn.textContent = 'Remove';
        
        removeBtn.addEventListener('click', async () => {
            console.log('[DEBUG] Remove clicked:', recipient);
            console.log('[DEBUG] user_id:', recipient.user_id);
            console.log('[DEBUG] Remove clicked for recipient:', recipient);
            console.log('[DEBUG] Remove clicked for note:', appState.currentNoteId);

            if (recipient.user_id && appState.currentNoteId) {
                console.log('[DEBUG] Attempting to delete recipient from server with:', {
                    note_id: appState.currentNoteId,
                    recipient_id: recipient.user_id
                });
                const success = await deleteSharedRecipient(appState.currentNoteId, recipient.user_id);

                if (!success) {
                    console.warn('[WARN] Server delete failed.');
                    return showAlert('Failed to remove recipient.', 'danger');
                } else {
                    console.log('[DEBUG] Recipient successfully removed from server.');
                }
            }

            currentRecipients.splice(index, 1);
            renderRecipientList(appState.currentNoteId);
        });

        li.innerHTML = `<span>${recipient.email}</span>`;
        li.appendChild(select);
        li.appendChild(removeBtn);
        domElements.recipientList.appendChild(li);
    });
}



async function submitShareNoteForm() {

    const noteId = domElements.shareNoteSelect.value;

    const payload = {
        action: 'share_note',
        note_id: noteId,
        recipients: currentRecipients
    };

    console.log('Sharing payload:', payload); 
    if (!noteId || currentRecipients.length === 0) {
        return showAlert('Please select a note and at least one recipient.', 'warning');
    }

    try {
        const res = await fetch('getsharednote.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'share_note',
                note_id: noteId,
                recipients: currentRecipients
            })
        });

        const data = await res.json();
        if (data.success) {
            showAlert('Note shared successfully!', 'success');
            currentRecipients = [];
            renderRecipientList();
        } else {
            showAlert('Failed to share note.', 'danger');
        }
    } catch (err) {
        console.error(err);
        showAlert('Error sharing note.', 'danger');
    }
}


// Add event listeners
function initializeShareNoteEvents() {
    domElements.addRecipientBtn.addEventListener('click', validateAndAddRecipient);
}


function openShareNoteModal() {

    fetch('/getnotes.php')
        .then(res => res.json())
        .then(data => {
            const notes = data.notes || [];
            domElements.shareNoteSelect.innerHTML = `
    <option value="" disabled selected>Please select a note...</option>
    ${notes.map(note => `<option value="${note.id}">${note.title}</option>`).join('')}
`;

            currentRecipients = []; 
            renderRecipientList();
            $('#shareNoteModal').modal('show');
        })
        .catch(err => {
            console.error('Failed to load notes:', err);
            showAlert('Failed to load notes for sharing.', 'danger');
        });
}



// WebSocket setup
let socket = null;        // socket.io client instance
let isUpdatingFromSocket = false; // flag to prevent feedback loop
function initWebSocket() {
    if (socket) return; // only init once
    socket = io('http://localhost:3000');

    socket.on('connect', () => {
        console.log('WebSocket connected:', socket.id);
    });

    // Receive live changes for the current note
    socket.on('noteUpdated', ({ noteId, content }) => {
        if (noteId !== appState.currentNoteId) return; // ignore if not current note
        if (!domElements?.noteContent) return;

        isUpdatingFromSocket = true; // prevent sending updates back again

        // Update the textarea content without disturbing cursor position
        const editor = domElements.noteContent;
        const selectionStart = editor.selectionStart;
        const selectionEnd = editor.selectionEnd;

        editor.value = content;

        editor.selectionStart = selectionStart;
        editor.selectionEnd = selectionEnd;

        isUpdatingFromSocket = false;
    });

    socket.on('disconnect', () => {
        console.log('WebSocket disconnected');
    });
}
function handleLocalEdit(e) {
    if (isUpdatingFromSocket) return;

    const content = e.target.value;

    socket.emit('editNote', {
        noteId: appState.currentNoteId,
        changes: {
            content: domElements.noteContent.value,
            title: domElements.noteTitle.value
        }
    });

}
