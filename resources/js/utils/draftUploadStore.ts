const DB_NAME = 'sinergo_upload_drafts_v1';
const STORE_NAME = 'drafts';
const MAX_DRAFT_BYTES = 25 * 1024 * 1024;

export interface DraftPayload {
    textFields: Record<string, string | boolean>;
    files: Record<string, File | null>;
    updatedAt: number;
}

function openDraftDb(): Promise<IDBDatabase | null> {
    if (typeof window === 'undefined' || !('indexedDB' in window)) {
        return Promise.resolve(null);
    }

    return new Promise((resolve) => {
        try {
            const request = window.indexedDB.open(DB_NAME, 1);
            request.onupgradeneeded = () => {
                const db = request.result;
                if (!db.objectStoreNames.contains(STORE_NAME)) {
                    db.createObjectStore(STORE_NAME);
                }
            };
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => resolve(null);
        } catch {
            resolve(null);
        }
    });
}

export async function saveDraft(key: string, payload: DraftPayload): Promise<void> {
    try {
        let totalSize = 0;
        const safeFiles: Record<string, File | null> = {};
        for (const [field, file] of Object.entries(payload.files)) {
            if (file instanceof File) {
                if (totalSize + file.size <= MAX_DRAFT_BYTES) {
                    safeFiles[field] = file;
                    totalSize += file.size;
                } else {
                    safeFiles[field] = null;
                }
            } else {
                safeFiles[field] = null;
            }
        }

        const db = await openDraftDb();
        if (!db) return;

        await new Promise<void>((resolve) => {
            try {
                const tx = db.transaction(STORE_NAME, 'readwrite');
                const store = tx.objectStore(STORE_NAME);
                store.put(
                    {
                        textFields: payload.textFields,
                        files: safeFiles,
                        updatedAt: Date.now(),
                    },
                    key,
                );
                tx.oncomplete = () => {
                    db.close();
                    resolve();
                };
                tx.onerror = () => {
                    db.close();
                    resolve();
                };
            } catch {
                db.close();
                resolve();
            }
        });
    } catch {
        // Ignore storage failures in restricted browsing modes.
    }
}

export async function loadDraft(key: string): Promise<DraftPayload | null> {
    try {
        const db = await openDraftDb();
        if (!db) return null;

        return await new Promise<DraftPayload | null>((resolve) => {
            try {
                const tx = db.transaction(STORE_NAME, 'readonly');
                const store = tx.objectStore(STORE_NAME);
                const request = store.get(key);
                request.onsuccess = () => {
                    db.close();
                    resolve((request.result as DraftPayload | undefined) ?? null);
                };
                request.onerror = () => {
                    db.close();
                    resolve(null);
                };
            } catch {
                db.close();
                resolve(null);
            }
        });
    } catch {
        return null;
    }
}

export async function clearDraft(key: string): Promise<void> {
    try {
        const db = await openDraftDb();
        if (!db) return;

        await new Promise<void>((resolve) => {
            try {
                const tx = db.transaction(STORE_NAME, 'readwrite');
                const store = tx.objectStore(STORE_NAME);
                store.delete(key);
                tx.oncomplete = () => {
                    db.close();
                    resolve();
                };
                tx.onerror = () => {
                    db.close();
                    resolve();
                };
            } catch {
                db.close();
                resolve();
            }
        });
    } catch {
        // Ignore storage failures.
    }
}
