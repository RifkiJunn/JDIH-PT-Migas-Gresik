<?php

namespace App\Notifications;

use App\Models\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Satu bentuk notifikasi untuk semua kejadian: pesan singkat dan tautan, di lonceng dan email.
 * Lonceng langsung tersimpan; email lewat antrean supaya SMTP lambat/gagal tidak menggagalkan approval.
 */
class Pemberitahuan extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  array<string, mixed>  $email  Isi tambahan khusus email: kepala, keterangan, judul, rincian, catatan, tombol. */
    public function __construct(
        public string $pesan,
        public string $url,
        public string $subjek = 'Pemberitahuan JDIH PTGM',
        public array $email = [],
    ) {
        $this->afterCommit();
    }

    /** Pemberitahuan tentang satu dokumen; $kepala menjadi judul email sekaligus awal subjeknya. */
    public static function dokumen(Document $dok, string $pesan, string $kepala, string $keterangan, string $tombol, ?string $catatan = null): self
    {
        return new self($pesan, "/arsip/{$dok->id}", $kepala.': '.Str::limit(Str::squish($dok->judul), 80), [
            'kepala' => $kepala,
            'keterangan' => $keterangan,
            'judul' => $dok->judul,
            'rincian' => array_filter([
                'Jenis' => $dok->category?->nama,
                'Divisi' => $dok->division?->nama,
                'Pengaju' => $dok->pengaju?->name,
                'Berakhir' => $dok->tanggal_berakhir?->translatedFormat('j F Y'),
            ]),
            'catatan' => $catatan,
            'tombol' => $tombol,
        ]);
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function toArray(object $notifiable): array
    {
        return ['pesan' => $this->pesan, 'url' => $this->url];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subjek)
            ->view(['email.pemberitahuan', 'email.pemberitahuan-teks'], [
                'kepala' => 'Pemberitahuan',
                'keterangan' => $this->pesan,
                'judul' => null,
                'rincian' => [],
                'catatan' => null,
                'tombol' => 'Buka di JDIH',
                ...$this->email,
                'nama' => $notifiable->name ?? null,
                'tautan' => url($this->url),
            ]);
    }
}
