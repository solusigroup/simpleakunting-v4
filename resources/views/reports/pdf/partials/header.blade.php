<div class="header-section">
    <div class="header-logo">
        @if(!empty($company->logo) && file_exists(public_path('storage/' . $company->logo)))
            <img src="{{ public_path('storage/' . $company->logo) }}" alt="{{ $company->name }}">
        @else
            <div class="header-logo-fallback">
                {{ strtoupper(substr($company->name ?? 'S', 0, 1)) }}
            </div>
        @endif
    </div>
    <div class="header-info">
        <div class="company-name">{{ $company->name ?? 'Nama Perusahaan' }}</div>
        <div class="company-details">
            @if(!empty($company->address))
                {{ $company->address }}<br>
            @endif
            @if(!empty($company->phone) || !empty($company->email))
                @if(!empty($company->phone))<strong>Telp:</strong> {{ $company->phone }}@endif
                @if(!empty($company->phone) && !empty($company->email)) &bull; @endif
                @if(!empty($company->email))<strong>Email:</strong> {{ $company->email }}@endif
                <br>
            @endif
            @if(!empty($company->npwp))
                <strong>NPWP:</strong> {{ $company->npwp }}
            @endif
        </div>
    </div>
    <div class="header-badge-box">
        <span class="kop-badge">SAK-EP</span>
        <div class="kop-date">Dicetak: {{ $timestamp ?? now()->format('d/m/Y H:i') }} WIB</div>
    </div>
</div>
<div class="kop-divider"></div>
<div class="kop-divider-sub"></div>
