<x-mail::message>
# Te invitaron a {{ $tenantName }}

Te invitaron a colaborar en **{{ $tenantName }}** dentro de {{ config('app.name') }}, con el rol de **{{ $role }}**.

<x-mail::button :url="$acceptUrl">
Aceptar invitación
</x-mail::button>

Si no esperabas esta invitación, puedes ignorar este correo.

Saludos,<br>
{{ config('app.name') }}
</x-mail::message>
