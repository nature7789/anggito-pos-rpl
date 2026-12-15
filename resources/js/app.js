import Alpine from 'alpinejs';
import {
    createIcons,
    LayoutDashboard,
    Coffee,
    LogOut,
    Plus,
    Pencil,
    Trash2,
    CircleCheck,
    CircleX,
    TriangleAlert,
    Image,
} from 'lucide';

// Alpine.js untuk interaksi kecil (toast, modal, tampil/sembunyi password)
window.Alpine = Alpine;
Alpine.start();

// Hanya ikon yang dipakai di DESIGN.md bagian 5 yang dimuat, agar ukuran file kecil.
// Pemakaian di Blade: <i data-lucide="coffee"></i>
createIcons({
    icons: {
        LayoutDashboard,
        Coffee,
        LogOut,
        Plus,
        Pencil,
        Trash2,
        CircleCheck,
        CircleX,
        TriangleAlert,
        Image,
    },
    attrs: {
        'stroke-width': 1.75,
    },
});
