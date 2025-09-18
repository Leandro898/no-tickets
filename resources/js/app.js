import './bootstrap'
import { createApp, h } from 'vue'
import VueKonva from 'vue-konva'
import './offline-scanner.js';


// Toastr
import toastr from 'toastr'
import 'toastr/build/toastr.min.css'
window.toastr = toastr

// Componentes
import SeatMap from './components/SeatMap/Page.vue'     // editor en admin
import SeatCheckout from './components/SeatCheckout.vue'     // selector en front

// ——— 1) Editor interno Filament (admin) - Para los asientos ———
const adminEl = document.getElementById('seat-map-app')
if (adminEl) {
    // 🔴 Leemos los atributos data- desde Blade
    
    const eventoSlug = adminEl.dataset.eventoSlug
    const initialBgImageUrl = adminEl.dataset.initialBgImageUrl || ''


    // 🟢 Montamos SeatMap (Page.vue) pasando los props dinámicos
    createApp({
        render: () => h(SeatMap, { eventoSlug, initialBgImageUrl })
    })
    .use(VueKonva)
    .mount(adminEl)
}

// ——— 2) Selector / Checkout para el front ———
const checkoutEl = document.getElementById('seat-checkout')
if (checkoutEl) {
    const eventoSlug = checkoutEl.dataset.slug
    const purchaseRoute = checkoutEl.dataset.purchaseRoute

    createApp({
        render: () => h(SeatCheckout, { eventoSlug, purchaseRoute })
    })
    .use(VueKonva)
    .mount(checkoutEl)
}

