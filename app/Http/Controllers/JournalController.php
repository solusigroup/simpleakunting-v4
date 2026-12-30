<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\JournalItem;
use App\Services\JournalAiAssistantService;
use App\Traits\ValidatesCashBalance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JournalController extends Controller
{
    use ValidatesCashBalance;
    /**
     * GET /journals
     * List Jurnal Umum.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $company = $user->company;

        $query = Journal::where('company_id', $company->id)
            ->with(['businessUnit:id,name', 'contact:id,name,type', 'items:id,journal_id,coa_id,debit,credit'])
            ->orderBy('date', 'desc');

        // Date filters
        if ($request->has('date_start')) {
            $query->where('date', '>=', $request->date_start);
        }
        if ($request->has('date_end')) {
            $query->where('date', '<=', $request->date_end);
        }

        // Source filter
        if ($request->has('source')) {
            $query->where('source', $request->source);
        }

        // Unit filter (BUMDesa)
        if ($request->has('unit_id')) {
            $query->where('business_unit_id', $request->unit_id);
        }

        // Search filter (Deskripsi atau Nominal Debet/Kredit)
        if ($request->filled('search')) {
            $search = trim($request->search);
            $numeric = preg_replace('/[^0-9]/', '', $search);
            $isNumericQuery = $numeric !== '' && preg_match('/^\s*(Rp\.?\s*)?[\d.,]+\s*$/i', $search);

            $query->where(function ($q) use ($search, $numeric, $isNumericQuery) {
                $q->where('description', 'like', "%{$search}%");
                if ($isNumericQuery) {
                    $amount = (float) $numeric;
                    $q->orWhereHas('items', function ($itemQuery) use ($amount) {
                        $itemQuery->where('debit', $amount)
                                  ->orWhere('credit', $amount);
                    });
                }
            });
        }

        $journals = $query->paginate(20);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $journals,
            ]);
        }

        return view('journals.index', compact('journals'));
    }

    /**
     * POST /journals/manual
     * Input Jurnal Manual dengan validasi double-entry.
     * 
     * PENTING: SUM(debit) harus == SUM(credit)
     * Jika tidak seimbang, tolak dengan Error 422.
     */
    public function storeManual(Request $request): JsonResponse
    {
        $user = $request->user();
        
        // Only Manajer and above can create manual journals
        if (!$user->canApprove()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Manajer atau Administrator yang dapat membuat jurnal manual.',
            ], 403);
        }

        $company = $user->company;

        $request->validate([
            'date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'unit_id' => ['nullable', 'exists:business_units,id'],
            'contact_id' => ['nullable', 'exists:contacts,id'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => [
                'required', 
                Rule::exists('chart_of_accounts', 'id')->where('company_id', $company->id)
            ],
            'lines.*.debit' => ['required', 'numeric', 'min:0'],
            'lines.*.credit' => ['required', 'numeric', 'min:0'],
            'lines.*.memo' => ['nullable', 'string'],
        ]);

        // =============================================
        // DOUBLE-ENTRY VALIDATION
        // SUM(debit) must equal SUM(credit)
        // =============================================
        $totalDebit = collect($request->lines)->sum('debit');
        $totalCredit = collect($request->lines)->sum('credit');

        if (abs($totalDebit - $totalCredit) > 0.01) {
            return response()->json([
                'success' => false,
                'message' => 'Jurnal tidak seimbang! Total Debit (' . number_format($totalDebit, 2) . ') harus sama dengan Total Kredit (' . number_format($totalCredit, 2) . ').',
                'errors' => [
                    'total_debit' => $totalDebit,
                    'total_credit' => $totalCredit,
                    'difference' => abs($totalDebit - $totalCredit),
                ],
            ], 422);
        }

        // Validate each line has either debit or credit (not both zero)
        foreach ($request->lines as $index => $line) {
            if ($line['debit'] == 0 && $line['credit'] == 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Baris ke-" . ($index + 1) . " harus memiliki nilai Debit atau Kredit.",
                ], 422);
            }
        }

        // =============================================
        // CASH BALANCE VALIDATION
        // Ensure cash account (1.1.1) never goes negative
        // =============================================
        $cashValidation = $this->validateCashBalance($company, $request->lines);
        
        if (!$cashValidation['valid']) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi ditolak: Saldo kas tidak mencukupi',
                'errors' => [
                    'current_cash_balance' => $cashValidation['current_balance'],
                    'transaction_impact' => $cashValidation['impact'],
                    'new_balance' => $cashValidation['new_balance'],
                    'required_amount' => $cashValidation['required_amount'],
                ],
                'user_message' => sprintf(
                    "Saldo kas saat ini: Rp %s. Transaksi ini memerlukan: Rp %s.",
                    number_format($cashValidation['current_balance'], 0, ',', '.'),
                    number_format($cashValidation['required_amount'], 0, ',', '.')
                ),
            ], 422);
        }

        $journal = DB::transaction(function () use ($request, $company) {
            // Generate reference
            $reference = 'JV-' . now()->format('YmdHis');

            // Create Journal
            $journal = Journal::create([
                'company_id' => $company->id,
                'business_unit_id' => $request->unit_id,
                'contact_id' => $request->contact_id,
                'date' => $request->date,
                'reference' => $reference,
                'description' => $request->description,
                'source' => 'manual',
                'is_posted' => false,
            ]);

            // Create Journal Items
            foreach ($request->lines as $line) {
                JournalItem::create([
                    'journal_id' => $journal->id,
                    'coa_id' => $line['account_id'],
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'memo' => $line['memo'] ?? null,
                ]);
            }

            return $journal;
        });

        return response()->json([
            'success' => true,
            'message' => 'Jurnal manual berhasil dibuat.',
            'data' => $journal->load('items.account'),
        ], 201);
    }

    /**
     * GET /journals/{id}
     * Detail Jurnal.
     */
    public function show(Request $request, int $id)
    {
        $user = $request->user();
        
        $journal = Journal::where('company_id', $user->company->id)
            ->with(['items.account', 'businessUnit', 'contact'])
            ->findOrFail($id);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $journal,
            ]);
        }

        return view('journals.show', compact('journal'));
    }

    /**
     * PATCH /journals/{id}/toggle-post
     * Toggle status posting (Valid?posted).
     */
    public function togglePost(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user->canApprove()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Manajer atau Administrator yang dapat memposting jurnal.',
            ], 403);
        }

        $journal = Journal::where('company_id', $user->company->id)->findOrFail($id);
        
        $journal->is_posted = !$journal->is_posted;
        $journal->save();

        return response()->json([
            'success' => true,
            'message' => $journal->is_posted ? 'Jurnal berhasil diposting.' : 'Jurnal dibatalkan postingnya.',
            'data' => [
                'is_posted' => $journal->is_posted
            ]
        ]);
    }

    /**
     * POST /journals/bulk-post
     * Bulk post selected journals.
     */
    public function bulkPost(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->canApprove()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Manajer atau Administrator yang dapat memposting jurnal.',
            ], 403);
        }

        $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:journals,id'],
        ]);

        $journals = Journal::where('company_id', $user->company->id)
            ->whereIn('id', $request->ids)
            ->where('is_posted', false)
            ->get();

        $successCount = 0;
        $failedCount = 0;

        DB::transaction(function () use ($journals, &$successCount, &$failedCount) {
            foreach ($journals as $journal) {
                if ($journal->post()) {
                    $successCount++;
                } else {
                    $failedCount++;
                }
            }
        });

        if ($successCount === 0 && $failedCount > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memposting jurnal. Pastikan jurnal seimbang.',
            ], 422);
        }

        $message = "Berhasil memposting {$successCount} jurnal.";
        if ($failedCount > 0) {
            $message .= " ({$failedCount} jurnal gagal diposting karena tidak seimbang)";
        }

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }

    /**
     * DELETE /journals/{id}
     * Hapus jurnal jika belum diposting.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user->canApprove()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki otoritas untuk menghapus jurnal.',
            ], 403);
        }

        $journal = Journal::where('company_id', $user->company->id)->findOrFail($id);

        if ($journal->is_posted) {
            return response()->json([
                'success' => false,
                'message' => 'Jurnal yang sudah diposting tidak dapat dihapus. Silakan batalkan posting terlebih dahulu jika ingin menghapus.',
            ], 422);
        }

        $journal->delete();

        return response()->json([
            'success' => true,
            'message' => 'Jurnal berhasil dihapus.',
        ]);
    }

    /**
     * PUT /journals/{id}
     * Update Jurnal Manual.
     */
    public function updateManual(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        
        // Only Manajer and above can edit manual journals
        if (!$user->canApprove()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Manajer atau Administrator yang dapat mengubah jurnal manual.',
            ], 403);
        }

        $company = $user->company;

        $journal = Journal::where('company_id', $company->id)->findOrFail($id);

        if ($journal->is_posted) {
            return response()->json([
                'success' => false,
                'message' => 'Jurnal yang sudah diposting tidak dapat diubah. Silakan batalkan posting terlebih dahulu jika ingin mengedit.',
            ], 422);
        }

        if ($journal->source !== 'manual' && $journal->source !== 'cash_bank') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya jurnal manual atau kas & bank yang dapat diedit langsung. Jurnal otomatis dari modul lain harus diedit melalui modul asalnya.',
            ], 422);
        }

        $request->validate([
            'date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'unit_id' => ['nullable', 'exists:business_units,id'],
            'contact_id' => ['nullable', 'exists:contacts,id'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => [
                'required', 
                Rule::exists('chart_of_accounts', 'id')->where('company_id', $company->id)
            ],
            'lines.*.debit' => ['required', 'numeric', 'min:0'],
            'lines.*.credit' => ['required', 'numeric', 'min:0'],
            'lines.*.memo' => ['nullable', 'string'],
        ]);

        // =============================================
        // DOUBLE-ENTRY VALIDATION
        // =============================================
        $totalDebit = collect($request->lines)->sum('debit');
        $totalCredit = collect($request->lines)->sum('credit');

        if (abs($totalDebit - $totalCredit) > 0.01) {
            return response()->json([
                'success' => false,
                'message' => 'Jurnal tidak seimbang! Total Debit (' . number_format($totalDebit, 2) . ') harus sama dengan Total Kredit (' . number_format($totalCredit, 2) . ').',
                'errors' => [
                    'total_debit' => $totalDebit,
                    'total_credit' => $totalCredit,
                    'difference' => abs($totalDebit - $totalCredit),
                ],
            ], 422);
        }

        // Validate each line has either debit or credit (not both zero)
        foreach ($request->lines as $index => $line) {
            if ($line['debit'] == 0 && $line['credit'] == 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Baris ke-" . ($index + 1) . " harus memiliki nilai Debit atau Kredit.",
                ], 422);
            }
        }

        // =============================================
        // CASH BALANCE VALIDATION
        // =============================================
        $cashValidation = $this->validateCashBalance($company, $request->lines);
        
        if (!$cashValidation['valid']) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi ditolak: Saldo kas tidak mencukupi',
                'errors' => [
                    'current_cash_balance' => $cashValidation['current_balance'],
                    'transaction_impact' => $cashValidation['impact'],
                    'new_balance' => $cashValidation['new_balance'],
                    'required_amount' => $cashValidation['required_amount'],
                ],
                'user_message' => sprintf(
                    "Saldo kas saat ini: Rp %s. Transaksi ini memerlukan: Rp %s.",
                    number_format($cashValidation['current_balance'], 0, ',', '.'),
                    number_format($cashValidation['required_amount'], 0, ',', '.')
                ),
            ], 422);
        }

        $updatedJournal = DB::transaction(function () use ($request, $journal) {
            // Update Journal
            $journal->update([
                'business_unit_id' => $request->unit_id,
                'contact_id' => $request->contact_id,
                'date' => $request->date,
                'description' => $request->description,
            ]);

            // Re-create Journal Items: delete old ones first
            $journal->items()->delete();

            foreach ($request->lines as $line) {
                JournalItem::create([
                    'journal_id' => $journal->id,
                    'coa_id' => $line['account_id'],
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'memo' => $line['memo'] ?? null,
                ]);
            }

            return $journal;
        });

        return response()->json([
            'success' => true,
            'message' => 'Jurnal manual berhasil diperbarui.',
            'data' => $updatedJournal->load('items.account'),
        ]);
    }

    /**
     * POST /journals/ai-draft
     * Generate a journal draft from natural-language text using Gemini AI.
     */
    public function aiDraft(Request $request, JournalAiAssistantService $aiService): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $company = $request->user()->company;

        try {
            $draft = $aiService->generateDraft($company->id, $validated['prompt']);

            return response()->json([
                'success' => true,
                'data' => $draft,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
