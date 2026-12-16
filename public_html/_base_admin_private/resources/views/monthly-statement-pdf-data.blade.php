@php
    $workspace = json_decode($branding['workspace'] ?? '{}', true) ?? [];
    $details = $workspace['co'] ?? [];
    $signers = json_decode($branding['statement_signatories'] ?? '{}', true) ?? [];
    $statementPdf = [
        'title' => $title,
        'scope' => $scope,
        'mosque' => $branding['company'],
        'logo' => ($workspace['logo'] ?? null) ?: asset('art/mosque.png'),
        'particulars' => array_values(array_filter([
            empty($details['reg']) ? null : 'No. pendaftaran '.$details['reg'],
            $details['addr'] ?? null,
            empty($details['phone']) ? null : 'Tel. '.$details['phone'],
            $details['email'] ?? null,
            $details['web'] ?? null,
        ])),
        'period' => $date($from).' – '.$date($to),
        'from' => $date($from),
        'to' => $date($to),
        'opening' => $money($opening),
        'closing' => $money($closing),
        'totalReceived' => $money($entries->sum('received')),
        'totalPaid' => $money($entries->sum('paid')),
        'entries' => $entries->map(function ($entry) use ($date, $money) {
            $accounts = $entry->accounts->map(function ($account) use ($entry, $money) {
                $name = $account->account_code === \App\Domain\Books::CASH ? 'Tunai' : $account->account_name;
                if ($entry->accounts->count() > 1) {
                    $name .= $account->received ? ' +'.$money($account->received) : '';
                    $name .= $account->paid ? ' -'.$money($account->paid) : '';
                }

                return $name;
            });
            return [
                $date($entry->posted_on),
                array_values(array_filter([$entry->memo, $entry->party, $entry->categories,
                    $entry->payment_reference ? 'Ruj. '.$entry->payment_reference : null])),
                $accounts->when($entry->method !== '—' && ! $accounts->contains($entry->method),
                    fn ($list) => $list->push($entry->method))->all(),
                $entry->received ? $money($entry->received) : '',
                $entry->paid ? $money($entry->paid) : '',
                $money($entry->balance),
            ];
        })->all(),
        'preparedBy' => [$signers['treasurer_name'] ?? '', $signers['treasurer_position'] ?? 'Bendahari'],
        'verifiedBy' => [$signers['chairperson_name'] ?? '', $signers['chairperson_position'] ?? 'Pengerusi'],
    ];
@endphp
<script type="application/json" id="monthly-statement-pdf-data">@json($statementPdf)</script>
