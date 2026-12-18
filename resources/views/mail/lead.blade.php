{{ $lead->request_type->label() }} · {{ $lead->lead_number }}
{{ $lead->name }}
{{ $lead->phone }}
{{ $lead->email }}

{{ $lead->message }}

@if ($lead->form_data['sketch'] ?? null)
Эскиз доступен в карточке заявки.
@endif
{{ route('platform.leads.edit', $lead) }}
