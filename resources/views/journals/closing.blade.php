<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-bold text-white font-display">Tutup Buku</h2>
            <p class="text-text-muted text-sm mt-1">Proses penutupan periode akuntansi</p>
        </div>
    </x-slot>

    <!-- Info -->
    <div class="mb-6 p-4 rounded-xl bg-blue-500/10 border border-blue-500/30 flex items-start gap-3">
        <span class="material-symbols-outlined text-blue-400 mt-0.5">info</span>
        <div class="text-sm text-blue-400">
            <p class="font-medium mb-1">Tentang Tutup Buku</p>
            <p class="text-blue-400/80">Proses tutup buku akan memindahkan saldo akun Pendapatan dan Beban ke akun Ikhtisar Laba-Rugi, lalu ke Laba Ditahan. Pastikan semua transaksi periode berjalan sudah dicatat sebelum melakukan tutup buku.</p>
        </div>
    </div>

    <!-- Period Selection -->
    <div class="rounded-2xl border border-border-dark bg-surface-dark/30 p-6 mb-6">
        <h3 class="text-lg font-bold text-white mb-4">Pilih Periode</h3>
        <form id="closingForm" class="space-y-4" onsubmit="event.preventDefault();">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-text-muted mb-2">Tahun</label>
                    <select id="year" class="w-full px-4 py-3 rounded-xl bg-surface-dark border border-border-dark text-white focus:border-primary focus:ring-primary">
                        @for($y = now()->year; $y >= now()->year - 5; $y--)
                        <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-text-muted mb-2">Bulan (opsional)</label>
                    <select id="month" class="w-full px-4 py-3 rounded-xl bg-surface-dark border border-border-dark text-white focus:border-primary focus:ring-primary">
                        <option value="">Tutup Tahunan</option>
                        @foreach(['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $i => $name)
                        <option value="{{ $i + 1 }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <x-btn type="primary" onclick="previewClosing()">
                <span class="material-symbols-outlined text-xl">preview</span>
                Preview Jurnal Penutup
            </x-btn>
        </form>
    </div>

    <!-- Preview Section (Hidden initially) -->
    <div id="previewSection" class="hidden">
        <div class="rounded-2xl border border-border-dark bg-surface-dark/30 overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-border-dark bg-surface-highlight/30">
                <h3 class="font-bold text-white">Preview Jurnal Penutup</h3>
            </div>
            <div class="p-6">
                <div class="space-y-4" id="previewContent">
                    <!-- Will be filled by JavaScript -->
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <x-btn type="secondary" onclick="hidePreview()">Batal</x-btn>
            <x-btn type="primary" onclick="executeClosing()" id="executeBtn">
                <span class="material-symbols-outlined text-xl">lock</span>
                Eksekusi Tutup Buku
            </x-btn>
        </div>
    </div>

    <!-- Note -->
    <div class="mt-6 p-4 rounded-xl border border-border-dark bg-surface-dark/30">
        <h4 class="text-white font-bold mb-2">Catatan Penting:</h4>
        <ul class="text-sm text-text-muted space-y-1 list-disc list-inside">
            <li>Tutup buku akan membuat jurnal penutup secara otomatis</li>
            <li>Saldo akun Pendapatan akan dipindahkan ke Ikhtisar Laba-Rugi</li>
            <li>Saldo akun Beban akan dipindahkan ke Ikhtisar Laba-Rugi</li>
            <li>Selisih Laba/Rugi akan dipindahkan ke Laba Ditahan</li>
            <li>Proses ini tidak dapat dibatalkan, pastikan data sudah benar</li>
        </ul>
    </div>

    @push('scripts')
    <script>
        let previewData = null;

        async function previewClosing() {
            const year = document.getElementById('year').value;
            const month = document.getElementById('month').value;
            
            try {
                const response = await fetch('/journals/closing/preview', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ year: parseInt(year), month: month ? parseInt(month) : null })
                });

                const result = await response.json();
                
                if (!result.success) {
                    alert(result.message || 'Terjadi kesalahan');
                    return;
                }

                previewData = result.data;
                renderPreview(result.data);
                document.getElementById('previewSection').classList.remove('hidden');

            } catch (error) {
                console.error(error);
                alert('Terjadi kesalahan saat memuat preview');
            }
        }

        function renderPreview(data) {
            const formatRupiah = (num) => 'Rp ' + Math.abs(num).toLocaleString('id-ID');
            
            let html = `
                <div class="text-text-muted text-sm mb-4">
                    Periode: <span class="text-white font-medium">${data.period}</span>
                </div>
            `;

            // Revenue accounts
            if (data.revenue_accounts.length > 0) {
                html += `
                    <div class="p-4 rounded-xl bg-green-500/10 border border-green-500/30 mb-3">
                        <h4 class="text-green-400 font-bold mb-2">Menutup Akun Pendapatan</h4>
                        <div class="space-y-1 text-sm">
                            ${data.revenue_accounts.map(a => `
                                <div class="flex justify-between">
                                    <span class="text-text-muted">${a.code} - ${a.name}</span>
                                    <span class="text-green-400">Debit: ${formatRupiah(a.balance)}</span>
                                </div>
                            `).join('')}
                        </div>
                        <div class="mt-2 pt-2 border-t border-green-500/30 flex justify-between font-bold">
                            <span class="text-white">Total Pendapatan</span>
                            <span class="text-green-400">${formatRupiah(data.total_revenue)}</span>
                        </div>
                    </div>
                `;
            }

            // Expense accounts
            if (data.expense_accounts.length > 0) {
                html += `
                    <div class="p-4 rounded-xl bg-red-500/10 border border-red-500/30 mb-3">
                        <h4 class="text-red-400 font-bold mb-2">Menutup Akun Beban</h4>
                        <div class="space-y-1 text-sm">
                            ${data.expense_accounts.map(a => `
                                <div class="flex justify-between">
                                    <span class="text-text-muted">${a.code} - ${a.name}</span>
                                    <span class="text-red-400">Kredit: ${formatRupiah(a.balance)}</span>
                                </div>
                            `).join('')}
                        </div>
                        <div class="mt-2 pt-2 border-t border-red-500/30 flex justify-between font-bold">
                            <span class="text-white">Total Beban</span>
                            <span class="text-red-400">${formatRupiah(data.total_expense)}</span>
                        </div>
                    </div>
                `;
            }

            // Net Income
            const isProfit = data.net_income >= 0;
            html += `
                <div class="p-4 rounded-xl ${isProfit ? 'bg-primary/10 border-primary/30' : 'bg-orange-500/10 border-orange-500/30'} border">
                    <div class="flex justify-between items-center">
                        <span class="text-white font-bold">${isProfit ? 'Laba Bersih' : 'Rugi Bersih'}</span>
                        <span class="${isProfit ? 'text-primary' : 'text-orange-400'} font-bold text-xl">${formatRupiah(data.net_income)}</span>
                    </div>
                    <p class="text-text-muted text-sm mt-1">
                        ${data.net_income > 0 ? 'Atur alokasi laba periode berjalan di bawah ini (Total harus 100%).' : 'Akan dipindahkan 100% ke Laba Ditahan.'}
                    </p>
                </div>
            `;

            // Custom Profit Allocation UI (only when net_income > 0)
            if (data.net_income > 0) {
                html += `
                    <div class="p-4 rounded-xl bg-surface-dark/60 border border-border-dark mt-4">
                        <div class="flex justify-between items-center mb-3">
                            <div>
                                <h4 class="text-white font-bold">Alokasi Laba Periode Berjalan</h4>
                                <p class="text-xs text-text-muted">Pilih akun tujuan (Ekuitas / Utang) dan tentukan persentasenya.</p>
                            </div>
                            <button type="button" onclick="addAllocationRow()" class="px-3 py-1.5 rounded-lg bg-primary/20 text-primary hover:bg-primary/30 text-xs font-medium flex items-center gap-1 transition">
                                <span class="material-symbols-outlined text-sm">add</span>
                                Tambah Alokasi
                            </button>
                        </div>
                        <div id="allocationRows" class="space-y-2"></div>
                        <div class="mt-3 pt-3 border-t border-border-dark flex justify-between items-center text-sm">
                            <span class="text-text-muted font-medium">Total Alokasi:</span>
                            <span id="totalAllocationBadge" class="font-bold text-green-400">100% (Rp ${data.net_income.toLocaleString('id-ID')})</span>
                        </div>
                    </div>
                `;
            }

            document.getElementById('previewContent').innerHTML = html;

            if (data.net_income > 0) {
                initAllocations(data);
            }
        }

        function initAllocations(data) {
            const container = document.getElementById('allocationRows');
            container.innerHTML = '';
            if (Array.isArray(data.preset_allocations) && data.preset_allocations.length > 0) {
                data.preset_allocations.forEach(item => {
                    addAllocationRow(item.coa_id, item.percentage);
                });
            } else {
                const defaultCoaId = data.default_retained_id || (data.allocation_accounts[0]?.id ?? '');
                addAllocationRow(defaultCoaId, 100);
            }
        }

        function addAllocationRow(selectedCoaId = '', percentage = '') {
            const container = document.getElementById('allocationRows');
            const accounts = previewData?.allocation_accounts || [];
            const row = document.createElement('div');
            row.className = 'allocation-row grid grid-cols-1 md:grid-cols-12 gap-2 items-center';

            const optionsHtml = accounts.map(acc => {
                const selected = String(acc.id) === String(selectedCoaId) ? 'selected' : '';
                return `<option value="${acc.id}" ${selected}>${acc.code} - ${acc.name} (${acc.type})</option>`;
            }).join('');

            row.innerHTML = `
                <div class="md:col-span-6">
                    <select class="alloc-coa w-full px-3 py-2 rounded-lg bg-surface-dark border border-border-dark text-white text-sm focus:border-primary focus:ring-primary">
                        <option value="">-- Pilih Akun Tujuan --</option>
                        ${optionsHtml}
                    </select>
                </div>
                <div class="md:col-span-2">
                    <div class="relative">
                        <input type="number" step="0.01" min="0.01" max="100" value="${percentage}" oninput="recalcAllocations()" placeholder="0" class="alloc-pct w-full px-3 py-2 pr-7 rounded-lg bg-surface-dark border border-border-dark text-white text-sm focus:border-primary focus:ring-primary" />
                        <span class="absolute right-2.5 top-2 text-text-muted text-sm">%</span>
                    </div>
                </div>
                <div class="md:col-span-3 text-right text-sm text-text-muted alloc-amount">
                    Rp 0
                </div>
                <div class="md:col-span-1 text-right">
                    <button type="button" onclick="removeAllocationRow(this)" class="p-1.5 rounded-lg text-red-400 hover:bg-red-500/10 transition" title="Hapus">
                        <span class="material-symbols-outlined text-lg">delete</span>
                    </button>
                </div>
            `;
            container.appendChild(row);
            recalcAllocations();
        }

        function removeAllocationRow(btn) {
            const rows = document.querySelectorAll('#allocationRows .allocation-row');
            if (rows.length <= 1) {
                alert('Minimal harus ada 1 baris alokasi laba.');
                return;
            }
            btn.closest('.allocation-row').remove();
            recalcAllocations();
        }

        function recalcAllocations() {
            if (!previewData || previewData.net_income <= 0) return;
            const netIncome = previewData.net_income;
            const rows = document.querySelectorAll('#allocationRows .allocation-row');
            let totalPct = 0;

            rows.forEach(row => {
                const pct = parseFloat(row.querySelector('.alloc-pct').value) || 0;
                totalPct += pct;
                const amount = Math.round(netIncome * (pct / 100));
                row.querySelector('.alloc-amount').textContent = 'Rp ' + amount.toLocaleString('id-ID');
            });

            const badge = document.getElementById('totalAllocationBadge');
            const isValid = Math.abs(totalPct - 100) <= 0.01;
            badge.className = `font-bold ${isValid ? 'text-green-400' : 'text-red-400'}`;
            badge.textContent = `${totalPct.toFixed(2).replace(/\.00$/, '')}% (Rp ${Math.round(netIncome * (totalPct / 100)).toLocaleString('id-ID')})`;
        }

        function hidePreview() {
            document.getElementById('previewSection').classList.add('hidden');
            previewData = null;
        }

        async function executeClosing() {
            const year = document.getElementById('year').value;
            const month = document.getElementById('month').value;

            let allocations = null;
            if (previewData && previewData.net_income > 0) {
                const rows = document.querySelectorAll('#allocationRows .allocation-row');
                allocations = [];
                let totalPct = 0;
                const usedCoa = new Set();

                for (const row of rows) {
                    const coaId = row.querySelector('.alloc-coa').value;
                    const pct = parseFloat(row.querySelector('.alloc-pct').value) || 0;

                    if (!coaId) {
                        alert('Semua baris alokasi harus memilih akun tujuan.');
                        return;
                    }
                    if (usedCoa.has(coaId)) {
                        alert('Akun alokasi tidak boleh duplikat.');
                        return;
                    }
                    if (pct <= 0) {
                        alert('Persentase alokasi harus lebih dari 0%.');
                        return;
                    }

                    usedCoa.add(coaId);
                    totalPct += pct;
                    allocations.push({ coa_id: parseInt(coaId), percentage: pct });
                }

                if (Math.abs(totalPct - 100) > 0.01) {
                    alert('Total persentase alokasi laba harus tepat 100%.');
                    return;
                }
            }

            if (!confirm('Yakin ingin melakukan tutup buku? Proses ini tidak dapat dibatalkan.')) return;

            const btn = document.getElementById('executeBtn');
            btn.disabled = true;
            btn.innerHTML = '<span class="material-symbols-outlined text-xl animate-spin">progress_activity</span> Memproses...';

            try {
                const payload = { year: parseInt(year), month: month ? parseInt(month) : null };
                if (allocations) {
                    payload.allocations = allocations;
                }

                const response = await fetch('/journals/closing/execute', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify(payload)
                });

                const result = await response.json();
                
                if (result.success) {
                    alert('Tutup buku berhasil! Jurnal penutup telah dibuat.\n\nLaba/Rugi: Rp ' + Math.abs(result.data.net_income).toLocaleString('id-ID'));
                    hidePreview();
                    window.location.reload();
                } else {
                    alert(result.message || 'Terjadi kesalahan');
                }

            } catch (error) {
                console.error(error);
                alert('Terjadi kesalahan saat eksekusi tutup buku');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<span class="material-symbols-outlined text-xl">lock</span> Eksekusi Tutup Buku';
            }
        }
    </script>
    @endpush
</x-app-layout>
