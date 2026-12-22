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
    Copy,
} from 'lucide';

// Alpine.js untuk interaksi kecil (toast, modal, tampil/sembunyi password)
window.Alpine = Alpine;

/*
 * Layar QR Midtrans Sandbox (S3-07, transaksi/qris-midtrans). Status dicek ke server kita
 * (GET /transaksi/qris/status) tiap 10 detik, 20 detik setelah 3 kali gagal berturut-turut.
 * Berhenti saat tab tidak terlihat atau status sudah final; hanya satu pengecekan berjalan.
 * Saat lunas, form konfirmasi dikirim otomatis satu kali (server mengecek ulang ke Midtrans).
 */
const JEDA_CEK = 10000;
const JEDA_CEK_GAGAL = 20000;
const BATAS_GAGAL = 3;
const STATUS_BERJALAN = ['menunggu', 'galat'];

Alpine.data('qrisMidtrans', ({ urlStatus, urlQr, status, pesan }) => ({
    urlQr,
    status,
    pesan,
    gagalBerturut: 0,
    sedangCek: false,
    timer: null,
    konfirmasiTerkirim: false,
    gambarGagal: false,
    salinGagal: false,
    tampilDisalin: false,

    init() {
        this.saatTabBerubah = () => {
            if (document.hidden) {
                this.hentikan();
            } else {
                this.cek();
            }
        };
        document.addEventListener('visibilitychange', this.saatTabBerubah);

        // Halaman dibuka ulang: langsung cek, karena pelanggan mungkin sudah membayar
        this.cek();
    },

    destroy() {
        this.hentikan();
        document.removeEventListener('visibilitychange', this.saatTabBerubah);
    },

    get berjalan() {
        return STATUS_BERJALAN.includes(this.status);
    },

    hentikan() {
        clearTimeout(this.timer);
        this.timer = null;
    },

    jadwalkan() {
        this.hentikan();
        if (document.hidden || !this.berjalan) {
            return;
        }
        this.timer = setTimeout(() => this.cek(), this.gagalBerturut >= BATAS_GAGAL ? JEDA_CEK_GAGAL : JEDA_CEK);
    },

    async cek() {
        if (this.sedangCek || !this.berjalan || document.hidden) {
            return;
        }
        this.hentikan();
        this.sedangCek = true;

        try {
            const respons = await fetch(urlStatus, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            // Halaman HTML (mis. pemeriksaan bot hosting) membuat json() gagal → dianggap galat
            const data = await respons.json();
            if (!respons.ok || typeof data.status !== 'string') {
                throw new Error('respons tidak dikenal');
            }
            this.terima(data);
        } catch {
            this.terima({ status: 'galat', pesan: 'Gagal mengecek status, mencoba lagi…' });
        } finally {
            this.sedangCek = false;
            this.jadwalkan();
        }
    },

    terima(data) {
        this.gagalBerturut = data.status === 'galat' ? this.gagalBerturut + 1 : 0;
        this.status = data.status;
        this.pesan = data.pesan ?? '';

        if (data.status === 'lunas') {
            this.kirimKonfirmasi();
        }

        // Tagihan sudah tidak ada di server (mis. Midtrans dimatikan): tampilkan POS terbaru
        if (data.status === 'tidak_ada') {
            window.location.reload();
        }
    },

    kirimKonfirmasi() {
        if (this.konfirmasiTerkirim) {
            return;
        }
        this.konfirmasiTerkirim = true;
        this.$refs.formKonfirmasi.requestSubmit();
    },

    async salinTautan() {
        try {
            await navigator.clipboard.writeText(this.urlQr);
            this.salinGagal = false;
            this.tampilDisalin = true;
            setTimeout(() => (this.tampilDisalin = false), 4000);
        } catch {
            // Clipboard ditolak browser: tautan tampil di kotak teks untuk disalin manual
            this.salinGagal = true;
            this.$nextTick(() => this.$refs.tautanManual.select());
        }
    },
}));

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
        Copy,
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
