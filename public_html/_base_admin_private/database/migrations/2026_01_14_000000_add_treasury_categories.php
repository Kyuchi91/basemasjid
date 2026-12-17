<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('lookup', 100);
            $table->string('account_code', 12)->index();
            $table->foreign('account_code')->references('code')->on('accounts');
            $table->unique(['account_code', 'lookup']);
        });

        Schema::create('document_treasury_categories', function (Blueprint $table) {
            $table->foreignId('document_id')->constrained('documents');
            $table->primary('document_id');
            $table->foreignId('category_id')->constrained('treasury_categories');
            $table->index('category_id');
        });

        $friday = DB::table('settings')->where('key', 'friday_collection_account')->value('value');
        $this->categories($friday, ['Kutipan Jumaat']);
        $this->categories($this->account('4100', 'Sumbangan dan Infaq', 'income'), ['Sumbangan Umum', 'Derma MEPS', 'Tabung Masjid']);
        $this->categories($this->account('5900', 'Perbelanjaan Masjid', 'expense'), ['Perbelanjaan Am']);

        $groups = [
            ['4300', 'Kutipan Program', 'income', ['Kutipan Majlis Ilmu & Kebesaran', 'Kutipan Hari Raya']],
            ['4400', 'Terimaan Wakaf', 'income', ['Harta Wakaf Lain-lain']],
            ['4500', 'Hibah Bank', 'income', ['Hibah Bank Lain-lain']],
            ['4600', 'Geran dan Bantuan', 'income', ['Pejabat Kewangan Negeri']],
            ['4700', 'Terimaan Tanah Perkuburan', 'income', ['Tanah Perkuburan']],
            ['5200', 'Bil dan Utiliti', 'expense', ['Bil Elektrik', 'Bil Air']],
            ['5300', 'Penyelenggaraan Masjid', 'expense', ['Pembaikan Awam', 'Pembaikan Paip/Tandas', 'Elektrik/PA', 'Program Pembersihan']],
            ['5400', 'Program dan Aktiviti', 'expense', ['Majlis Kebesaran', 'Program Khas']],
            ['5500', 'Peralatan Masjid', 'expense', ['Peralatan Masjid']],
            ['5600', 'Pentadbiran Masjid', 'expense', ['Kursus/Mesyuarat', 'AJK & Su Sawit']],
            ['5700', 'Derma dan Saguhati', 'expense', ['Derma Lain-lain', 'Saguhati Guru']],
            ['5800', 'Elaun Petugas Masjid', 'expense', ['Elaun Siak/Bilal', 'Elaun Imam/Bilal']],
        ];
        foreach ($groups as [$preferredCode, $name, $type, $categories]) {
            $this->categories($this->account($preferredCode, $name, $type), $categories);
        }
    }

    private function account(string $preferredCode, string $name, string $type): string
    {
        $accounts = DB::table('accounts');
        $existing = (clone $accounts)->where('name', $name)->where('type', $type)->orderBy('code')->value('code');
        if ($existing !== null) {
            return $existing;
        }

        $code = (int) $preferredCode;
        while (! $accounts->insertOrIgnore(['code' => (string) $code, 'name' => $name, 'type' => $type])) {
            $code++;
        }

        return (string) $code;
    }

    private function categories(?string $code, array $names): void
    {
        if ($code === null || ! DB::table('accounts')->where('code', $code)->exists()) {
            return;
        }

        foreach ($names as $name) {
            DB::table('treasury_categories')->insert([
                'name' => $name, 'lookup' => Str::lower($name), 'account_code' => $code,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_treasury_categories');
        Schema::dropIfExists('treasury_categories');
        // Retain ledger accounts referenced by existing journal entries.
    }
};
