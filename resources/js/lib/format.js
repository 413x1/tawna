const ZONA = 'Asia/Jakarta';

export function tanggal(nilai, opsi = {}) {
    if (!nilai) return '—';
    // Kolom DATE (YYYY-MM-DD) ditampilkan apa adanya tanpa geser zona.
    const d = /^\d{4}-\d{2}-\d{2}$/.test(nilai) ? new Date(`${nilai}T00:00:00Z`) : new Date(nilai);
    const zona = /^\d{4}-\d{2}-\d{2}$/.test(nilai) ? 'UTC' : ZONA;
    return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: zona, ...opsi }).format(d);
}

export function waktu(nilai) {
    if (!nilai) return '—';
    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', timeZone: ZONA,
    }).format(new Date(nilai));
}

export function ukuran(byte) {
    if (byte == null) return '';
    if (byte < 1024) return `${byte} B`;
    if (byte < 1024 * 1024) return `${Math.round(byte / 1024)} KB`;
    return `${(byte / 1024 / 1024).toFixed(1).replace('.', ',')} MB`;
}

export function angka(n) {
    return new Intl.NumberFormat('id-ID').format(n ?? 0);
}

export const LABEL_IZIN = {
    SP_SETNEG: 'SP Setneg',
    RPTKA: 'RPTKA Non-DKPTKA',
    IZIN_TINGGAL_DINAS: 'Visa / Izin Tinggal Dinas / MERP',
    ITAS: 'VITAS / ITAS / MERP',
    VITAS: 'VITAS',
    MERP: 'MERP',
    EPO: 'EPO',
};

export const LABEL_PENUGASAN = { DRAF: 'Draf', AKTIF: 'Aktif', SELESAI: 'Selesai', BERAKHIR: 'Berakhir' };
