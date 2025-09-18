<div>
    <h1 class="text-2xl font-bold mb-4">Escanear Tickets (Offline)</h1>

    <div id="reader" width="100%"></div>

    <div id="result-container" class="mt-4 p-4 rounded-lg">
        <p id="result-message"></p>
        <div id="ticket-details"></div>
        <div id="sync-status" class="text-sm mt-2"></div>
    </div>

    @assets
        <script src="https://unpkg.com/html5-qrcode/html5-qrcode.min.js"></script>
    @endassets

    @script
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            let db;
            const resultContainer = document.getElementById('result-container');
            const resultMessage = document.getElementById('result-message');
            const ticketDetails = document.getElementById('ticket-details');
            const syncStatus = document.getElementById('sync-status');
            let syncInterval;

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

            function findTicketByCode(db, code) {
                return new Promise((resolve, reject) => {
                    const transaction = db.transaction(['tickets'], 'readonly');
                    const store = transaction.objectStore('tickets');
                    
                    let request = store.get(code);

                    request.onsuccess = event => {
                        if (event.target.result) {
                            resolve(event.target.result);
                        } else {
                            const allTicketsRequest = store.getAll();
                            allTicketsRequest.onsuccess = () => {
                                const found = allTicketsRequest.result.find(t => t.unique_code === code || t.short_code === code);
                                resolve(found);
                            };
                            allTicketsRequest.onerror = (e) => reject('Error fetching all tickets for secondary search: ' + e.target.errorCode);
                        }
                    };
                    request.onerror = e => reject('Error fetching ticket: ' + e.target.errorCode);
                });
            }

            function updateTicketStatusInIndexedDB(db, ticket, newStatus, scanDate) {
                return new Promise((resolve, reject) => {
                    const transaction = db.transaction(['tickets', 'sync_queue'], 'readwrite');
                    const ticketsStore = transaction.objectStore('tickets');
                    const syncStore = transaction.objectStore('sync_queue');

                    const getRequest = ticketsStore.get(ticket.unique_code);

                    getRequest.onsuccess = () => {
                        const ticketToUpdate = getRequest.result;
                        if (ticketToUpdate) {
                            ticketToUpdate.status = newStatus;
                            ticketToUpdate.scan_date = scanDate;
                            
                            const updateRequest = ticketsStore.put(ticketToUpdate);
                            updateRequest.onsuccess = () => {
                                // Add to sync queue
                                syncStore.put({ 
                                    unique_code: ticketToUpdate.unique_code, 
                                    status: newStatus, 
                                    scan_date: scanDate 
                                });
                                resolve(ticketToUpdate);
                            };
                            updateRequest.onerror = (e) => reject('Error updating ticket in tickets store: ' + e.target.errorCode);
                        } else {
                            reject('Ticket not found in tickets store for update.');
                        }
                    };
                    getRequest.onerror = (e) => reject('Error getting ticket for update: ' + e.target.errorCode);
                });
            }

            async function syncScansToServer() {
                if (!navigator.onLine) {
                    syncStatus.textContent = 'Offline. Esperando conexión para sincronizar.';
                    return;
                }

                if (!db) {
                    syncStatus.textContent = 'Base de datos no inicializada para sincronización.';
                    return;
                }

                const transaction = db.transaction(['sync_queue'], 'readwrite');
                const store = transaction.objectStore('sync_queue');
                const allScansRequest = store.getAll();

                allScansRequest.onsuccess = async () => {
                    const scansToSync = allScansRequest.result;
                    if (scansToSync.length === 0) {
                        syncStatus.textContent = 'No hay escaneos pendientes de sincronizar.';
                        return;
                    }

                    syncStatus.textContent = `Sincronizando ${scansToSync.length} escaneos...`;

                    try {
                        const response = await fetch('/api/scanner/sync', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                // Assuming you have a way to get the Sanctum token
                                'Authorization': `Bearer ${localStorage.getItem('sanctum_token')}` // IMPORTANT: Replace with actual token retrieval
                            },
                            body: JSON.stringify({ scans: scansToSync })
                        });

                        const data = await response.json();

                        if (response.ok) {
                            const deleteTransaction = db.transaction(['sync_queue'], 'readwrite');
                            const deleteStore = deleteTransaction.objectStore('sync_queue');
                            scansToSync.forEach(scan => deleteStore.delete(scan.unique_code));
                            deleteTransaction.oncomplete = () => {
                                syncStatus.textContent = `Sincronización exitosa. ${data.updated_count} tickets actualizados.`;
                            };
                            deleteTransaction.onerror = (e) => {
                                console.error('Error al limpiar la cola de sincronización:', e);
                                syncStatus.textContent = 'Sincronización exitosa, pero error al limpiar la cola.';
                            };
                        } else {
                            console.error('Error de sincronización:', data);
                            syncStatus.textContent = `Error al sincronizar: ${data.message || response.statusText}.`;
                        }
                    } catch (error) {
                        console.error('Error de red durante la sincronización:', error);
                        syncStatus.textContent = 'Error de red. Reintentando en breve.';
                    }
                };
                allScansRequest.onerror = (e) => {
                    console.error('Error al obtener escaneos de la cola:', e);
                    syncStatus.textContent = 'Error al leer la cola de sincronización.';
                };
            }

            function displayResult(type, message, ticket = null) {
                resultContainer.className = 'mt-4 p-4 rounded-lg'; // Reset classes
                ticketDetails.innerHTML = '';

                if (type === 'success') {
                    resultContainer.classList.add('bg-green-100', 'text-green-800');
                } else if (type === 'warning') {
                    resultContainer.classList.add('bg-yellow-100', 'text-yellow-800');
                } else {
                    resultContainer.classList.add('bg-red-100', 'text-red-800');
                }

                resultMessage.textContent = message;

                if (ticket) {
                    ticketDetails.innerHTML = `
                        <p><strong>Nombre:</strong> ${ticket.buyer_name || 'N/A'}</p>
                        <p><strong>Tipo:</strong> ${ticket.ticket_type || 'N/A'}</p>
                        <p><strong>DNI:</strong> ${ticket.dni || 'N/A'}</p>
                        <p><strong>Estado:</strong> ${ticket.status || 'N/A'}</p>
                    `;
                }
            }

            const html5QrcodeScanner = new Html5QrcodeScanner(
                "reader", {
                    fps: 10,
                    qrbox: { width: 250, height: 250 }
                },
                false // verbose
            );

            async function onScanSuccess(decodedText, decodedResult) {
                console.log(`Scan result: ${decodedText}`, decodedResult);
                
                if (!db) {
                    displayResult('error', 'La base de datos no está lista.');
                    return;
                }

                try {
                    const ticket = await findTicketByCode(db, decodedText);

                    if (ticket) {
                        if (ticket.status === 'scanned') {
                            displayResult('warning', 'TICKET YA ESCANEADO', ticket);
                        } else {
                            const scanDate = new Date().toISOString();
                            const updatedTicket = await updateTicketStatusInIndexedDB(db, ticket, 'scanned', scanDate);
                            displayResult('success', 'TICKET VÁLIDO Y ESCANEADO LOCALMENTE', updatedTicket);
                            syncScansToServer(); // Attempt to sync immediately after a successful scan
                        }
                    } else {
                        displayResult('error', 'TICKET INVÁLIDO');
                    }
                } catch (error) {
                    console.error(error);
                    displayResult('error', 'Error al buscar o actualizar el ticket.');
                }
            }

            function onScanFailure(error) {
                // No hacer nada, es normal que falle hasta que encuentre un QR
            }

            html5QrcodeScanner.render(onScanSuccess, onScanFailure);

            // Abrir la base de datos al cargar la página
            openDatabase().then(database => {
                db = database;
                const eventId = localStorage.getItem('selected_event_id');
                if (eventId) {
                    displayResult('success', `Listo para escanear el evento ${eventId}. Apunta la cámara a un código QR.`);
                    syncScansToServer(); // Initial sync attempt on load
                    syncInterval = setInterval(syncScansToServer, 30000); // Attempt sync every 30 seconds
                } else {
                    displayResult('error', 'No se ha seleccionado ningún evento. Vuelve a la página de selección.');
                }
            }).catch(error => {
                console.error(error);
                displayResult('error', 'No se pudo cargar la base de datos para el escaneo offline.');
            });

            // Handle online/offline events
            window.addEventListener('online', () => {
                syncStatus.textContent = 'Conexión recuperada. Intentando sincronizar...';
                syncScansToServer();
                if (!syncInterval) {
                    syncInterval = setInterval(syncScansToServer, 30000);
                }
            });

            window.addEventListener('offline', () => {
                syncStatus.textContent = 'Sin conexión. La sincronización está pausada.';
                if (syncInterval) {
                    clearInterval(syncInterval);
                    syncInterval = null;
                }
            });
        });
    </script>
    @endscript
</div>
