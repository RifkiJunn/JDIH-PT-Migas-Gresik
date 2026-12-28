import { Link, router } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { Kosong, Panel, Penomoran, Tombol } from '@/components/ui';
import { Kepala } from '@/layouts/internal';
import { cx, waktuLalu } from '@/lib';
import type { Halaman } from '@/types';

type Notif = { id: string; pesan: string; waktu: string; dibaca: boolean };

export default function PusatNotifikasi({ daftar, filter, jumlah }: {
    daftar: Halaman<Notif>;
    filter: 'semua' | 'belum';
    jumlah: { semua: number; belum: number };
}) {
    const tab = (nilai: 'semua' | 'belum', label: string, n: number) => (
        <Link
            href={nilai === 'semua' ? '/notifikasi' : '/notifikasi?filter=belum'}
            preserveScroll
            aria-current={filter === nilai ? 'page' : undefined}
            className={cx('rounded-lg px-3 py-1.5 text-sm font-medium', filter === nilai ? 'bg-primary text-on-primary' : 'text-muted hover:bg-primary/8 hover:text-ink')}
        >
            {label} <span className="tabular">({n})</span>
        </Link>
    );

    return (
        <>
            <Kepala
                judul="Notifikasi"
                keterangan="Semua pemberitahuan terkait pengajuan dan masa berlaku dokumen."
                aksi={jumlah.belum > 0 && (
                    <Tombol varian="secondary" onClick={() => router.post('/notifikasi/baca-semua', {}, { preserveScroll: true })}>
                        Tandai semua dibaca
                    </Tombol>
                )}
            />
            <Panel>
                <div className="flex gap-1 border-b border-line px-4 py-3">
                    {tab('semua', 'Semua', jumlah.semua)}
                    {tab('belum', 'Belum dibaca', jumlah.belum)}
                </div>
                {daftar.data.length ? (
                    <ul className="divide-y divide-line">
                        {daftar.data.map((n) => (
                            <li key={n.id}>
                                <Link href={`/notifikasi/${n.id}`} className={cx('flex gap-3 px-5 py-3.5 hover:bg-surface', !n.dibaca && 'bg-primary/4')}>
                                    <span className={cx('mt-1.5 size-2 shrink-0 rounded-full', n.dibaca ? 'bg-transparent' : 'bg-accent')} aria-hidden />
                                    <span className="min-w-0">
                                        <span className={cx('block text-sm', !n.dibaca && 'font-medium')}>{n.pesan}</span>
                                        <span className="text-xs text-muted">{waktuLalu(n.waktu)} · {n.dibaca ? 'dibaca' : 'belum dibaca'}</span>
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <div className="p-5">
                        <Kosong ikon={<Bell />} judul={filter === 'belum' ? 'Semua notifikasi sudah dibaca' : 'Belum ada notifikasi'} />
                    </div>
                )}
            </Panel>
            <Penomoran halaman={daftar} />
        </>
    );
}
