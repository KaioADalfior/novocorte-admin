@php
    $zones = [
        'America/Sao_Paulo' => 'Brasília (SP, RJ, MG, Sul, GO, DF…)', 'America/Bahia' => 'Bahia', 'America/Fortaleza' => 'Fortaleza (CE, RN, PB, PI, MA)',
        'America/Recife' => 'Recife (PE)', 'America/Maceio' => 'Maceió (AL, SE)', 'America/Belem' => 'Belém (PA, AP)', 'America/Araguaina' => 'Tocantins',
        'America/Manaus' => 'Manaus (AM)', 'America/Cuiaba' => 'Cuiabá (MT)', 'America/Campo_Grande' => 'Campo Grande (MS)', 'America/Porto_Velho' => 'Porto Velho (RO)',
        'America/Boa_Vista' => 'Boa Vista (RR)', 'America/Santarem' => 'Santarém (oeste do PA)', 'America/Rio_Branco' => 'Rio Branco (AC)',
        'America/Eirunepe' => 'Eirunepé (oeste do AM)', 'America/Noronha' => 'Fernando de Noronha',
    ];
@endphp
<div>
    <label for="fuso_horario" class="field-label">Fuso horário</label>
    <select id="fuso_horario" name="fuso_horario" class="field-input">
        @foreach ($zones as $tz => $label)
            <option value="{{ $tz }}" @selected(old('fuso_horario', $selected ?? 'America/Sao_Paulo') === $tz)>{{ $label }}</option>
        @endforeach
    </select>
    @error('fuso_horario') <p class="field-error">{{ $message }}</p> @enderror
</div>
