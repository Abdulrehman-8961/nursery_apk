<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 11px; }
    h1 { font-size: 20px; margin: 0 0 3px; }
    h2 { font-size: 13px; margin: 16px 0 6px; border-bottom: 1px solid #9ca3af; padding-bottom: 3px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #d1d5db; padding: 9px 7px; text-align: left; vertical-align: top; }
    th { width: 32%; background: #f3f4f6; font-weight: bold; }
    .small { font-size: 9px; color: #6b7280; }
    .box { display: inline-block; width: 10px; height: 10px; border: 1px solid #374151; margin: 0 4px 0 10px; vertical-align: middle; }
    .notes td { height: 70px; }
</style>
</head>
<body>
<h1>New staff member form</h1>
<div class="small">{{ $nursery->name }} &middot; Fill in by hand, then enter the details in Staff &rarr; Add in office.</div>

<h2>Personal details</h2>
<table>
    <tr><th>Full name</th><td></td></tr>
    <tr><th>Email</th><td></td></tr>
    <tr><th>Preferred name</th><td></td></tr>
    <tr><th>Date of birth</th><td></td></tr>
    <tr><th>Phone number</th><td></td></tr>
    <tr><th>National Insurance number</th><td></td></tr>
    <tr><th>Home address</th><td style="height: 45px"></td></tr>
</table>

<h2>Employment details</h2>
<table>
    <tr><th>Job title</th><td></td></tr>
    <tr><th>Employment type</th><td>@foreach (['Full time', 'Part time', 'Bank', 'Volunteer', 'Agency'] as $type)<span class="box"></span>{{ $type }}@endforeach</td></tr>
    <tr><th>Start date</th><td></td></tr>
    <tr><th>Qualification</th><td></td></tr>
    <tr><th>Rooms</th><td>@forelse ($rooms as $room)<span class="box"></span>{{ $room->name }} @empty&nbsp;@endforelse</td></tr>
</table>

<h2>Compliance checks</h2>
<table>
    <tr><th>DBS number</th><td></td></tr>
    <tr><th>DBS expiry date</th><td></td></tr>
    <tr><th>Training certificate expiry date</th><td></td></tr>
    <tr><th>Paediatric first aid expiry date</th><td></td></tr>
</table>

<h2>Emergency contact</h2>
<table>
    <tr><th>Contact name</th><td></td></tr>
    <tr><th>Relationship</th><td></td></tr>
    <tr><th>Contact phone</th><td></td></tr>
</table>

<h2>Staff notes</h2>
<table class="notes"><tr><td></td></tr></table>

<h2>Declaration</h2>
<p>I confirm the information above is correct.</p>
<table>
    <tr><th>Staff signature</th><td></td></tr>
    <tr><th>Date</th><td></td></tr>
</table>
</body>
</html>
