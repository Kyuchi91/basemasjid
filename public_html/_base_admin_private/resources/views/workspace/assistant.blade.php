<dialog id="assistant-dialog" class="assistant no-print" lang="ms" aria-labelledby="assistant-title">
    <header class="assistant-heading">
        <h2 id="assistant-title">Pembantu AI</h2>
        <button type="button" class="ico assistant-close" data-assistant-close aria-label="Tutup" autofocus>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
    </header>
    <div class="assistant-log" aria-label="Perbualan" role="log" aria-live="polite" tabindex="0">
        <p class="assistant-empty">Penyata atau laporan apa yang anda perlukan?</p>
    </div>
    <aside class="assistant-suggestions" aria-labelledby="assistant-suggestion-title">
        <h3 id="assistant-suggestion-title">Cadangan</h3>
        <button type="button" data-prompt="Tunjukkan penyata bulanan bulan lepas.">Penyata bulanan<span>Bulan lepas</span></button>
        <button type="button" data-prompt="Sediakan laporan tahunan tahun lepas.">Laporan tahunan<span>Tahun lepas</span></button>
        <button type="button" data-prompt="Tunjukkan penyata pendapatan dan perbelanjaan bulan ini.">Pendapatan dan perbelanjaan<span>Bulan ini</span></button>
        <button type="button" data-prompt="Tunjukkan penyata kutipan Jumaat untuk bulan ini dan bulan lepas.">Kutipan Jumaat<span>Bulan ini dan bulan lepas</span></button>
    </aside>
    <form class="assistant-composer" action="{{ route('assistant.ask', absolute: false) }}" method="post">
        <label for="assistant-message" class="vh">Permintaan laporan</label>
        <textarea id="assistant-message" name="message" rows="2" maxlength="1600" placeholder="Contoh: Penyata bulanan Ogos 2024"></textarea>
        <div class="assistant-controls">
            <button type="button" class="btn alt assistant-voice" data-voice>
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="2.5" width="6" height="13" rx="3"/><path d="M5 11v1a7 7 0 0 0 14 0v-1m-7 8v3m-3 0h6"/></svg>
                <span>Rakam suara</span>
            </button>
            <button type="button" class="btn alt" data-voice-cancel hidden>Batal</button>
            <button type="submit" class="btn" data-assistant-send>Hantar</button>
        </div>
        <p class="assistant-status sub" role="status"></p>
        <p class="assistant-note sub">Gemini memproses teks dan suara. Base Masjid tidak menyimpan sejarah perbualan.</p>
    </form>
</dialog>
