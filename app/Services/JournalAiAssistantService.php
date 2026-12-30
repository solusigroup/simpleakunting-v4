<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class JournalAiAssistantService
{
    /**
     * Generate a balanced journal draft from natural-language transaction text using Gemini.
     */
    public function generateDraft(int $companyId, string $promptText): array
    {
        $apiKey = config('services.gemini.api_key');
        if (empty($apiKey)) {
            throw new RuntimeException('GEMINI_API_KEY belum dikonfigurasi di file .env.');
        }

        $model = config('services.gemini.model', 'gemini-2.5-flash');

        $accounts = ChartOfAccount::where('company_id', $companyId)
            ->where('is_active', true)
            ->where('is_parent', false)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'type', 'normal_balance']);

        if ($accounts->isEmpty()) {
            throw new RuntimeException('Tidak ada akun (COA) aktif yang tersedia untuk perusahaan ini.');
        }

        $coaList = $accounts->map(function ($acc) {
            return "{$acc->id} | {$acc->code} - {$acc->name} ({$acc->type}, normal: {$acc->normal_balance})";
        })->implode("\n");

        $today = now()->toDateString();

        $systemInstruction = <<<PROMPT
Anda adalah asisten akuntansi profesional untuk aplikasi SimpleAkunting.
Tugas Anda adalah mengubah deskripsi transaksi bahasa Indonesia menjadi draft jurnal akuntansi berpasangan (double-entry).

Aturan wajib:
1. Gunakan HANYA `coa_id` yang ada pada daftar Chart of Accounts (COA) di bawah ini.
2. Total `debit` HARUS sama dengan total `credit` (seimbang / balanced).
3. Setiap baris `items` hanya boleh mengisi salah satu: `debit > 0` dengan `credit = 0`, ATAU `credit > 0` dengan `debit = 0`.
4. Jika tanggal tidak disebutkan dalam teks, gunakan tanggal hari ini: {$today}.
5. Format tanggal harus YYYY-MM-DD.

Daftar COA (format: id | kode - nama (tipe, saldo normal)):
{$coaList}
PROMPT;

        $response = Http::timeout(30)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                'systemInstruction' => [
                    'parts' => [
                        ['text' => $systemInstruction],
                    ],
                ],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => $promptText],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.1,
                    'responseMimeType' => 'application/json',
                    'responseSchema' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'date' => ['type' => 'STRING'],
                            'description' => ['type' => 'STRING'],
                            'items' => [
                                'type' => 'ARRAY',
                                'items' => [
                                    'type' => 'OBJECT',
                                    'properties' => [
                                        'coa_id' => ['type' => 'INTEGER'],
                                        'debit' => ['type' => 'NUMBER'],
                                        'credit' => ['type' => 'NUMBER'],
                                        'memo' => ['type' => 'STRING'],
                                    ],
                                    'required' => ['coa_id', 'debit', 'credit', 'memo'],
                                ],
                            ],
                        ],
                        'required' => ['date', 'description', 'items'],
                    ],
                ],
            ]);

        if ($response->failed()) {
            $errorMsg = $response->json('error.message') ?? $response->body();
            throw new RuntimeException('Gagal menghubungi Gemini API: ' . $errorMsg);
        }

        $rawText = $response->json('candidates.0.content.parts.0.text');
        $draft = json_decode((string) $rawText, true);

        if (!is_array($draft) || empty($draft['items']) || !is_array($draft['items'])) {
            throw new RuntimeException('Respons AI tidak menghasilkan format draft jurnal yang valid.');
        }

        $validAccountIds = $accounts->pluck('id')->all();
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        $normalizedItems = [];
        foreach ($draft['items'] as $item) {
            $coaId = (int) ($item['coa_id'] ?? 0);
            if (!in_array($coaId, $validAccountIds, true)) {
                throw new RuntimeException("AI memilih akun (coa_id: {$coaId}) yang tidak valid untuk perusahaan ini.");
            }

            $debit = max(0, (float) ($item['debit'] ?? 0));
            $credit = max(0, (float) ($item['credit'] ?? 0));

            $totalDebit += $debit;
            $totalCredit += $credit;

            $normalizedItems[] = [
                'coa_id' => $coaId,
                'debit' => $debit,
                'credit' => $credit,
                'memo' => (string) ($item['memo'] ?? ''),
            ];
        }

        if (abs($totalDebit - $totalCredit) >= 0.01 || $totalDebit <= 0) {
            throw new RuntimeException('Draft jurnal dari AI tidak seimbang (Debit != Kredit). Silakan coba perjelas deskripsi transaksi.');
        }

        return [
            'date' => (string) ($draft['date'] ?? $today),
            'description' => (string) ($draft['description'] ?? $promptText),
            'items' => $normalizedItems,
        ];
    }
}
