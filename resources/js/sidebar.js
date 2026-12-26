/** Menu samping. Di layar lebar selalu tampil; di HP menjadi laci yang dibuka lewat bilah atas. */
export const sidebar = () => ({
    sidebarOpen: false,
    sentuhX: 0,
    sentuhY: 0,

    init() {
        // halaman di belakang laci tidak ikut tergulir
        this.$watch('sidebarOpen', (buka) => document.documentElement.classList.toggle('overflow-hidden', buka));
        this.tampilkanMenuAktif();
    },

    buka() {
        this.sidebarOpen = true;
        this.tampilkanMenuAktif();
        // elemen yang masih visibility:hidden tidak bisa menerima fokus; tunggu transisi mulai
        setTimeout(() => this.$refs.tutupMenu.focus({ preventScroll: true }), 60);
    },

    tutup() {
        if (!this.sidebarOpen) return;
        this.sidebarOpen = false;
        this.$nextTick(() => this.$refs.bukaMenu.focus({ preventScroll: true }));
    },

    /** Daftar menu lebih panjang dari layar: gulir sampai menu halaman ini terlihat. */
    tampilkanMenuAktif() {
        const nav = document.querySelector('.sidebar__nav');
        const aktif = nav?.querySelector('.menu-aktif');
        if (!aktif) return;
        const n = nav.getBoundingClientRect();
        const a = aktif.getBoundingClientRect();
        if (a.top < n.top || a.bottom > n.bottom) {
            nav.scrollTop += a.top - n.top - (n.height - a.height) / 2;
        }
    },

    mulaiGeser(e) {
        this.sentuhX = e.changedTouches[0].clientX;
        this.sentuhY = e.changedTouches[0].clientY;
    },

    selesaiGeser(e) {
        const x = e.changedTouches[0].clientX - this.sentuhX;
        const y = e.changedTouches[0].clientY - this.sentuhY;
        if (x < -60 && Math.abs(x) > Math.abs(y) * 1.5) this.tutup();
    },
});
