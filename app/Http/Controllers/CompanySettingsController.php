<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use Illuminate\Http\Request;

class CompanySettingsController extends Controller
{
    public function edit()
    {
        $company = auth()->user()->company;
        $allocationAccounts = ChartOfAccount::where('company_id', $company->id)
            ->whereIn('type', ['Equity', 'Liability'])
            ->where('is_parent', false)
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'type']);

        return view('company.settings', compact('company', 'allocationAccounts'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'entity_type' => 'required|string|in:UMKM,BUMDesa',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'npwp' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:255',
            'fiscal_start' => 'nullable|date',
            'director_name' => 'nullable|string|max:255',
            'director_title' => 'nullable|string|max:255',
            'secretary_name' => 'nullable|string|max:255',
            'secretary_title' => 'nullable|string|max:255',
            'staff_name' => 'nullable|string|max:255',
            'staff_title' => 'nullable|string|max:255',
            'logo' => 'nullable|image|max:2048',
            'enable_psak69' => 'nullable|boolean',
            'business_sector' => 'nullable|in:general,livestock,plantation,aquaculture,forestry,mixed_agriculture',
            'investor_sharing_debit_coa_id' => 'nullable|exists:chart_of_accounts,id',
            'investor_sharing_credit_coa_id' => 'nullable|exists:chart_of_accounts,id',
            'sidebar_settings' => 'nullable|array',
            'closing_allocations' => 'nullable|array',
            'closing_allocations.*.coa_id' => 'required_with:closing_allocations|integer|exists:chart_of_accounts,id',
            'closing_allocations.*.percentage' => 'required_with:closing_allocations|numeric|min:0.01|max:100',
        ]);

        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('company-logos', 'public');
        }

        // Convert checkbox value
        $validated['enable_psak69'] = $request->boolean('enable_psak69');
        
        // Ensure sidebar_settings is at least an empty array if not provided
        $validated['sidebar_settings'] = $request->input('sidebar_settings', []);

        // Validate & normalize closing_allocations if provided
        $allocations = collect($request->input('closing_allocations', []))
            ->filter(fn($item) => !empty($item['coa_id']) && !empty($item['percentage']))
            ->values();

        if ($allocations->isNotEmpty()) {
            $totalPct = $allocations->sum(fn($item) => (float) $item['percentage']);
            if (abs($totalPct - 100) > 0.01) {
                return back()->withInput()->withErrors([
                    'closing_allocations' => 'Total persentase preset alokasi laba tutup buku harus tepat 100%.',
                ]);
            }
            if ($allocations->pluck('coa_id')->unique()->count() !== $allocations->count()) {
                return back()->withInput()->withErrors([
                    'closing_allocations' => 'Akun pada preset alokasi laba tidak boleh duplikat.',
                ]);
            }
            $validated['closing_allocations'] = $allocations->map(fn($item) => [
                'coa_id' => (int) $item['coa_id'],
                'percentage' => (float) $item['percentage'],
            ])->all();
        } else {
            $validated['closing_allocations'] = null;
        }

        auth()->user()->company->update($validated);

        return redirect()->route('company.settings')->with('success', 'Pengaturan perusahaan berhasil diperbarui');
    }
}
