document.addEventListener('livewire:init', () => {
    let db;

    function openDatabase() {
        return new Promise((resolve, reject) => {
            const request = indexedDB.open('TicketScannerDB', 1);

            request.onupgradeneeded = (event) => {
                db = event.target.result;
                if (!db.objectStoreNames.contains('tickets')) {
                    db.createObjectStore('tickets', { keyPath: 'unique_code' });
                }
                if (!db.objectStoreNames.contains('sync_queue')) {
                    db.createObjectStore('sync_queue', { keyPath: 'unique_code' });
                }
            };

            request.onsuccess = (event) => {
                db = event.target.result;
                resolve(db);
            };

            request.onerror = (event) => {
                console.error('IndexedDB error:', event.target.errorCode);
                reject(event.target.errorCode);
            };
        });
    }

    Livewire.on('prepare-scanning', async (data) => {
        const eventoId = data.eventoId;
        alert(`Preparando para escanear el evento ${eventoId}. Esto puede tardar unos segundos...`);

        try {
            const db = await openDatabase();
            const response = await fetch(`/api/eventos/${eventoId}/tickets-for-scanner`);

            if (!response.ok) {
                throw new Error('Error al descargar los datos del evento.');
            }

            const tickets = await response.json();

            const transaction = db.transaction(['tickets'], 'readwrite');
            const store = transaction.objectStore('tickets');

            // Limpiar datos antiguos
            store.clear();

            tickets.forEach(ticket => {
                store.put(ticket);
            });

            transaction.oncomplete = () => {
                // Guardar el ID del evento seleccionado para el modo offline
                localStorage.setItem('selected_event_id', eventoId);
                alert('¡Listo! El evento está preparado para el escaneo offline.');
                // Redirigir a la página de escaneo
                window.location.href = '/scanner/scan'; // Asumiendo que esta es la ruta
            };

            transaction.onerror = (event) => {
                console.error('Error al guardar los tickets en IndexedDB', event.target.error);
                alert('Hubo un error al preparar el evento. Inténtalo de nuevo.');
            };

        } catch (error) {
            console.error(error);
            alert('Hubo un error: ' + error.message);
        }
    });
});
