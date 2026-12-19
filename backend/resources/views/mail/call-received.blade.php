<!DOCTYPE html>
<html lang="en">
<body style="margin:0; padding:24px; background:#f4f5f7; font-family:Arial, Helvetica, sans-serif; color:#222222;">
<div style="max-width:560px; margin:0 auto; padding:24px; background:#ffffff; border-radius:8px;">
  <h1 style="margin:0 0 4px; font-size:20px;">New call for {{ $businessName }}</h1>
  <p style="margin:0 0 20px; font-size:14px; color:#666666;">Your AI receptionist answered this call.</p>
@if (filled($summary))
  <p style="margin:0 0 20px; padding:12px 16px; background:#f4f5f7; border-radius:6px; font-size:15px; line-height:1.5;">{!! nl2br(e($summary)) !!}</p>
@endif
  <table cellpadding="0" cellspacing="0" style="width:100%; font-size:15px;">
@foreach ($details as $label => $value)
    <tr>
      <td style="padding:6px 16px 6px 0; width:150px; color:#666666; vertical-align:top;">{{ $label }}</td>
      <td style="padding:6px 0; vertical-align:top;">{{ $value }}</td>
    </tr>
@endforeach
  </table>
  <p style="margin:20px 0 0; font-size:12px; color:#666666;">These details were taken down automatically, so please check them with the caller.</p>
</div>
</body>
</html>
