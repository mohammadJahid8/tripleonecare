@props(['url'])
@php
    $brandName = \App\Models\Setting::get('site_name', config('app.name'));
    $logoSetting = \App\Models\Setting::get('site_logo');
    $logoUrl = $logoSetting
        ? asset('storage/'.$logoSetting)
        : asset('images/triple_one_care_130px.png');
@endphp
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ $logoUrl }}" class="logo" alt="{{ $brandName }}" style="max-height: 50px; height: auto; width: auto;">
</a>
</td>
</tr>
