<x-email.layout :brand="$brand" :title="$headline" :preheader="$text ?: $headline">
    @if ($text)
        <x-email.note :author="$senderName.' wrote'">{{ $text }}</x-email.note>
    @endif
    @if ($facts)
        <table role="presentation" cellpadding="0" cellspacing="0" style="margin: 18px 0 0;">
            @foreach ($facts as $label => $value)
                <tr>
                    <td style="padding: 3px 16px 3px 0; font-size: 13px; color: #64748b; vertical-align: top;">{{ $label }}</td>
                    <td style="padding: 3px 0; font-size: 13px; color: #0f172a;">{{ $value }}</td>
                </tr>
            @endforeach
        </table>
    @endif
    <x-email.button :brand="$brand" :href="$openUrl">{{ $button }}</x-email.button>
    <x-slot:footer>
        <p style="margin: 0;">You get this because you run the office. Turn it off in RoutePilot under Settings, Notifications.</p>
    </x-slot:footer>
</x-email.layout>
