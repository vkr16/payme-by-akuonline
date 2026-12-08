@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block; text-decoration: none;">
<table align="center" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td style="vertical-align: middle; padding-right: 10px;">
<img src="{{ asset('icons/icon-96x96.png') }}" width="40" height="40" alt="PayMe" style="display: block; width: 40px; height: 40px; border-radius: 12px; border: 0;">
</td>
<td style="vertical-align: middle; text-align: left;">
<span style="display: block; font-size: 18px; line-height: 1; font-weight: 800; letter-spacing: -0.02em; color: #131917;">{{ trim($slot) }}</span>
<span style="display: block; margin-top: 4px; font-size: 11px; line-height: 1; font-weight: 500; color: #94a19b;">by AkuOnline</span>
</td>
</tr>
</table>
</a>
</td>
</tr>
