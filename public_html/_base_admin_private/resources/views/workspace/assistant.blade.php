<template id="assistant-template">
    <section class="assistant" lang="ms" aria-labelledby="assistant-title">
        <div class="assistant-main">
            <header class="assistant-heading">
                <h1 id="assistant-title">Pembantu AI</h1>
                <p class="sub">Cari penyata dan laporan kewangan masjid.</p>
            </header>
            <div class="assistant-log" aria-label="Perbualan" role="log" aria-live="polite">
                <p class="assistant-empty">Penyata atau laporan apa yang anda perlukan?</p>
            </div>
            <form class="assistant-composer" action="{{ route('assistant.ask', absolute: false) }}" method="post">
                <div class="assistant-attachment" hidden>
                    <audio controls preload="metadata" aria-label="Pratonton rakaman suara"></audio>
                    <button type="button" class="btn alt sm" data-voice-remove>Buang rakaman</button>
                </div>
                <label for="assistant-message" class="vh">Permintaan laporan</label>
                <textarea id="assistant-message" name="message" rows="2" maxlength="1600" placeholder="Contoh: Penyata bulanan Ogos 2024"></textarea>
                <div class="assistant-controls">
                    <button type="button" class="btn alt" data-voice>Rakam suara</button>
                    <button type="submit" class="btn" data-assistant-send>Hantar</button>
                </div>
                <p class="assistant-status sub" role="status"></p>
            </form>
            <p class="assistant-note sub">Teks atau rakaman yang dihantar diproses oleh Gemini. Base Masjid tidak menyimpan sejarah perbualan.</p>
        </div>
        <aside class="assistant-suggestions" aria-labelledby="assistant-suggestion-title">
            <h2 id="assistant-suggestion-title">Cadangan</h2>
            <button type="button" data-prompt="Tunjukkan penyata bulanan bulan lepas.">Penyata bulanan<span>Bulan lepas</span></button>
            <button type="button" data-prompt="Sediakan laporan tahunan tahun lepas.">Laporan tahunan<span>Tahun lepas</span></button>
            <button type="button" data-prompt="Tunjukkan penyata pendapatan dan perbelanjaan bulan ini.">Pendapatan dan perbelanjaan<span>Bulan ini</span></button>
            <button type="button" data-prompt="Tunjukkan penyata kutipan Jumaat untuk bulan ini dan bulan lepas.">Kutipan Jumaat<span>Bulan ini dan bulan lepas</span></button>
        </aside>
    </section>
</template>
