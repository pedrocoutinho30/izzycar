{{-- <option> de parceiros e fornecedores. $selected = "partner:ID" / "supplier:ID" (opcional). --}}
@if($partners->isNotEmpty())
    <optgroup label="Parceiros">
        @foreach($partners as $p)
            <option value="partner:{{ $p->id }}" @selected(($selected ?? null) === 'partner:' . $p->id)>{{ $p->name }}</option>
        @endforeach
    </optgroup>
@endif
@if($suppliers->isNotEmpty())
    <optgroup label="Fornecedores">
        @foreach($suppliers as $s)
            <option value="supplier:{{ $s->id }}" @selected(($selected ?? null) === 'supplier:' . $s->id)>{{ $s->company_name ?: ($s->contact_name ?: '#' . $s->id) }}</option>
        @endforeach
    </optgroup>
@endif
