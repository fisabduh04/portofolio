import './bootstrap';
import { initializeDailyRecap } from './daily-recap';
import { initializeGuestbookSignatures, initializeGuestbookRecipients } from './guestbook-signature';

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initializeGuestbookSignatures();
        initializeGuestbookRecipients();
        initializeDailyRecap();
    }, { once: true });
} else {
    initializeGuestbookSignatures();
    initializeGuestbookRecipients();
    initializeDailyRecap();
}
let documentUploadModule;
async function loadDocumentUploadModals(root = document) {
    const component = await (documentUploadModule ??= import('./document-upload-modal'));
    component.initializeDocumentUploadModals(root);
    return component;
}

document.addEventListener('click', async (event) => {
    const trigger = event.target.closest('[data-document-upload-open]');
    if (!trigger || trigger.matches(':disabled')) return;
    event.preventDefault();
    try {
        const component = await loadDocumentUploadModals();
        if (trigger.isConnected) component.openDocumentUploadModal(event);
    } catch {
        documentUploadModule = undefined;
        window.notif?.('Formulir unggah belum dapat dibuka. Silakan coba lagi.', 'error');
    }
});
document.addEventListener('document-upload:init', (event) => {
    loadDocumentUploadModals(event.target).catch(() => { documentUploadModule = undefined; });
});

let previewModule;
document.addEventListener('click', async (event) => {
    if (!event.target.closest('[data-document-preview-url], [data-document-preview-name]')) return;
    event.preventDefault();
    try {
        const preview = await (previewModule ??= import('./document-preview'));
        preview.openDocumentPreview(event);
    } catch {
        previewModule = undefined;
        window.notif?.('Pratinjau belum dapat dibuka. Silakan coba lagi.', 'error');
    }
});

import { initializeStudentDocuments, initializeEmployeeDocuments } from './student-documents';

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => { initializeStudentDocuments(); initializeEmployeeDocuments(); }, { once: true });
} else {
    initializeStudentDocuments();
    initializeEmployeeDocuments();
}
import { initializeDokumenForms } from './dokumen';

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeDokumenForms, { once: true });
} else {
    initializeDokumenForms();
}
import { initializeFaceEnrollment } from './siswa-face-enrollment';
import { initializeFaceAttendance } from './face-attendance';
import { initializeAttendanceLiveRecap } from './attendance-live-recap';

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initializeAttendanceLiveRecap(), { once: true });
    document.addEventListener('DOMContentLoaded', () => initializeFaceEnrollment(), { once: true });
    document.addEventListener('DOMContentLoaded', () => initializeFaceAttendance(), { once: true });
} else {
    initializeAttendanceLiveRecap();
    initializeFaceEnrollment();
    initializeFaceAttendance();
}

async function initializeSearchableSelects(root = document) {
    if (root.matches?.('[data-searchable-select]') || root.querySelector('[data-searchable-select]')) {
        const component = await import('./searchable-select');
        if (root.isConnected) {
            component.initializeSearchableSelects(root);
        }
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initializeSearchableSelects(), { once: true });
} else {
    initializeSearchableSelects();
}

document.addEventListener('searchable-select:init', (event) => initializeSearchableSelects(event.target));
