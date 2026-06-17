<x-mail::message>
# Timesheet awaiting your approval

Hi {{ $managerName }},

**{{ $submitterName }}** has submitted a timesheet with **{{ $lineCount }}** {{ \Illuminate\Support\Str::plural('line item', $lineCount) }} for your approval.

@if ($reviewUrl !== '')
<x-mail::button :url="$reviewUrl">
Review timesheet
</x-mail::button>
@endif

Thanks,<br>
Triple One Care
</x-mail::message>
