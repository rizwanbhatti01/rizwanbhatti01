<!DOCTYPE html>
<html><head><meta charset="utf-8">
<style>
  @page { margin: 26mm 14mm 22mm 14mm; }
  * { font-family: 'DejaVu Sans', sans-serif; }
  body { font-size: 8.5pt; color: #1f2933; background: {{ $b['background_color'] ?? '#fff' }}; margin: 0; }
  .hdr { position: fixed; top: -20mm; left: 0; right: 0; height: 16mm; border-bottom: 2px solid {{ $b['primary_color'] ?? '#0B3C5D' }}; }
  .hdr table { width: 100%; }
  .logo { max-height: 12mm; max-width: 45mm; }
  .bank { font-size: 14pt; font-weight: bold; color: {{ $b['primary_color'] ?? '#0B3C5D' }}; }
  .contact { font-size: 7pt; color: #52606d; }
  h2 { font-size: 11pt; color: {{ $b['primary_color'] ?? '#0B3C5D' }}; margin: 0 0 4px 0; }
  table.info { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
  table.info td { padding: 3px 4px; vertical-align: top; }
  td.lbl { width: 22%; color: #52606d; }
  td.val { width: 28%; font-weight: bold; word-wrap: break-word; }
  .sum { width: 100%; border-collapse: collapse; margin: 6px 0 10px; }
  .sum td { border: 1px solid #d9e2ec; padding: 5px 6px; width: 25%; }
  .sum .k { font-size: 7pt; color: #52606d; }
  .sum .v { font-size: 10pt; font-weight: bold; text-align: right; }
  table.tx { width: 100%; border-collapse: collapse; table-layout: fixed; }
  table.tx thead { display: table-header-group; }
  table.tx th { background: {{ $b['primary_color'] ?? '#0B3C5D' }}; color: #fff; font-size: 7.5pt; padding: 4px; text-align: left; }
  table.tx td { border-bottom: 1px solid #e4e7eb; padding: 3px 4px; font-size: 7.5pt; vertical-align: top; word-wrap: break-word; }
  table.tx tr { page-break-inside: avoid; }
  .r { text-align: right; }
  tr.alt td { background: {{ $b['secondary_color'] ?? '#328CC1' }}10; }
  .disc { margin-top: 12px; font-size: 7pt; color: #52606d; page-break-inside: avoid; }
  .foot { font-size: 7pt; color: #52606d; margin-top: 6px; }
</style></head><body>
<div class="hdr"><table><tr>
  @if(($layout['show_logo'] ?? true) && $logo && ($layout['logo_position'] ?? 'left') === 'left')
    <td style="width:50mm"><img class="logo" src="{{ $logo }}"></td>
  @endif
  <td><div class="bank">{{ $b['bank_name'] }}</div>
    <div class="contact">{{ $b['address'] }}<br>
    {{ $b['website'] }} &nbsp;|&nbsp; {{ $b['support_email'] }} &nbsp;|&nbsp; {{ $b['support_phone'] }}</div></td>
  @if(($layout['show_logo'] ?? true) && $logo && ($layout['logo_position'] ?? 'left') === 'right')
    <td style="width:50mm; text-align:right"><img class="logo" src="{{ $logo }}"></td>
  @endif
</tr></table></div>

<h2>Account Statement</h2>
<table class="info">
  <tr><td class="lbl">Customer name</td><td class="val">{{ $acc['customer_name'] }}</td>
      <td class="lbl">Statement reference</td><td class="val">{{ $m['reference'] }}</td></tr>
  <tr><td class="lbl">Account number</td><td class="val">{{ $acc['account_number'] }}</td>
      <td class="lbl">Statement period</td><td class="val">{{ \Carbon\Carbon::parse($m['period_start'])->format('d M Y') }} – {{ \Carbon\Carbon::parse($m['period_end'])->format('d M Y') }}</td></tr>
  <tr><td class="lbl">IBAN</td><td class="val">{{ $acc['iban'] }}</td>
      <td class="lbl">Issue date</td><td class="val">{{ \Carbon\Carbon::parse($m['issue_date'])->format('d M Y') }}</td></tr>
  <tr><td class="lbl">Account type</td><td class="val">{{ $acc['account_type'] }}</td>
      <td class="lbl">Currency</td><td class="val">{{ $acc['currency'] }}</td></tr>
  <tr><td class="lbl">Residential address</td><td class="val" colspan="3">{{ $acc['address'] }}</td></tr>
</table>

<table class="sum"><tr>
  <td><div class="k">Opening balance</div><div class="v">{{ $fmt($calc['opening_balance']) }}</div></td>
  <td><div class="k">Total credits</div><div class="v">{{ $fmt($calc['total_credit']) }}</div></td>
  <td><div class="k">Total debits</div><div class="v">{{ $fmt($calc['total_debit']) }}</div></td>
  <td><div class="k">Closing balance</div><div class="v">{{ $fmt($calc['closing_balance']) }}</div></td>
</tr></table>

<h2>Transaction history ({{ $acc['currency'] }})</h2>
<table class="tx">
  <thead><tr>
    <th style="width:15%">Date / time</th><th style="width:9%">Channel</th><th style="width:10%">Type</th>
    <th style="width:24%">Description</th><th style="width:12%">Txn ID</th>
    <th class="r" style="width:10%">Credit</th><th class="r" style="width:10%">Debit</th><th class="r" style="width:10%">Balance</th>
  </tr></thead>
  <tbody>
  @forelse($calc['rows'] as $i => $t)
    <tr class="{{ $i % 2 ? 'alt' : '' }}">
      <td>{{ \Carbon\Carbon::parse($t['posted_at'])->format('d M Y H:i') }}</td>
      <td>{{ $t['channel'] }}</td><td>{{ $t['type'] }}</td><td>{{ $t['description'] }}</td><td>{{ $t['transaction_id'] }}</td>
      <td class="r">{{ bccomp($t['credit'], '0', 2) > 0 ? $fmt($t['credit']) : '' }}</td>
      <td class="r">{{ bccomp($t['debit'], '0', 2) > 0 ? $fmt($t['debit']) : '' }}</td>
      <td class="r">{{ $fmt($t['running_balance']) }}</td>
    </tr>
  @empty
    <tr><td colspan="8">No transactions in this period.</td></tr>
  @endforelse
  </tbody>
</table>

<table class="sum" style="margin-top:8px"><tr>
  <td style="width:75%" class="k">Closing balance as at {{ \Carbon\Carbon::parse($m['period_end'])->format('d M Y') }}</td>
  <td class="v">{{ $fmt($calc['closing_balance']) }} {{ $acc['currency'] }}</td></tr></table>

<div class="disc">{{ $b['disclaimer'] }}</div>
@if(!empty($m['verify_url']))<div class="foot">Verify this statement: {{ $m['verify_url'] }}</div>@endif
<div class="foot">{{ $b['footer_text'] }}</div>
</body></html>
