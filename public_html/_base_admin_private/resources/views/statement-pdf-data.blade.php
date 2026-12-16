@php
    $workspace = json_decode($branding['workspace'] ?? '{}', true) ?? [];
    $details = $workspace['co'] ?? [];
    $signers = json_decode($branding['statement_signatories'] ?? '{}', true) ?? [];
    $statementPdf = $statementData + [
        'mosque' => $branding['company'],
        'logo' => ($workspace['logo'] ?? null) ?: asset('art/mosque.png'),
        'particulars' => array_values(array_filter([
            empty($details['reg']) ? null : 'No. pendaftaran '.$details['reg'],
            $details['addr'] ?? null,
            empty($details['phone']) ? null : 'Tel. '.$details['phone'],
            $details['email'] ?? null,
            $details['web'] ?? null,
        ])),
        'preparedBy' => [$signers['treasurer_name'] ?? '', $signers['treasurer_position'] ?? 'Bendahari'],
        'verifiedBy' => [$signers['chairperson_name'] ?? '', $signers['chairperson_position'] ?? 'Pengerusi'],
    ];
@endphp
<script type="application/json" id="monthly-statement-pdf-data">@json($statementPdf)</script>
