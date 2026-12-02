<x-filament-panels::page.simple>
    <div
        class="siaa-login-split"
        x-data="{ shaking: false }"
        x-on:login-failed.window="
            shaking = true;
            setTimeout(() => shaking = false, 450);
            $nextTick(() => {
                const pw = document.getElementById('siaa-login-password');
                if (pw) { pw.focus(); pw.select(); }
            });
        "
        x-bind:class="{ 'siaa-shake': shaking }"
    >
        {{-- Panel Kiri (Desktop) / Header Ringkas (HP) --}}
        <aside class="siaa-login-aside">
            <div class="siaa-login-brand">
                <div class="siaa-login-logo" aria-hidden="true">S</div>
                <div>
                    <div class="siaa-login-badge">SIAA</div>
                    <div class="siaa-login-subtitle">Sistem Informasi Anak Asuh</div>
                </div>
            </div>

            <div class="siaa-login-copy">
                <h2 class="siaa-serif">Pendampingan anak asuh yang rapi dan terpantau.</h2>
                <p>Kelola identitas, riwayat pendidikan, kunjungan rumah, dan tautan dokumen dalam satu panel terstruktur.</p>

                <ul class="siaa-login-points">
                    <li>Akses berbasis peran (Admin, PIC, Viewer)</li>
                    <li>Pelacakan jenjang pendidikan &amp; kenaikan kelas</li>
                    <li>Perlindungan nomor KK &amp; jejak audit aktivitas</li>
                </ul>
            </div>
        </aside>

        {{-- Panel Kanan: Form Login --}}
        <section class="siaa-login-form-panel" aria-label="Form Login">
            {{ $this->content }}
        </section>
    </div>
</x-filament-panels::page.simple>
