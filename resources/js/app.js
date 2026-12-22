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
    X,
    Eye,
    EyeOff,
    Package,
    BookOpen,
    ShoppingCart,
    Minus,
    Banknote,
    QrCode,
    Wallet,
    Receipt,
    FileText,
    FileDown,
} from 'lucide';

// Alpine.js untuk interaksi kecil (toast, modal, tampil/sembunyi password)
window.Alpine = Alpine;
Alpine.start();

// Hanya ikon yang dipakai di DESIGN.md bagian 5 yang dimuat,
// agar ukuran file kecil. Pemakaian di Blade: <i data-lucide="coffee"></i>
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
        X,
        Eye,
        EyeOff,
        Package,
        BookOpen,
        ShoppingCart,
        Minus,
        Banknote,
        QrCode,
        Wallet,
        Receipt,
        FileText,
        FileDown,
    },
    attrs: {
        'stroke-width': 1.75,
    },
});

// Cegah kirim ganda: tombol submit dinonaktifkan setelah form dikirim (DESIGN 6)
document.addEventListener('submit', (event) => {
    event.target.querySelectorAll('button[type="submit"]').forEach((tombol) => {
        tombol.disabled = true;
    });
});

// Aktifkan kembali tombol jika halaman dibuka lagi lewat tombol Back browser
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }
    document.querySelectorAll('button[type="submit"]:disabled').forEach((tombol) => {
        tombol.disabled = false;
    });
});
